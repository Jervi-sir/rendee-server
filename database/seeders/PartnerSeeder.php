<?php

namespace Database\Seeders;

use App\Models\Commune;
use App\Models\LikedPartner;
use App\Models\Partner;
use App\Models\PartnerSchedule;
use App\Models\PartnerService;
use App\Models\PartnerServiceCategory;
use App\Models\PartnerSpeciality;
use App\Models\PartnerType;
use App\Models\User;
use App\Models\UserRole;
use App\Models\Wilaya;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class PartnerSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // 1. Partner Types
        $partnerTypes = [
            [
                'code' => PartnerType::DOCTOR,
                'en' => 'Doctor',
                'fr' => 'Médecin',
                'ar' => 'طبيب',
                'hex' => '#0ea5e9',
                'icon_svg_dark' => '/icons/partner-types/doctor-dark.svg',
                'icon_svg_light' => '/icons/partner-types/doctor-light.svg',
            ],
            [
                'code' => PartnerType::DENTIST,
                'en' => 'Dentist',
                'fr' => 'Dentiste',
                'ar' => 'طبيب أسنان',
                'hex' => '#10b981',
                'icon_svg_dark' => '/icons/partner-types/dentist-dark.svg',
                'icon_svg_light' => '/icons/partner-types/dentist-light.svg',
            ],
            [
                'code' => PartnerType::PHARMACY,
                'en' => 'Pharmacy',
                'fr' => 'Pharmacie',
                'ar' => 'صيدلية',
                'hex' => '#059669',
                'icon_svg_dark' => '/icons/partner-types/pharmacy-dark.svg',
                'icon_svg_light' => '/icons/partner-types/pharmacy-light.svg',
            ],
            [
                'code' => PartnerType::PSYCHOLOGIST,
                'en' => 'Psychologist',
                'fr' => 'Psychologue',
                'ar' => 'أخصائي نفساني',
                'hex' => '#8b5cf6',
                'icon_svg_dark' => '/icons/partner-types/psychologist-dark.svg',
                'icon_svg_light' => '/icons/partner-types/psychologist-light.svg',
            ],
        ];

        foreach ($partnerTypes as $type) {
            PartnerType::updateOrCreate(['code' => $type['code']], $type);
        }

        // 2. Partner Specialities (Linked to partner_type_code)
        $specialities = [
            ['code' => 'cardiology', 'partner_type_code' => PartnerType::DOCTOR, 'en' => 'Cardiology', 'fr' => 'Cardiologie', 'ar' => 'طب القلب'],
            ['code' => 'dermatology', 'partner_type_code' => PartnerType::DOCTOR, 'en' => 'Dermatology', 'fr' => 'Dermatologie', 'ar' => 'طب الجلد'],
            ['code' => 'endocrinology_diabetology', 'partner_type_code' => PartnerType::DOCTOR, 'en' => 'Endocrinology & Diabetology', 'fr' => 'Endocrinologie et diabétologie', 'ar' => 'الغدد والسكري'],
            ['code' => 'gastroenterology', 'partner_type_code' => PartnerType::DOCTOR, 'en' => 'Gastroenterology', 'fr' => 'Gastro-entérologie', 'ar' => 'الجهاز الهضمي'],
            ['code' => 'general', 'partner_type_code' => PartnerType::DOCTOR, 'en' => 'General Practitioner', 'fr' => 'Médecin Généraliste', 'ar' => 'طبيب عام'],
            ['code' => 'gynecology', 'partner_type_code' => PartnerType::DOCTOR, 'en' => 'Obstetrics & Gynecology', 'fr' => 'Gynécologie-obstétrique', 'ar' => 'طب النساء والتوليد'],
            ['code' => 'medical_oncology', 'partner_type_code' => PartnerType::DOCTOR, 'en' => 'Medical Oncology', 'fr' => 'Oncologie médicale', 'ar' => 'طب الأورام'],
            ['code' => 'nephrology', 'partner_type_code' => PartnerType::DOCTOR, 'en' => 'Nephrology', 'fr' => 'Néphrologie', 'ar' => 'أمراض الكلى'],
            ['code' => 'neurology', 'partner_type_code' => PartnerType::DOCTOR, 'en' => 'Neurology', 'fr' => 'Neurologie', 'ar' => 'طب الأعصاب'],
            ['code' => 'ophthalmology', 'partner_type_code' => PartnerType::DOCTOR, 'en' => 'Ophthalmology', 'fr' => 'Ophtalmologie', 'ar' => 'طب العيون'],
            ['code' => 'orl', 'partner_type_code' => PartnerType::DOCTOR, 'en' => 'ORL', 'fr' => 'ENT', 'ar' => 'الأنف والأذن والحنجرة'],
            ['code' => 'orthopedics', 'partner_type_code' => PartnerType::DOCTOR, 'en' => 'Orthopedics & Traumatology', 'fr' => 'Orthopédie-traumatologie', 'ar' => 'العظام والمفاصل'],
            ['code' => 'pediatrics', 'partner_type_code' => PartnerType::DOCTOR, 'en' => 'Pediatrics', 'fr' => 'Pédiatrie', 'ar' => 'طب الأطفال'],
            ['code' => 'psychiatry', 'partner_type_code' => PartnerType::DOCTOR, 'en' => 'Psychiatry', 'fr' => 'Psychiatrie', 'ar' => 'الطب النفسي'],
            ['code' => 'pulmonology', 'partner_type_code' => PartnerType::DOCTOR, 'en' => 'Pulmonology', 'fr' => 'Pneumologie', 'ar' => 'أمراض الرئة'],
            ['code' => 'rheumatology', 'partner_type_code' => PartnerType::DOCTOR, 'en' => 'Rheumatology', 'fr' => 'Rhumatologie', 'ar' => 'الروماتيزم'],
            ['code' => 'urology', 'partner_type_code' => PartnerType::DOCTOR, 'en' => 'Urology', 'fr' => 'Urologie', 'ar' => 'المسالك البولية'],
            ['code' => 'orthodontics', 'partner_type_code' => PartnerType::DENTIST, 'en' => 'Orthodontics', 'fr' => 'Orthodontie', 'ar' => 'تقويم الأسنان'],
            ['code' => 'dental_surgery', 'partner_type_code' => PartnerType::DENTIST, 'en' => 'Dental Surgery', 'fr' => 'Chirurgie dentaire', 'ar' => 'جراحة الأسنان'],
            ['code' => 'clinical_psychology', 'partner_type_code' => PartnerType::PSYCHOLOGIST, 'en' => 'Clinical Psychology', 'fr' => 'Psychologie clinique', 'ar' => 'علم النفس العيادي'],
        ];

        foreach ($specialities as $spec) {
            PartnerSpeciality::updateOrCreate(['code' => $spec['code']], $spec);
        }

        // 3. Partner Service Categories
        $serviceCategories = [
            ['code' => 'consultation', 'partner_type_code' => PartnerType::DOCTOR, 'en' => 'General Consultation', 'fr' => 'Consultation Générale', 'ar' => 'استشارة طبية'],
            ['code' => 'specialist_consultation', 'partner_type_code' => PartnerType::DOCTOR, 'en' => 'Specialist Consultation', 'fr' => 'Consultation Spécialiste', 'ar' => 'استشارة أخصائي'],
            ['code' => 'checkup', 'partner_type_code' => PartnerType::DOCTOR, 'en' => 'Medical Checkup', 'fr' => 'Bilan de Santé', 'ar' => 'فحص طبي شامل'],
            ['code' => 'dental_scaling', 'partner_type_code' => PartnerType::DENTIST, 'en' => 'Dental Scaling & Cleaning', 'fr' => 'Détartrage et Nettoyage', 'ar' => 'تنظيف وتلميع الأسنان'],
            ['code' => 'dental_extraction', 'partner_type_code' => PartnerType::DENTIST, 'en' => 'Tooth Extraction', 'fr' => 'Extraction Dentaire', 'ar' => 'قلع الأسنان'],
            ['code' => 'therapy_session', 'partner_type_code' => PartnerType::PSYCHOLOGIST, 'en' => 'Therapy Session', 'fr' => 'Séance de thérapie', 'ar' => 'جلسة علاج نفسي'],
            ['code' => 'pharmacy_advice', 'partner_type_code' => PartnerType::PHARMACY, 'en' => 'Pharmaceutical Advice', 'fr' => 'Conseil Pharmaceutique', 'ar' => 'استشارة صيدلانية'],
        ];

        foreach ($serviceCategories as $category) {
            PartnerServiceCategory::updateOrCreate(['code' => $category['code']], $category);
        }

        // 4. Partners
        $partnerUsers = User::where('user_role_code', UserRole::PARTNER)->get();

        if ($partnerUsers->isEmpty()) {
            $partnerUsers = User::where('user_role_code', '!=', UserRole::PATIENT)->get();
        }

        $allWilayas = Wilaya::all();
        $partnerTypesList = PartnerType::all();

        foreach ($partnerUsers as $user) {
            $wilaya = $allWilayas->isNotEmpty() ? $allWilayas->random() : null;
            $commune = $wilaya ? Commune::where('wilaya_code', $wilaya->code)->inRandomOrder()->first() : null;

            if (str_contains($user->email ?? '', 'pharmacy')) {
                $partnerTypeCode = PartnerType::PHARMACY;
                $specialityCode = null;
                $partnerName = $user->name;
            } elseif (str_contains($user->email ?? '', 'dentist')) {
                $partnerTypeCode = PartnerType::DENTIST;
                $availableSpecialities = PartnerSpeciality::where('partner_type_code', $partnerTypeCode)->get();
                $specialityCode = $availableSpecialities->isNotEmpty() ? $availableSpecialities->random()->code : null;
                $partnerName = str_starts_with($user->name, 'Dr.') ? $user->name : 'Dr. '.$user->name;
            } elseif (str_contains($user->email ?? '', 'psy')) {
                $partnerTypeCode = PartnerType::PSYCHOLOGIST;
                $availableSpecialities = PartnerSpeciality::where('partner_type_code', $partnerTypeCode)->get();
                $specialityCode = $availableSpecialities->isNotEmpty() ? $availableSpecialities->random()->code : null;
                $partnerName = str_starts_with($user->name, 'Dr.') ? $user->name : 'Dr. '.$user->name;
            } else {
                $partnerType = $partnerTypesList->isNotEmpty() ? $partnerTypesList->random() : null;
                $partnerTypeCode = $partnerType?->code ?? PartnerType::DOCTOR;

                $availableSpecialities = PartnerSpeciality::where('partner_type_code', $partnerTypeCode)->get();
                $specialityCode = $availableSpecialities->isNotEmpty() ? $availableSpecialities->random()->code : null;

                $partnerName = $partnerTypeCode === PartnerType::PHARMACY
                    ? (str_starts_with($user->name, 'Pharmacie ') ? $user->name : 'Pharmacie '.$user->name)
                    : (str_starts_with($user->name, 'Dr.') ? $user->name : 'Dr. '.$user->name);
            }

            $partner = Partner::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'name' => $partnerName,
                    'partner_type_code' => $partnerTypeCode,
                    'partner_speciality_code' => $specialityCode,
                    'custom_speciality' => null,
                    'wilaya_code' => $wilaya?->code,
                    'commune_id' => $commune?->id,
                    'license_number' => 'LIC-'.fake()->numerify('######'),
                    'years_experience' => (string) fake()->numberBetween(3, 28),
                    'phone_public' => $user->phone_number ?? ('05'.fake()->numerify('########')),
                    'bio' => 'Professionnel de santé qualifié avec plusieurs années d\'expérience au service des patients.',
                    'address' => fake()->streetAddress(),
                    'city' => $commune?->fr ?? $commune?->en ?? $wilaya?->en ?? 'Alger',
                    'lat' => fake()->latitude(35.5, 36.9),
                    'lng' => fake()->longitude(2.5, 7.5),
                    'is_available' => true,
                    'emergency_24_7' => fake()->boolean(25),
                    'is_on_duty' => fake()->boolean(20),
                    'is_active' => true,
                ]
            );

            // 5. Partner Schedules (Sunday to Thursday open, Friday/Saturday closed)
            for ($day = 0; $day <= 6; $day++) {
                $isOpen = $day >= 0 && $day <= 4;
                PartnerSchedule::updateOrCreate(
                    [
                        'partner_id' => $partner->id,
                        'day_of_week' => $day,
                    ],
                    [
                        'start_time' => $isOpen ? '08:30:00' : null,
                        'end_time' => $isOpen ? '17:00:00' : null,
                        'is_active' => $isOpen,
                    ]
                );
            }

            // 6. Partner Services (1 to 3 services matching partner_type_code)
            $matchingCategories = PartnerServiceCategory::where('partner_type_code', $partnerTypeCode)->get();
            if ($matchingCategories->isEmpty()) {
                $matchingCategories = PartnerServiceCategory::all();
            }

            if ($matchingCategories->isNotEmpty()) {
                $sampleCategories = $matchingCategories->random(min(3, $matchingCategories->count()));
                foreach ($sampleCategories as $svcCat) {
                    PartnerService::updateOrCreate(
                        [
                            'partner_id' => $partner->id,
                            'partner_service_category_code' => $svcCat->code,
                        ],
                        [
                            'name' => $svcCat->fr ?? $svcCat->en ?? $svcCat->code,
                            'description' => 'Service médical de '.($svcCat->fr ?? $svcCat->en),
                            'price' => fake()->randomElement([1500, 2000, 2500, 3000, 4000, 5000]),
                            'duration_minutes' => fake()->randomElement([20, 30, 45, 60]),
                            'is_active' => true,
                        ]
                    );
                }
            }
        }

        // 7. LikedPartners
        $allPatients = User::where('user_role_code', UserRole::PATIENT)->get();
        $allPartners = Partner::all();

        if ($allPatients->isNotEmpty() && $allPartners->isNotEmpty()) {
            foreach ($allPatients as $patientUser) {
                $likedPartners = $allPartners->random(min(3, $allPartners->count()));
                foreach ($likedPartners as $likedPartner) {
                    LikedPartner::firstOrCreate([
                        'user_id' => $patientUser->id,
                        'partner_id' => $likedPartner->id,
                    ]);
                }
            }
        }
    }
}
