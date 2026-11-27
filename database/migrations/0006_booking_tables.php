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
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->foreignId('patient_id')->nullable()->constrained('patients')->nullOnDelete();
            $table->foreignId('partner_id')->nullable()->constrained('partners')->nullOnDelete();
            $table->foreignId('partner_service_id')->nullable()->constrained('partner_services')->nullOnDelete();
            $table->foreignId('partner_schedule_id')->nullable()->constrained('partner_schedules')->nullOnDelete();
            $table->string('status_code')->nullable()->index();

            $table->string('patient_name');
            $table->string('patient_phone');
            $table->unsignedSmallInteger('patient_age')->nullable();
            $table->date('booking_date');
            $table->time('booking_time');
            $table->date('proposed_date')->nullable();
            $table->time('proposed_time')->nullable();
            $table->boolean('has_pending_proposal')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['partner_id', 'booking_date', 'booking_time']);
        });
        Schema::create('booking_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('status_code')->nullable()->index();
            $table->text('notes')->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('booking_histories');
        Schema::dropIfExists('bookings');
    }
};
