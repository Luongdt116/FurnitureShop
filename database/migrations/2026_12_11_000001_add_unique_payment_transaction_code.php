<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $hasDuplicates = DB::table('payments')
            ->select('transaction_code')
            ->whereNotNull('transaction_code')
            ->groupBy('transaction_code')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($hasDuplicates) {
            throw new RuntimeException('Cannot enforce unique payment transaction codes while duplicate codes exist. Reconcile the duplicate payment records first.');
        }

        Schema::table('payments', function (Blueprint $table): void {
            $table->unique('transaction_code', 'uq_payments_transaction_code');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropUnique('uq_payments_transaction_code');
        });
    }
};
