<?php

namespace App\Http\Controllers\V2\Patient;

use App\Http\Controllers\Controller;
use App\Models\LikedPartner;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class MyProfileController extends Controller
{
    /**
     * GET /api/v2/patient/profile
     */
    public function show(Request $request): JsonResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $validated = $request->validate([
            'lang' => ['nullable', 'string', 'in:ar,fr,en'],
        ]);

        $lang = $validated['lang'] ?? $this->resolveLang($request);
        $user->load(['patient.wilaya', 'patient.commune']);

        return response()->json([
            'success' => true,
            'lang' => $lang,
            'profile' => $this->formatProfile($user, $lang),
        ]);
    }

    /**
     * PUT/PATCH/POST /api/v2/patient/profile
     */
    public function update(Request $request): JsonResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $validated = $request->validate([
            'name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'full_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'phone_number' => ['sometimes', 'nullable', 'string', 'max:50', Rule::unique('users', 'phone_number')->ignore($user->id)],
            'email' => ['sometimes', 'nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'profile_completed' => ['sometimes', 'boolean'],
            'image' => ['nullable'],
            'image_url' => ['sometimes', 'nullable', 'string', 'max:500'],
            'date_of_birth' => ['sometimes', 'nullable', 'date'],
            'gender' => ['sometimes', 'nullable', 'string', 'in:male,female'],
            'wilaya_code' => ['sometimes', 'nullable', 'string', Rule::exists('wilayas', 'code')],
            'commune_id' => ['sometimes', 'nullable', 'integer', Rule::exists('communes', 'id')],
            'address' => ['sometimes', 'nullable', 'string', 'max:255'],
            'city' => ['sometimes', 'nullable', 'string', 'max:255'],
            'blood_type' => ['sometimes', 'nullable', 'string', 'max:10'],
            'allergies' => ['sometimes', 'nullable', 'array'],
            'allergies.*' => ['string'],
            'chronic_diseases' => ['sometimes', 'nullable', 'array'],
            'chronic_diseases.*' => ['string'],
            'medications' => ['sometimes', 'nullable', 'array'],
            'medications.*' => ['string'],
            'emergency_contacts' => ['sometimes', 'nullable', 'array'],
            'emergency_contacts.*.name' => ['required_with:emergency_contacts', 'string', 'max:255'],
            'emergency_contacts.*.relationship' => ['nullable', 'string', 'max:100'],
            'emergency_contacts.*.phone' => ['required_with:emergency_contacts', 'string', 'max:50'],
            'medical_notes' => ['sometimes', 'nullable', 'string'],
            'lang' => ['nullable', 'string', 'in:ar,fr,en'],
        ]);

        $lang = $validated['lang'] ?? $this->resolveLang($request);

        DB::transaction(function () use ($request, $user, $validated): void {
            $this->handleAvatarUpload($request, $user, $validated);

            foreach (['name', 'full_name', 'phone_number', 'email', 'profile_completed'] as $field) {
                if (array_key_exists($field, $validated)) {
                    $user->{$field} = $validated[$field];
                }
            }
            $user->save();

            $patient = $user->patient ?? new Patient(['user_id' => $user->id]);

            if (array_key_exists('date_of_birth', $validated)) {
                $dob = $validated['date_of_birth'];
                $patient->date_of_birth = $dob ? substr((string) $dob, 0, 10) : null;
            }

            foreach ([
                'gender',
                'wilaya_code',
                'commune_id',
                'address',
                'city',
                'blood_type',
                'allergies',
                'chronic_diseases',
                'medications',
                'emergency_contacts',
                'medical_notes',
            ] as $field) {
                if (array_key_exists($field, $validated)) {
                    $patient->{$field} = $validated[$field];
                }
            }

            $patient->save();
        });

        $user->refresh()->load(['patient.wilaya', 'patient.commune']);

        return response()->json([
            'success' => true,
            'message' => 'Profile updated successfully.',
            'lang' => $lang,
            'profile' => $this->formatProfile($user, $lang),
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

            return;
        }

        if (array_key_exists('image_url', $validated)) {
            $user->image_url = $validated['image_url'];

            return;
        }

        $rawImage = $request->input('image');
        if (is_string($rawImage) && str_starts_with($rawImage, 'data:image')) {
            $parts = explode(',', $rawImage, 2);
            if (isset($parts[1])) {
                $decoded = base64_decode($parts[1], true);
                if ($decoded !== false) {
                    $filename = 'avatars/'.uniqid('avatar_').'.jpg';
                    Storage::disk('public')->put($filename, $decoded);
                    $user->image_url = '/storage/'.$filename;
                }
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function formatProfile(User $user, string $lang): array
    {
        $patient = $user->patient;
        $bookingsCount = $patient ? $patient->bookings()->count() : 0;
        $likesCount = LikedPartner::where('user_id', $user->id)->count();

        return [
            'id' => $user->id,
            'name' => $user->name,
            'full_name' => $user->full_name ?? $user->name,
            'email' => $user->email,
            'phone_number' => $user->phone_number,
            'image_url' => $user->full_image_url,
            'profile_completed' => (bool) $user->profile_completed,
            'bookings_count' => $bookingsCount,
            'likes_count' => $likesCount,
            'patient' => $patient ? [
                'id' => $patient->id,
                'date_of_birth' => $patient->date_of_birth?->format('Y-m-d'),
                'gender' => $patient->gender,
                'wilaya_code' => $patient->wilaya_code,
                'wilaya_name' => $this->pickLang($patient->wilaya, $lang),
                'commune_id' => $patient->commune_id,
                'commune_name' => $this->pickLang($patient->commune, $lang) ?? $patient->city,
                'address' => $patient->address,
                'city' => $patient->city,
                'blood_type' => $patient->blood_type,
                'allergies' => $patient->allergies ?? [],
                'chronic_diseases' => $patient->chronic_diseases ?? [],
                'medications' => $patient->medications ?? [],
                'emergency_contacts' => $patient->emergency_contacts ?? [],
                'medical_notes' => $patient->medical_notes,
            ] : null,
        ];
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

    private function resolveLang(Request $request): string
    {
        $lang = strtolower(substr((string) ($request->input('lang') ?? $request->header('Accept-Language', 'ar')), 0, 2));

        return in_array($lang, ['ar', 'fr', 'en'], true) ? $lang : 'ar';
    }
}
