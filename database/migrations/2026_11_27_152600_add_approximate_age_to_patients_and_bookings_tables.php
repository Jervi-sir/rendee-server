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
        if (Schema::hasTable('patients') && ! Schema::hasColumn('patients', 'approximate_age')) {
            Schema::table('patients', function (Blueprint $table) {
                $table->unsignedSmallInteger('approximate_age')->nullable()->after('date_of_birth');
            });
        }

        if (Schema::hasTable('bookings') && ! Schema::hasColumn('bookings', 'patient_age')) {
            Schema::table('bookings', function (Blueprint $table) {
                $table->unsignedSmallInteger('patient_age')->nullable()->after('patient_phone');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('patients') && Schema::hasColumn('patients', 'approximate_age')) {
            Schema::table('patients', function (Blueprint $table) {
                $table->dropColumn('approximate_age');
            });
        }

        if (Schema::hasTable('bookings') && Schema::hasColumn('bookings', 'patient_age')) {
            Schema::table('bookings', function (Blueprint $table) {
                $table->dropColumn('patient_age');
            });
        }
    }
};
