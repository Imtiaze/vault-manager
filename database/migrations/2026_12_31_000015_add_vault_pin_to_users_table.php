<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('vault_pin')->nullable()->after('password');
            $table->unsignedSmallInteger('vault_pin_timeout')->default(0)->after('vault_pin');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['vault_pin', 'vault_pin_timeout']);
        });
    }
};
