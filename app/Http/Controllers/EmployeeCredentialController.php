<?php

namespace App\Http\Controllers;

use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use App\Models\employee as Employee;
use App\Models\employee_credential as EmployeeCredential;
use App\Models\atd_masterlist as AtdMasterlist;

class EmployeeCredentialController extends Controller
{
    private const EMPLOYEES_CODE = 'EM-01';
    private const TYPES = ['license', 'permit', 'training', 'certification'];

    // Private disk: licences/permits are personal documents, so they are
    // streamed through an authorised route instead of a public /storage URL.
    private const DISK = 'local';

    private function authorizeEmployee(string $action): void
    {
        abort_unless(
            Auth::user()->hasAccess(self::EMPLOYEES_CODE, $action),
            403,
            'You do not have permission in Employee Management to perform this action.'
        );
    }

    public function index(Employee $employee)
    {
        $this->authorizeEmployee('read');

        $records = EmployeeCredential::with('atd')
            ->where('employee_id', $employee->id)
            ->orderByRaw('COALESCE(training_date, issue_date, created_at) DESC')
            ->get()
            ->map(fn($c) => $this->present($c));

        return response()->json(['success' => true, 'record' => $records]);
    }

    public function show(EmployeeCredential $credential)
    {
        $this->authorizeEmployee('read');

        return response()->json(['success' => true, 'record' => $this->present($credential)]);
    }

    public function store(Request $request, Employee $employee)
    {
        $this->authorizeEmployee('create');

        $data = $this->validated($request);
        $path = $this->storeFile($request, $employee->id);

        try {
            $credential = DB::transaction(function () use ($data, $employee, $path, $request) {
                $credential = EmployeeCredential::create($data + [
                    'employee_id' => $employee->id,
                    'file_path' => $path,
                    'file_name' => $path ? $request->file('file')->getClientOriginalName() : null,
                    'created_by' => Auth::id(),
                ]);

                $this->syncAtd($credential);

                return $credential;
            });
        } catch (DomainException $e) {
            $this->deleteFile($path);
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            $this->deleteFile($path);
            throw $e;
        }

        return response()->json([
            'success' => true,
            'message' => 'Credential added successfully',
            'record' => $this->present($credential->fresh('atd')),
        ]);
    }

    public function update(Request $request, EmployeeCredential $credential)
    {
        $this->authorizeEmployee('update');

        $data = $this->validated($request);
        $oldPath = $credential->file_path;
        $newPath = $this->storeFile($request, $credential->employee_id);

        try {
            DB::transaction(function () use ($credential, $data, $newPath, $request) {
                $credential->update($data + [
                    'file_path' => $newPath ?: $credential->file_path,
                    'file_name' => $newPath ? $request->file('file')->getClientOriginalName() : $credential->file_name,
                    'updated_by' => Auth::id(),
                ]);

                $this->syncAtd($credential->refresh());
            });
        } catch (DomainException $e) {
            $this->deleteFile($newPath);
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            $this->deleteFile($newPath);
            throw $e;
        }

        if ($newPath) {
            $this->deleteFile($oldPath);
        }

        return response()->json([
            'success' => true,
            'message' => 'Credential updated successfully',
            'record' => $this->present($credential->fresh('atd')),
        ]);
    }

    public function destroy(EmployeeCredential $credential)
    {
        $this->authorizeEmployee('delete');

        try {
            DB::transaction(function () use ($credential) {
                $atd = $credential->atd;

                if ($atd) {
                    if ($this->atdLocked($atd)) {
                        throw new DomainException(
                            'ATD ' . $atd->atd_code . ' for this training already has a settlement schedule, so the training cannot be deleted.'
                        );
                    }
                    $atd->delete();
                }

                $credential->delete();
            });
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $this->deleteFile($credential->file_path);

        return response()->json(['success' => true, 'message' => 'Credential deleted successfully']);
    }

    public function file(EmployeeCredential $credential)
    {
        $this->authorizeEmployee('read');

        abort_unless($credential->file_path && Storage::disk(self::DISK)->exists($credential->file_path), 404);

        return Storage::disk(self::DISK)->response(
            $credential->file_path,
            $credential->file_name
        );
    }

    // ------------------------------------------------------------------

    private function validated(Request $request): array
    {
        $isTraining = $request->input('credential_type') === 'training';

        $data = $request->validate([
            'credential_type' => ['required', Rule::in(self::TYPES)],
            'name' => 'required|string|max:150',
            'reference_no' => 'nullable|string|max:100',
            'issuing_body' => 'nullable|string|max:150',
            'issue_date' => 'nullable|date',
            'expiry_date' => 'nullable|date|after_or_equal:issue_date',

            'training_date' => [$isTraining ? 'required' : 'nullable', 'date'],
            'period_from' => [$isTraining ? 'required' : 'nullable', 'date'],
            'period_to' => [$isTraining ? 'required' : 'nullable', 'date', 'after_or_equal:period_from'],
            'training_amount' => 'nullable|numeric|min:0|max:9999999999',
            'for_deduction' => 'nullable|boolean',

            'file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        unset($data['file']);
        $data['for_deduction'] = $request->boolean('for_deduction');

        if (!$isTraining) {
            $data['training_date'] = $data['period_from'] = $data['period_to'] = $data['training_amount'] = null;
            $data['for_deduction'] = false;
        }

        return $data;
    }

    /**
     * Keep the ATD masterlist in step with a training record.
     * One training = at most one ATD line. Lines already deducted are never rewritten.
     */
    private function syncAtd(EmployeeCredential $c): void
    {
        $existing = AtdMasterlist::where('employee_credential_id', $c->id)->first();

        $wanted = $c->credential_type === 'training'
            && $c->for_deduction
            && (float) $c->training_amount > 0;

        $payload = $wanted ? [
            'employee_id' => $c->employee_id,
            'source_type' => AtdMasterlist::SOURCE_TRAINING,
            'description' => 'Training: ' . $c->name
                . ' (' . $c->period_from->format('M d, Y') . ' - ' . $c->period_to->format('M d, Y') . ')',
            'reference_date' => $c->training_date,
            'acquisition_cost' => null,
            'amount' => $c->training_amount,
        ] : null;

        if (!$existing) {
            if ($payload) {
                AtdMasterlist::create($payload + [
                    'employee_credential_id' => $c->id,
                    'status' => AtdMasterlist::STATUS_PENDING,
                    'created_by' => Auth::id(),
                ]);
            }
            return;
        }

        // Once the ATD has a settlement schedule (or deductions have started) the money side is frozen.
        if ($this->atdLocked($existing)) {
            $unchanged = $payload
                && round((float) $existing->amount, 2) === round((float) $payload['amount'], 2)
                && (int) $existing->employee_id === (int) $payload['employee_id'];

            if (!$unchanged) {
                throw new DomainException(
                    'ATD ' . $existing->atd_code . ' already has a settlement schedule, so the training amount '
                    . 'and the "Include in ATD masterlist" setting can no longer be changed.'
                );
            }

            // Amount is the same: only keep the wording and date in step with the training record.
            $existing->update([
                'description' => $payload['description'],
                'reference_date' => $payload['reference_date'],
                'updated_by' => Auth::id(),
            ]);
            return;
        }

        $payload
            ? $existing->update($payload + ['updated_by' => Auth::id()])
            : $existing->delete();
    }

    /** True once the ATD has a schedule, or has left Pending (deductions started, settled, cancelled). */
    private function atdLocked(AtdMasterlist $atd): bool
    {
        return $atd->status !== AtdMasterlist::STATUS_PENDING
            || $atd->schedules()->exists();
    }

    private function storeFile(Request $request, int $employeeId): ?string
    {
        if (!$request->hasFile('file')) {
            return null;
        }

        return $request->file('file')->store("employee_credentials/{$employeeId}", self::DISK);
    }

    private function deleteFile(?string $path): void
    {
        if ($path && Storage::disk(self::DISK)->exists($path)) {
            Storage::disk(self::DISK)->delete($path);
        }
    }

    private function present(EmployeeCredential $c): array
    {
        $c->loadMissing('atd');

        return [
            'id' => $c->id,
            'credential_type' => $c->credential_type,
            'name' => $c->name,
            'reference_no' => $c->reference_no,
            'issuing_body' => $c->issuing_body,
            'issue_date' => optional($c->issue_date)->format('Y-m-d'),
            'expiry_date' => optional($c->expiry_date)->format('Y-m-d'),
            'training_date' => optional($c->training_date)->format('Y-m-d'),
            'period_from' => optional($c->period_from)->format('Y-m-d'),
            'period_to' => optional($c->period_to)->format('Y-m-d'),
            'training_amount' => $c->training_amount,
            'for_deduction' => $c->for_deduction,
            'has_file' => (bool) $c->file_path,
            'file_name' => $c->file_name,
            'atd_status' => optional($c->atd)->status,
            'atd_code' => optional($c->atd)->atd_code,
            'atd_locked' => $c->atd ? $this->atdLocked($c->atd) : false,
        ];
    }
}