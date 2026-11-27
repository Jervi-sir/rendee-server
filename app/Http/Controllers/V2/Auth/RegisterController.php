<?php

namespace App\Http\Controllers\V2\Auth;

use App\Enums\UserRole as UserRoleEnum;
use App\Http\Controllers\Controller;
use App\Models\Partner;
use App\Models\Patient;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RegisterController extends Controller
{
  /**
   * POST /api/v2/auth/register
   */
  public function store(Request $request): JsonResponse
  {
    $validated = $request->validate([
      'user_role_code' => [
        'required',
        'string',
        Rule::in([UserRoleEnum::PATIENT->value, UserRoleEnum::PARTNER->value]),
      ],
      'partner_type_code' => [
        'nullable',
        'required_if:user_role_code,'.UserRoleEnum::PARTNER->value,
        'string',
        Rule::exists('partner_types', 'code'),
      ],
      'name' => ['nullable', 'string', 'max:255'],
      'full_name' => ['nullable', 'string', 'max:255'],
      'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')],
      'approximate_age' => ['nullable', 'integer', 'min:0', 'max:150'],
      'phone_number' => ['required', 'string', 'max:50', Rule::unique('users', 'phone_number')],
      'password' => ['required', 'string', 'min:8', 'confirmed'],
    ]);

    $phoneNumber = trim($validated['phone_number']);
    $roleEnum = UserRoleEnum::from($validated['user_role_code']);
    $partnerTypeCode = $validated['partner_type_code'] ?? null;

    $token = DB::transaction(function () use ($validated, $phoneNumber, $roleEnum, $partnerTypeCode): string {
      UserRole::firstOrCreate(
        ['code' => $roleEnum->value],
        $roleEnum->translations()
      );

      $fullName = $validated['full_name'] ?? null;
      $name = $validated['name'] ?? null;

      $user = User::create([
        'user_role_code' => $roleEnum->value,
        'name' => $name ?: ($fullName ? Str::before($fullName, ' ') : $phoneNumber),
        'full_name' => $fullName,
        'email' => $validated['email'] ?? ($phoneNumber . '@rendee.local'),
        'phone_number' => $phoneNumber,
        'password' => $validated['password'],
        'password_plaintext' => $validated['password'],
      ]);

      if ($roleEnum === UserRoleEnum::PATIENT) {
        Patient::create([
          'user_id' => $user->id,
          'approximate_age' => isset($validated['approximate_age']) ? (int) $validated['approximate_age'] : null,
        ]);
      } elseif ($roleEnum === UserRoleEnum::PARTNER) {
        Partner::create([
          'user_id' => $user->id,
          'partner_type_code' => $partnerTypeCode,
          'name' => $user->full_name ?? $user->name,
          'is_available' => true,
          'is_active' => true,
        ]);
      }

      return $user->createToken('auth-token')->plainTextToken;
    });

    return response()->json([
      'success' => true,
      'message' => 'Registration successful',
      'target' => $roleEnum->value,
      'token_type' => 'Bearer',
      'access_token' => $token,
    ], 201);
  }
}
