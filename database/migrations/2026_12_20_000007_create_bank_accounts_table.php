<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bank_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('space_id')->constrained('spaces')->cascadeOnDelete();
            $table->string('institution_name');
            $table->string('account_type', 50)->default('bank');
            $table->string('account_holder')->nullable();
            $table->string('account_number');
            $table->string('branch_name')->nullable();
            $table->string('routing_number', 50)->nullable();
            $table->string('swift_code', 50)->nullable();
            $table->string('currency', 20)->default('BDT');
            $table->text('ibanking_username')->nullable();
            $table->text('ibanking_password')->nullable();
            $table->text('card_number')->nullable();
            $table->string('card_expiry', 20)->nullable();
            $table->text('pin_or_tpin')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['space_id', 'account_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_accounts');
    }
};
