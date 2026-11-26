<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingHistory;
use App\Models\Partner;
use App\Models\PartnerPatientNote;
use App\Models\Patient;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class BookingSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $patients = Patient::with('user')->get();
        $partners = Partner::with(['services', 'schedules'])->get();
        $allUsers = User::all();

        if ($patients->isEmpty() || $partners->isEmpty()) {
            return;
        }

        $statusList = [
            BookingStatus::PENDING,
            BookingStatus::CONFIRMED,
            BookingStatus::COMPLETED,
            BookingStatus::CANCELLED,
            BookingStatus::RESCHEDULED,
        ];

        for ($i = 1; $i <= 20; $i++) {
            $patient = $patients->random();
            $partner = $partners->random();
            /** @var BookingStatus $status */
            $status = fake()->randomElement($statusList);
            $service = $partner->services->isNotEmpty() ? $partner->services->random() : null;
            $schedule = $partner->schedules->where('is_active', true)->first();

            $bookingDate = Carbon::today()->addDays(fake()->numberBetween(-14, 14))->format('Y-m-d');
            $bookingTime = fake()->randomElement(['09:00:00', '10:30:00', '11:00:00', '14:00:00', '15:30:00', '16:00:00']);

            $booking = Booking::create([
                'reference' => 'BK-'.strtoupper(Str::random(8)),
                'patient_id' => $patient->id,
                'partner_id' => $partner->id,
                'partner_service_id' => $service?->id,
                'partner_schedule_id' => $schedule?->id,
                'patient_name' => $patient->user?->name ?? 'Patient '.$i,
                'patient_phone' => $patient->user?->phone_number ?? ('05'.fake()->numerify('########')),
                'booking_date' => $bookingDate,
                'booking_time' => $bookingTime,
                'status_code' => $status,
                'proposed_date' => $status === BookingStatus::RESCHEDULED ? Carbon::parse($bookingDate)->addDays(2)->format('Y-m-d') : null,
                'proposed_time' => $status === BookingStatus::RESCHEDULED ? '11:00:00' : null,
                'has_pending_proposal' => $status === BookingStatus::RESCHEDULED,
                'notes' => fake()->boolean(40) ? 'Consultation médicale de suivi.' : null,
            ]);

            BookingHistory::create([
                'booking_id' => $booking->id,
                'status_code' => BookingStatus::PENDING,
                'notes' => 'Rendez-vous créé par le patient.',
                'changed_by' => $patient->user_id,
            ]);

            if ($status !== BookingStatus::PENDING) {
                BookingHistory::create([
                    'booking_id' => $booking->id,
                    'status_code' => $status,
                    'notes' => 'Statut mis à jour: '.$status->value,
                    'changed_by' => $allUsers->isNotEmpty() ? $allUsers->random()->id : $partner->user_id,
                ]);
            }

            if ($status === BookingStatus::COMPLETED && fake()->boolean(60)) {
                PartnerPatientNote::create([
                    'partner_id' => $partner->id,
                    'patient_id' => $patient->id,
                    'booking_id' => $booking->id,
                    'title' => 'Compte rendu de consultation',
                    'content' => 'Patient examiné. État général stable, traitement prescrit pour 7 jours.',
                    'is_private' => fake()->boolean(50),
                ]);
            }
        }
    }
}
