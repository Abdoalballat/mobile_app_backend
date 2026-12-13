<?php

namespace App\Http\Controllers\Player;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookingRequest;
use App\Http\Resources\BookingResource;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PlayerBookingController extends Controller
{
    public function __construct(private BookingService $bookings) {}

    // GET /bookings?status=
    public function index(Request $request): AnonymousResourceCollection
    {
        $status = $request->validate([
            'status' => ['nullable', 'in:pending,confirmed,cancelled,expired,completed'],
        ])['status'] ?? null;

        return BookingResource::collection($this->bookings->listForPlayer($request->user(), $status));
    }

    // POST /bookings
    public function store(StoreBookingRequest $request): JsonResponse
    {
        $booking = $this->bookings->create($request->user(), $request->validated());

        return (new BookingResource($booking->load('field')))
            ->additional(['message' => 'Booking created. Complete the payment before it expires.'])
            ->response()
            ->setStatusCode(201);
    }

    // GET /bookings/{id}
    public function show(Request $request, int $id): BookingResource
    {
        // بنجيب من حجوزات اللاعب نفسه بس، فمحدّش يشوف حجز غيره
        $booking = $request->user()->bookings()->with('field.coverPhoto')->findOrFail($id);

        return new BookingResource($booking);
    }

    // POST /bookings/{id}/cancel
    public function cancel(Request $request, int $id): BookingResource
    {
        $booking = $request->user()->bookings()->findOrFail($id);

        return new BookingResource($this->bookings->cancel($booking)->load('field'));
    }
}
