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
        Schema::create('credentials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('space_id')->constrained('spaces')->cascadeOnDelete();
            $table->foreignId('entry_id')->nullable()->constrained('entries')->nullOnDelete();
            $table->string('label');
            $table->string('credential_type', 50)->index();
            $table->string('host_or_url', 2048)->nullable();
            $table->string('database_name')->nullable();
            $table->text('username')->nullable();
            $table->text('password')->nullable();
            $table->longText('extra_data')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['space_id', 'credential_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('credentials');
    }
};
