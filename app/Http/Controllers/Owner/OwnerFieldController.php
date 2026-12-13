<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveFieldRequest;
use App\Http\Resources\FieldResource;
use App\Services\FieldService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class OwnerFieldController extends Controller
{
    public function __construct(private FieldService $fields) {}

    // GET /owner/fields
    public function index(Request $request): AnonymousResourceCollection
    {
        $fields = $request->user()->fields()->with(['coverPhoto', 'area.city'])->latest()->paginate(15);

        return FieldResource::collection($fields);
    }

    // POST /owner/fields
    public function store(SaveFieldRequest $request): JsonResponse
    {
        $field = $this->fields->create($request->user(), $request->validated());

        return (new FieldResource($field->load(['area.city', 'workingHours'])))
            ->response()
            ->setStatusCode(201);
    }

    // GET /owner/fields/{id}
    public function show(Request $request, int $id): FieldResource
    {
        // الملاعب بتاعت الأونر نفسه بس -> غير كده 404
        $field = $request->user()->fields()->with(['photos', 'area.city', 'workingHours'])->findOrFail($id);

        return new FieldResource($field);
    }

    // PUT/PATCH /owner/fields/{id}
    public function update(SaveFieldRequest $request, int $id): FieldResource
    {
        $field = $request->user()->fields()->findOrFail($id);

        $field = $this->fields->update($field, $request->validated());

        return new FieldResource($field->load(['photos', 'area.city', 'workingHours']));
    }

    // DELETE /owner/fields/{id}
    public function destroy(Request $request, int $id): Response
    {
        $field = $request->user()->fields()->findOrFail($id);

        $this->fields->delete($field);

        return response()->noContent();
    }
}
