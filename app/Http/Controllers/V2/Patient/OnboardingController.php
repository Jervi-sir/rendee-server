<?php

namespace App\Http\Controllers\V2\Patient;

use App\Http\Controllers\Controller;
use App\Models\Commune;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class OnboardingController extends Controller
{
    /**
     * GET /api/v2/patient/onboarding
     */
    public function show(Request $request): JsonResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $lang = $this->resolveLang($request);
        $user->load(['patient.wilaya', 'patient.commune']);
        $patient = $user->patient;

        return response()->json([
            'success' => true,
            'lang' => $lang,
            'is_completed' => (bool) $user->profile_completed,
            'completion_percentage' => $this->calculateCompletionPercentage($user, $patient),
            'user' => $this->formatOnboardingUser($user, $lang),
        ]);
    }

    /**
     * POST /api/v2/patient/onboarding
     */
    public function update(Request $request): JsonResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $validated = $request->validate([
            'full_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'approximate_age' => ['required', 'integer', 'min:0', 'max:150'],
            'date_of_birth' => ['sometimes', 'nullable', 'date'],
            'gender' => ['sometimes', 'nullable', 'string', 'in:male,female'],
            'blood_type' => ['sometimes', 'nullable', 'string', 'max:10'],
            'emergency_phone' => ['nullable', 'string', 'max:50'],
            'wilaya_code' => ['nullable', 'string', Rule::exists('wilayas', 'code')],
            'commune_id' => ['nullable', 'integer', Rule::exists('communes', 'id')],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'image' => ['nullable'],
            'image_url' => ['nullable', 'string', 'max:500'],
            'allergies' => ['nullable'],
            'chronic_diseases' => ['nullable', 'array'],
            'chronic_diseases.*' => ['string'],
            'medications' => ['nullable', 'array'],
            'medications.*' => ['string'],
            'medical_notes' => ['nullable', 'string'],
            'lang' => ['nullable', 'string', 'in:ar,fr,en'],
        ]);

        $lang = $validated['lang'] ?? $this->resolveLang($request);

        DB::transaction(function () use ($request, $user, $validated, $lang): void {
            $this->handleAvatarUpload($request, $user, $validated);

            foreach (['full_name', 'email'] as $field) {
                if (array_key_exists($field, $validated)) {
                    $user->{$field} = $validated[$field];
                }
            }

            $patient = $user->patient ?? new Patient(['user_id' => $user->id]);

            $patient->approximate_age = (int) $validated['approximate_age'];
            if (array_key_exists('date_of_birth', $validated) && $validated['date_of_birth']) {
                $patient->date_of_birth = substr((string) $validated['date_of_birth'], 0, 10);
            }
            if (array_key_exists('gender', $validated) && $validated['gender']) {
                $patient->gender = $validated['gender'];
            }
            $patient->address = $validated['address'];

            if (array_key_exists('blood_type', $validated)) {
                $patient->blood_type = $validated['blood_type'];
            }
            if (array_key_exists('wilaya_code', $validated)) {
                $patient->wilaya_code = $validated['wilaya_code'];
            }
            if (array_key_exists('commune_id', $validated)) {
                $patient->commune_id = $validated['commune_id'];
                if (empty($validated['city']) && ! empty($validated['commune_id'])) {
                    $commune = Commune::find($validated['commune_id']);
                    if ($commune) {
                        $patient->city = $this->pickLang($commune, $lang);
                    }
                }
            }
            if (! empty($validated['city'])) {
                $patient->city = $validated['city'];
            }
            if (array_key_exists('medical_notes', $validated)) {
                $patient->medical_notes = $validated['medical_notes'];
            }

            if (array_key_exists('allergies', $validated)) {
                if (is_array($validated['allergies'])) {
                    $patient->allergies = array_values(array_filter(array_map('trim', $validated['allergies'])));
                } elseif (is_string($validated['allergies'])) {
                    $patient->allergies = array_values(array_filter(array_map('trim', explode(',', $validated['allergies']))));
                }
            }

            if (array_key_exists('chronic_diseases', $validated)) {
                $patient->chronic_diseases = $validated['chronic_diseases'];
            }
            if (array_key_exists('medications', $validated)) {
                $patient->medications = $validated['medications'];
            }

            if (! empty($validated['emergency_phone'])) {
                $existingContacts = is_array($patient->emergency_contacts) ? $patient->emergency_contacts : [];
                $newContact = [
                    'name' => $this->tr([
                        'ar' => 'جهة اتصال طوارئ',
                        'fr' => 'Contact d’urgence',
                        'en' => 'Emergency contact',
                    ], $lang),
                    'relationship' => 'emergency',
                    'phone' => $validated['emergency_phone'],
                ];

                if ($existingContacts === []) {
                    $patient->emergency_contacts = [$newContact];
                } else {
                    $existingContacts[0]['phone'] = $validated['emergency_phone'];
                    $patient->emergency_contacts = $existingContacts;
                }
            }

            $patient->save();

            $user->profile_completed = true;
            $user->save();
        });

        $user->refresh()->load(['patient.wilaya', 'patient.commune']);

        $message = $this->tr([
            'ar' => 'تم استكمال إعداد ملفك الطبي بنجاح.',
            'fr' => 'Votre dossier médical a été complété avec succès.',
            'en' => 'Your medical profile has been completed successfully.',
        ], $lang);

        return response()->json([
            'success' => true,
            'lang' => $lang,
            'message' => $message,
            'is_completed' => (bool) $user->profile_completed,
            'completion_percentage' => $this->calculateCompletionPercentage($user, $user->patient),
            'user' => $this->formatOnboardingUser($user, $lang),
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function handleAvatarUpload(Request $request, User $user, array $validated): void
    {
        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('avatars', 'public');
            $user->image_url = '/storage/'.$path;
        } elseif (! empty($validated['image_url'])) {
            $user->image_url = $validated['image_url'];
        } elseif ($request->filled('image') && is_string($request->input('image')) && str_starts_with($request->input('image'), 'data:image')) {
            $imageData = $request->input('image');
            @[$type, $imageData] = explode(';', $imageData);
            @[, $imageData] = explode(',', $imageData);
            if ($imageData) {
                $filename = 'avatars/'.uniqid('avatar_').'.jpg';
                Storage::disk('public')->put($filename, base64_decode($imageData));
                $user->image_url = '/storage/'.$filename;
            }
        }
    }

    private function calculateCompletionPercentage(User $user, ?Patient $patient): int
    {
        $total = 6;
        $filled = 0;

        if (! empty($user->full_name) || ! empty($user->name)) {
            $filled++;
        }
        if (! empty($user->phone_number)) {
            $filled++;
        }
        if ($patient?->approximate_age !== null) {
            $filled++;
        }
        if (! empty($patient?->wilaya_code)) {
            $filled++;
        }
        if (! empty($patient?->commune_id) || ! empty($patient?->city)) {
            $filled++;
        }
        if (! empty($patient?->address)) {
            $filled++;
        }

        return (int) round(($filled / $total) * 100);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatOnboardingUser(User $user, string $lang): array
    {
        $patient = $user->patient;

        return [
            'id' => $user->id,
            'name' => $user->name,
            'full_name' => $user->full_name ?? $user->name,
            'email' => $user->email,
            'phone_number' => $user->phone_number,
            'profile_completed' => (bool) $user->profile_completed,
            'image_url' => $user->full_image_url,
            'patient' => $patient ? [
                'id' => $patient->id,
                'date_of_birth' => $patient->date_of_birth?->format('Y-m-d'),
                'approximate_age' => $patient->approximate_age,
                'gender' => $patient->gender,
                'wilaya_code' => $patient->wilaya_code,
                'wilaya_name' => $this->pickLang($patient->wilaya, $lang),
                'commune_id' => $patient->commune_id,
                'commune_name' => $this->pickLang($patient->commune, $lang) ?? $patient->city,
                'address' => $patient->address,
                'city' => $patient->city,
                'medical_notes' => $patient->medical_notes,
                'blood_type' => $patient->blood_type,
                'allergies' => $patient->allergies ?? [],
                'chronic_diseases' => $patient->chronic_diseases ?? [],
                'medications' => $patient->medications ?? [],
                'emergency_contacts' => $patient->emergency_contacts ?? [],
            ] : null,
        ];
    }

    private function resolveLang(Request $request): string
    {
        $lang = strtolower(substr((string) ($request->input('lang') ?? $request->header('Accept-Language', 'ar')), 0, 2));

        return in_array($lang, ['ar', 'fr', 'en'], true) ? $lang : 'ar';
    }

    private function pickLang(?object $model, string $lang): ?string
    {
        if (! $model) {
            return null;
        }

        return match ($lang) {
            'fr' => $model->fr ?? $model->en ?? $model->ar ?? null,
            'en' => $model->en ?? $model->fr ?? $model->ar ?? null,
            default => $model->ar ?? $model->fr ?? $model->en ?? null,
        };
    }

    /**
     * @param  array<string, string>  $translations
     */
    private function tr(array $translations, string $lang): string
    {
        return $translations[$lang] ?? $translations['ar'] ?? '';
    }
}
