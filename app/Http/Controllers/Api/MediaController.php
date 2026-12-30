<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveMediaRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class MediaController extends Controller
{
    // Endpoint baca ini dipakai sebagai katalog publik FlipPlay.
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'type' => ['sometimes', 'nullable', Rule::in(['film', 'series', 'game', 'music'])],
        ]);

        $user = $this->authenticatedUser($request);

        $items = Media::query()
            ->when(!empty($filters['search']), function ($query) use ($filters): void {
                $term = '%' . $filters['search'] . '%';
                $query->where(function ($sub) use ($term): void {
                    $sub->where('title', 'like', $term)
                        ->orWhere('genre', 'like', $term)
                        ->orWhere('description', 'like', $term);
                });
            })
            ->when(!empty($filters['type']), function ($query) use ($filters): void {
                $query->where('type', $filters['type']);
            })
            ->withCount(['users', 'likedBy'])
            ->when($user, function ($query) use ($user): void {
                $query->withExists(['likedBy as is_liked' => function ($sub) use ($user): void {
                    $sub->where('media_likes.user_id', $user->id);
                }]);
            })
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        return MediaResource::collection($items);
    }

    public function show(Request $request, Media $media): MediaResource
    {
        $user = $this->authenticatedUser($request);

        $media->load('users')->loadCount(['users', 'likedBy']);
        $media->setAttribute('is_liked', $user ? $media->likedBy()->where('user_id', $user->id)->exists() : false);

        return new MediaResource($media);
    }

    private function authenticatedUser(Request $request): ?User
    {
        try {
            return auth('api')->user();
        } catch (\Throwable) {
            return null;
        }
    }

    // Seluruh method tulis di controller ini hanya dipanggil dari route Creator Studio.
    public function store(SaveMediaRequest $request): JsonResponse
    {
        $data = $request->validated();
        $thumbnail = $request->file('thumbnail');
        unset($data['thumbnail']);

        if ($thumbnail) {
            $data['thumbnail_path'] = $thumbnail->store('media/thumbnails', 'public');
        }

        $media = Media::create($data);

        return (new MediaResource($media))
            ->additional(['message' => 'Konten berhasil ditambahkan.'])
            ->response()
            ->setStatusCode(201);
    }

    public function update(SaveMediaRequest $request, Media $media): MediaResource
    {
        $data = $request->validated();
        $thumbnail = $request->file('thumbnail');
        unset($data['thumbnail']);

        $oldThumbnailPath = $media->thumbnail_path;

        if ($thumbnail) {
            $data['thumbnail_path'] = $thumbnail->store('media/thumbnails', 'public');
        }

        $media->update($data);

        if ($thumbnail && $oldThumbnailPath) {
            Storage::disk('public')->delete($oldThumbnailPath);
        }

        return new MediaResource($media->refresh());
    }

    public function destroy(Media $media): JsonResponse
    {
        $thumbnailPath = $media->thumbnail_path;
        $media->delete(); // Relasi pivot ikut terhapus melalui ON DELETE CASCADE.

        if ($thumbnailPath) {
            Storage::disk('public')->delete($thumbnailPath);
        }

        return response()->json([
            'message' => 'Konten berhasil dihapus.',
            'data' => null,
        ], 200);
    }
}
