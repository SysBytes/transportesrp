<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pocket_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bank_account_id')->constrained('bank_accounts')->restrictOnDelete();
            $table->foreignId('pocket_id')->constrained('pockets')->restrictOnDelete();
            $table->enum('type', [
                'deposit',
                'withdrawal',
                'trip_advance',
                'trip_payment',
                'adjustment',
                'transfer_in',
                'transfer_out',
            ]);
            $table->decimal('amount', 15, 2);
            $table->decimal('balance_before', 15, 2);
            $table->decimal('balance_after', 15, 2);
            $table->string('reference')->nullable();
            $table->text('description')->nullable();
            $table->string('attachment_path')->nullable();
            $table->unsignedBigInteger('trip_id')->nullable()->index();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['pocket_id', 'created_at']);
            $table->index(['bank_account_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pocket_transactions');
    }
};
