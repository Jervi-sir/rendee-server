<?php

namespace App\Http\Controllers\V2\Patient;

use App\Http\Controllers\Controller;
use App\Models\LikedPartner;
use App\Models\Partner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ActionController extends Controller
{
    /**
     * POST /api/v2/patient/toggle-like
     */
    public function toggleLike(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $validated = $request->validate([
            'partner_id' => ['required', 'integer', 'min:1'],
        ]);

        $partner = Partner::find($validated['partner_id']);

        if (! $partner) {
            return response()->json([
                'success' => false,
                'message' => 'Partner not found.',
            ], 404);
        }

        $like = LikedPartner::where('user_id', $user->id)
            ->where('partner_id', $partner->id)
            ->first();

        if ($like) {
            $like->delete();
            $isLiked = false;
        } else {
            LikedPartner::create([
                'user_id' => $user->id,
                'partner_id' => $partner->id,
            ]);
            $isLiked = true;
        }

        $likesCount = LikedPartner::where('partner_id', $partner->id)->count();

        return response()->json([
            'success' => true,
            'message' => $isLiked ? 'Liked successfully.' : 'Unliked successfully.',
            'is_liked' => $isLiked,
            'likes_count' => $likesCount,
            'partner_id' => $partner->id,
        ]);
    }
}
