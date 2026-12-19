<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('spaces', function (Blueprint $table) {
            $table->integer('sort_order')->default(0)->after('is_active')->index();
            $table->json('custom_entry_types')->nullable()->after('enabled_entry_types');
            $table->json('custom_credential_types')->nullable()->after('custom_entry_types');
            $table->json('field_templates')->nullable()->after('custom_credential_types');
        });

        Schema::table('entries', function (Blueprint $table) {
            $table->boolean('is_pinned')->default(false)->after('notes')->index();
        });

        Schema::table('bank_accounts', function (Blueprint $table) {
            $table->boolean('is_pinned')->default(false)->after('notes')->index();
        });
    }

    public function down(): void
    {
        Schema::table('spaces', function (Blueprint $table) {
            $table->dropColumn(['sort_order', 'custom_entry_types', 'custom_credential_types', 'field_templates']);
        });

        Schema::table('entries', function (Blueprint $table) {
            $table->dropColumn('is_pinned');
        });

        Schema::table('bank_accounts', function (Blueprint $table) {
            $table->dropColumn('is_pinned');
        });
    }
};
