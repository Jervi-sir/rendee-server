<?php

namespace App\Http\Controllers\V2\Commons;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserContact;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ContactController extends Controller
{
    /**
     * GET /api/v2/contacts
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $lang = $this->resolveLang($request);
        $contacts = $user->contacts()
            ->with('platform')
            ->orderBy('id')
            ->get()
            ->map(fn (UserContact $contact) => $this->formatContact($contact, $lang))
            ->values();

        return response()->json([
            'success' => true,
            'count' => $contacts->count(),
            'contacts' => $contacts,
        ]);
    }

    /**
     * GET /api/v2/contacts/{id}
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $contact = $user->contacts()
            ->with('platform')
            ->find($id);

        if (! $contact) {
            return response()->json([
                'success' => false,
                'message' => 'Contact not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'contact' => $this->formatContact($contact, $this->resolveLang($request)),
        ]);
    }

    /**
     * POST /api/v2/contacts/upsert
     */
    public function upsert(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $lang = $this->resolveLang($request);

        if ($request->has('contacts') && is_array($request->input('contacts'))) {
            $validated = $request->validate([
                'contacts' => ['required', 'array', 'min:1'],
                'contacts.*.id' => ['nullable', 'integer'],
                'contacts.*.platform_code' => ['required', 'string', Rule::exists('contact_platforms', 'code')],
                'contacts.*.url' => ['required', 'string', 'max:500'],
                'contacts.*.target_user_type' => ['nullable', 'string', 'max:50'],
            ]);

            $savedContacts = DB::transaction(function () use ($user, $validated, $lang): array {
                $results = [];

                foreach ($validated['contacts'] as $item) {
                    $contact = $this->saveContact($user, $item);
                    $results[] = $this->formatContact($contact, $lang);
                }

                return $results;
            });

            return response()->json([
                'success' => true,
                'message' => 'Contacts saved successfully.',
                'count' => count($savedContacts),
                'contacts' => $savedContacts,
            ]);
        }

        $validated = $request->validate([
            'id' => ['nullable', 'integer'],
            'platform_code' => ['required', 'string', Rule::exists('contact_platforms', 'code')],
            'url' => ['required', 'string', 'max:500'],
            'target_user_type' => ['nullable', 'string', 'max:50'],
        ]);

        $contact = $this->saveContact($user, $validated);

        return response()->json([
            'success' => true,
            'message' => 'Contact saved successfully.',
            'contact' => $this->formatContact($contact, $lang),
        ]);
    }

    /**
     * DELETE /api/v2/contacts/{id}
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $contact = $user->contacts()->find($id);

        if (! $contact) {
            return response()->json([
                'success' => false,
                'message' => 'Contact not found.',
            ], 404);
        }

        $contact->delete();

        return response()->json([
            'success' => true,
            'message' => 'Contact deleted successfully.',
        ]);
    }

    /**
     * @param  array{id?: int|null, platform_code: string, url: string, target_user_type?: string|null}  $item
     */
    private function saveContact(User $user, array $item): UserContact
    {
        $contact = ! empty($item['id'])
            ? $user->contacts()->find($item['id'])
            : null;

        if (! $contact) {
            $contact = UserContact::firstOrNew([
                'user_id' => $user->id,
                'platform_code' => $item['platform_code'],
            ]);
        }

        $contact->url = $item['url'];
        $contact->target_user_type = $item['target_user_type'] ?? $user->user_role_code;
        $contact->save();

        return $contact->load('platform');
    }

    private function resolveLang(Request $request): string
    {
        $lang = strtolower(substr((string) ($request->input('lang') ?? $request->header('Accept-Language', 'ar')), 0, 2));

        return in_array($lang, ['ar', 'fr', 'en'], true) ? $lang : 'ar';
    }

    /**
     * @return array<string, mixed>
     */
    private function formatContact(UserContact $contact, string $lang = 'ar'): array
    {
        return [
            'id' => $contact->id,
            'user_id' => $contact->user_id,
            'platform_code' => $contact->platform_code,
            'platform' => $contact->platform ? [
                'code' => $contact->platform->code,
                'label' => match ($lang) {
                    'fr' => $contact->platform->fr ?? $contact->platform->en ?? $contact->platform->ar,
                    'en' => $contact->platform->en ?? $contact->platform->fr ?? $contact->platform->ar,
                    default => $contact->platform->ar ?? $contact->platform->fr ?? $contact->platform->en,
                },
            ] : null,
            'url' => $contact->url,
            'target_user_type' => $contact->target_user_type,
        ];
    }
}
