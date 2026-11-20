<?php

namespace App\Http\Controllers\V1\Api\Partner;

use App\Http\Controllers\Controller;
use App\Http\Controllers\V1\Api\Concerns\ResolvesLocale;
use App\Models\Partner;
use App\Models\Wilaya;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AddressController extends Controller
{
    use ResolvesLocale;
    /**
     * Show address details for authenticated partner and list of wilayas.
     */
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        $provider = null;

        if ($user) {
            $provider = Partner::with('wilaya')->where('user_id', $user->id)->first();
        }

        if (! $provider) {
            $provider = Partner::with('wilaya')->first();
        }

        $wilayas = Wilaya::orderBy('number', 'asc')->get()->map(function ($w) {
            return [
                'code' => $w->code,
                'number' => $w->number,
                'label' => $this->pickLang($w, $this->resolveLang(request()), $w->code),
            ];
        });

        if (! $provider) {
            return response()->json([
                'success' => true,
                'address' => [
                    'address' => '',
                    'city' => '',
                    'wilaya_code' => null,
                    'wilaya_name' => null,
                    'lat' => null,
                    'lng' => null,
                ],
                'wilayas' => $wilayas,
            ]);
        }

        return response()->json([
            'success' => true,
            'address' => [
                'address' => $provider->address ?? '',
                'city' => $provider->city ?? '',
                'wilaya_code' => $provider->wilaya_code,
                'wilaya_name' => $this->pickLang($provider->wilaya, $this->resolveLang(request())),
                'lat' => $provider->lat ? (float) $provider->lat : null,
                'lng' => $provider->lng ? (float) $provider->lng : null,
            ],
            'wilayas' => $wilayas,
        ]);
    }

    /**
     * Create or update (upsert) address details for authenticated partner.
     */
    public function upsert(Request $request): JsonResponse
    {
        $user = $request->user();
        $provider = null;

        if ($user) {
            $provider = Partner::where('user_id', $user->id)->first();
        }

        if (! $provider) {
            $provider = Partner::first();
        }

        if (! $provider) {
            return response()->json(['error' => 'Partner profile not found'], 404);
        }

        $validated = $request->validate([
            'address' => ['required', 'string', 'max:500'],
            'city' => ['required', 'string', 'max:100'],
            'wilaya_code' => ['nullable', 'string', Rule::exists('wilayas', 'code')],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $provider->address = $validated['address'];
        $provider->city = $validated['city'];
        $provider->wilaya_code = $validated['wilaya_code'] ?? $provider->wilaya_code;
        if (array_key_exists('lat', $validated)) {
            $provider->lat = $validated['lat'];
        }
        if (array_key_exists('lng', $validated)) {
            $provider->lng = $validated['lng'];
        }
        $provider->save();

        $provider->load('wilaya');

        return response()->json([
            'success' => true,
            'message' => 'Address details updated successfully.',
            'address' => [
                'address' => $provider->address,
                'city' => $provider->city,
                'wilaya_code' => $provider->wilaya_code,
                'wilaya_name' => $this->pickLang($provider->wilaya, $this->resolveLang(request())),
                'lat' => $provider->lat ? (float) $provider->lat : null,
                'lng' => $provider->lng ? (float) $provider->lng : null,
            ],
        ]);
    }
}
