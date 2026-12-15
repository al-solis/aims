<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use App\Models\NumberSequence;

class atd_masterlist extends Model
{
    protected $table = 'atd_masterlists';

    public const SEQUENCE_NAME = 'AUTHORITY_TO_DEDUCT';   // row in the Number Sequence setup (number_sequences)

    public const SOURCE_TRAINING = 'training';
    public const SOURCE_CHARGE = 'charge';          // lost / damaged assets and other chargeables, held in atd_items
    public const SOURCE_LOST_ASSET = 'lost_asset';
    public const SOURCE_DAMAGED_ASSET = 'damaged_asset';
    public const SOURCE_OTHER = 'other';        // paraphernalia, supplies, uniform, ...

    public const CATEGORIES = ['paraphernalia', 'supplies', 'uniform', 'other'];

    public const STATUS_PENDING = 'pending';    // nothing deducted yet (terms still editable)
    public const STATUS_ONGOING = 'ongoing';    // at least one installment deducted
    public const STATUS_SETTLED = 'settled';    // fully paid
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'atd_code',
        'employee_id',
        'source_type',
        'charge_category',
        'quantity',
        'unit_cost',
        'employee_credential_id',
        'asset_id',
        'description',
        'reference_date',
        'acquisition_cost',
        'amount',
        'adjustment_reason',
        'reference_document_path',
        'reference_document_name',
        'additional_fee',
        'additional_fee_remarks',
        'total_receivable',
        'deduction_frequency',
        'duration_months',
        'start_month',
        'amount_paid',
        'settled_at',
        'settlement_remarks',
        'status',
        'deducted_at',
        'cancelled_at',
        'cancelled_remarks',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'reference_date' => 'date:Y-m-d',
        'start_month' => 'date:Y-m-d',
        'acquisition_cost' => 'decimal:2',
        'amount' => 'decimal:2',
        'quantity' => 'decimal:2',
        'unit_cost' => 'decimal:2',
        'additional_fee' => 'decimal:2',
        'total_receivable' => 'decimal:2',
        'amount_paid' => 'decimal:2',
        'settled_at' => 'datetime',
        'deducted_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        // Every ATD line gets its number from the Number Sequence setup.
        static::creating(function (self $m) {
            if (empty($m->atd_code)) {
                $m->atd_code = self::generateCode();
            }
        });

        // Total receivable = cost/amount + any additional fee. Always derived, never typed in.
        static::saving(function (self $m) {
            $m->total_receivable = round((float) $m->amount + (float) $m->additional_fee, 2);
        });

        // While nothing has been deducted, keep the installment schedule in step with the terms.
        static::saved(function (self $m) {
            if (
                !$m->wasRecentlyCreated
                && $m->status === self::STATUS_PENDING
                && $m->wasChanged(['amount', 'additional_fee', 'deduction_frequency', 'duration_months', 'start_month'])
            ) {
                $m->rebuildSchedule();
            }
        });
    }

    /**
     * Next ATD number from number_sequences (form_name = AUTHORITY_TO_DEDUCT).
     * The row is locked so two users saving at the same time can't get the same number.
     */
    public static function generateCode(): string
    {
        return DB::transaction(function () {
            $seq = NumberSequence::whereRaw('LOWER(form_code) = LOWER(?)', self::SEQUENCE_NAME)
                ->lockForUpdate()
                ->first();

            if (!$seq) {
                throw new \DomainException(
                    "The ATD number sequence is not configured. Add an '" . self::SEQUENCE_NAME . "' entry in Setup > Number Sequence."
                );
            }

            return $seq->generateNextNumber();
        });
    }

    public function employee()
    {
        return $this->belongsTo(employee::class, 'employee_id');
    }

    public function credential()
    {
        return $this->belongsTo(employee_credential::class, 'employee_credential_id');
    }

    public function items()
    {
        return $this->hasMany(atd_item::class, 'atd_masterlist_id')->orderBy('id');
    }

    public function schedules()
    {
        return $this->hasMany(atd_schedule::class, 'atd_masterlist_id')->orderBy('installment_no');
    }

    public function getBalanceAttribute(): float
    {
        return round((float) $this->total_receivable - (float) $this->amount_paid, 2);
    }

    public function getSourceLabelAttribute(): string
    {
        if ($this->source_type === self::SOURCE_TRAINING) {
            return 'Training';
        }

        $items = $this->relationLoaded('items') ? $this->items : $this->items()->get();

        return match ($items->count()) {
            0 => 'Charge',
            1 => $items->first()->label,
            default => 'Charges (' . $items->count() . ' items)',
        };
    }

    /**
     * Re-derive the header from its items: total amount, summary description, earliest incident date.
     * Saving fires the total-receivable and schedule hooks, so a pending schedule follows the change.
     */
    public function recalculate(?int $userId = null): void
    {
        $items = $this->items()->get();

        if ($items->isEmpty()) {
            return;
        }

        $this->amount = round((float) $items->sum('amount'), 2);
        $this->reference_date = $items->min('incident_date');
        $this->description = self::summarize($items);

        if ($userId) {
            $this->updated_by = $userId;
        }

        $this->save();
    }

    /** "Lost asset: LAP-001 Laptop" for one item, "Charges: Lost asset x2, Supplies x1" for several. */
    public static function summarize($items): string
    {
        if ($items->count() === 1) {
            return mb_substr($items->first()->description, 0, 255);
        }

        $groups = $items->groupBy(fn ($i) => $i->label)
            ->map(fn ($g, $label) => $label . ' x' . $g->count())
            ->implode(', ');

        return mb_substr('Charges: ' . $groups, 0, 255);
    }

    public function hasPlan(): bool
    {
        return $this->deduction_frequency && $this->duration_months && $this->start_month;
    }

    /**
     * Split the total receivable into equal installments:
     * once  = month-end each month, twice = 15th and month-end each month.
     * Any centavo remainder lands on the last installment.
     */
    public function rebuildSchedule(): void
    {
        if ($this->schedules()->where('status', 'deducted')->exists()) {
            return; // never rewrite a schedule that already has deductions
        }

        $this->schedules()->delete();

        $cents = (int) round((float) $this->total_receivable * 100);
        if (!$this->hasPlan() || $cents <= 0) {
            return;
        }

        $perMonth = $this->deduction_frequency === 'twice' ? 2 : 1;
        $count = $perMonth * (int) $this->duration_months;
        $base = intdiv($cents, $count);

        $rows = [];
        $n = 0;
        for ($m = 0; $m < (int) $this->duration_months; $m++) {
            $month = Carbon::parse($this->start_month)->startOfMonth()->addMonthsNoOverflow($m);
            $dates = $perMonth === 2
                ? [$month->copy()->day(15), $month->copy()->endOfMonth()]
                : [$month->copy()->endOfMonth()];

            foreach ($dates as $due) {
                $n++;
                $rows[] = [
                    'installment_no' => $n,
                    'due_date' => $due->toDateString(),
                    'amount' => ($n === $count ? $cents - $base * ($count - 1) : $base) / 100,
                    'status' => 'pending',
                ];
            }
        }

        $this->schedules()->createMany($rows);
    }
}
