<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\UploadFieldPhotosRequest;
use App\Services\FieldService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class OwnerFieldPhotoController extends Controller
{
    use ApiResponse;

    public function __construct(private FieldService $fields) {}

    // POST /owner/fields/{field}/photos   (multipart: photos[])
    public function store(UploadFieldPhotosRequest $request, int $field): JsonResponse
    {
        $field  = $request->user()->fields()->findOrFail($field);
        $photos = $this->fields->addPhotos($field, $request->file('photos'));

        return $this->success(
            $photos->map(fn ($p) => $p->only(['id', 'url', 'thumbnail_url', 'is_cover']))->values(),
            'Photos uploaded.',
            201
        );
    }

    // PATCH /owner/fields/{field}/photos/{photo}/cover
    public function cover(Request $request, int $field, int $photo): JsonResponse
    {
        $field = $request->user()->fields()->findOrFail($field);
        $photo = $field->photos()->findOrFail($photo);

        return $this->success(
            $this->fields->setCover($field, $photo)->only(['id', 'url', 'thumbnail_url', 'is_cover']),
            'Cover photo updated.'
        );
    }

    // DELETE /owner/fields/{field}/photos/{photo}
    public function destroy(Request $request, int $field, int $photo): Response
    {
        $field = $request->user()->fields()->findOrFail($field);
        $photo = $field->photos()->findOrFail($photo);

        $this->fields->deletePhoto($photo);

        return response()->noContent();
    }
}
