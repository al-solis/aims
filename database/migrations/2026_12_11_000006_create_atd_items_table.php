<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('atd_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('atd_masterlist_id')->constrained('atd_masterlists')->cascadeOnDelete();

            // lost_asset | damaged_asset | other
            $table->string('item_type', 20);
            $table->unsignedBigInteger('asset_id')->nullable()->index();
            $table->string('charge_category', 20)->nullable();      // paraphernalia | supplies | uniform | other

            $table->string('description', 255);
            $table->date('incident_date')->nullable();               // date lost / damaged / issued

            $table->decimal('quantity', 10, 2)->default(1);
            $table->decimal('unit_cost', 12, 2)->nullable();
            $table->decimal('acquisition_cost', 12, 2)->nullable();  // default amount for asset items
            $table->decimal('amount', 12, 2);                        // what is actually charged
            $table->string('adjustment_reason', 1000)->nullable();
            $table->string('reference_document_path', 500)->nullable();
            $table->string('reference_document_name', 255)->nullable();

            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });

        // ATDs created before items existed: one item each, and the header becomes a "charge".
        $legacy = DB::table('atd_masterlists')
            ->whereIn('source_type', ['lost_asset', 'damaged_asset', 'other'])
            ->get();

        foreach ($legacy as $r) {
            DB::table('atd_items')->insert([
                'atd_masterlist_id'       => $r->id,
                'item_type'               => $r->source_type,
                'asset_id'                => $r->asset_id,
                'charge_category'         => $r->charge_category ?? null,
                'description'             => $r->description,
                'incident_date'           => $r->reference_date,
                'quantity'                => $r->quantity ?? 1,
                'unit_cost'               => $r->unit_cost ?? null,
                'acquisition_cost'        => $r->acquisition_cost,
                'amount'                  => $r->amount,
                'adjustment_reason'       => $r->adjustment_reason,
                'reference_document_path' => $r->reference_document_path,
                'reference_document_name' => $r->reference_document_name,
                'created_by'              => $r->created_by,
                'created_at'              => now(),
                'updated_at'              => now(),
            ]);
        }

        DB::table('atd_masterlists')
            ->whereIn('source_type', ['lost_asset', 'damaged_asset', 'other'])
            ->update(['source_type' => 'charge']);
    }

    public function down(): void
    {
        Schema::dropIfExists('atd_items');
    }
};
