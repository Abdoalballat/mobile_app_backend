<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class OwnerBookingController extends Controller
{
    public function __construct(private BookingService $bookings) {}

    // GET /owner/bookings?date=2026-12-15&status=confirmed
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'date'   => ['nullable', 'date_format:Y-m-d'],
            'status' => ['nullable', 'in:pending,confirmed,cancelled,expired,completed'],
        ]);

        return BookingResource::collection($this->bookings->listForOwner($request->user(), $filters));
    }
}
