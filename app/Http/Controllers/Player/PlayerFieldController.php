<?php

namespace App\Http\Controllers\Player;

use App\Http\Controllers\Controller;
use App\Http\Resources\FieldResource;
use App\Models\Field;
use App\Services\FieldService;
use App\Services\SlotService;
use App\Traits\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PlayerFieldController extends Controller
{
    use ApiResponse;

    public function __construct(
        private FieldService $fields,
        private SlotService $slots,
    ) {}

    // GET /fields?area_id=&city_id=&q=&lat=&lng=&radius=
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'area_id' => ['nullable', 'integer', 'exists:areas,id'],
            'city_id' => ['nullable', 'integer', 'exists:cities,id'],
            'q'       => ['nullable', 'string', 'max:100'],
            'lat'     => ['nullable', 'numeric', 'between:-90,90', 'required_with:lng'],
            'lng'     => ['nullable', 'numeric', 'between:-180,180', 'required_with:lat'],
            'radius'  => ['nullable', 'numeric', 'min:1', 'max:100'],
        ]);

        return FieldResource::collection($this->fields->search($filters));
    }

    // GET /fields/{id}
    public function show(int $id): FieldResource
    {
        $field = Field::active()
            ->with(['photos', 'area.city', 'workingHours'])
            ->findOrFail($id);

        return new FieldResource($field);
    }

    // GET /fields/{id}/slots?date=2026-12-15
    public function slots(Request $request, int $id): JsonResponse
    {
        $data  = $request->validate(['date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today']]);
        $field = Field::active()->findOrFail($id);

        return $this->success([
            'field_id' => $field->id,
            'date'     => $data['date'],
            'slots'    => $this->slots->forDate($field, Carbon::createFromFormat('Y-m-d', $data['date'])),
        ]);
    }
}
