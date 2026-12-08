<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Settings changed in the admin area (payment keys, ads, prices of
 * certificates). A value here overrides the matching .env value. Secrets
 * are stored encrypted with APP_KEY.
 *
 * Replaces the unused key/JSON `settings` table from the first migration
 * (kept as `settings_legacy` if anything was ever stored in it).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('settings')) {
            DB::table('settings')->exists()
                ? Schema::rename('settings', 'settings_legacy')
                : Schema::drop('settings');
        }

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->boolean('is_secret')->default(false);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');

        if (Schema::hasTable('settings_legacy')) {
            Schema::rename('settings_legacy', 'settings');

            return;
        }

        // The original shape, so earlier migrations roll back cleanly.
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 100)->primary();
            $table->json('value');
            $table->timestamps();
        });
    }
};
