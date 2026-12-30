<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MediaLikeController extends Controller
{
    public function toggle(Request $request, Media $media): JsonResponse
    {
        $user = $request->user('api');
        $liked = $media->likedBy()->where('user_id', $user->id)->exists();

        if ($liked) {
            $media->likedBy()->detach($user->id);
        } else {
            $media->likedBy()->attach($user->id);
        }

        return response()->json([
            'message' => $liked ? 'Suka dibatalkan.' : 'Konten disukai.',
            'data' => [
                'liked' => !$liked,
                'likes_count' => $media->likedBy()->count(),
            ],
        ]);
    }
}
