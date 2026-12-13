<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\OwnerEarning;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EarningService
{
    /**
     * هتتنادى من الـ PaymentService بعد تأكيد الدفع (جوه نفس الـ transaction).
     * idempotent: لو اتنادت مرتين على نفس الحجز ما تعملش صف تاني.
     */
    public function recordForBooking(Booking $booking): OwnerEarning
    {
        $gross      = $booking->total_price;
        $commission = intdiv($gross * (int) config('booking.commission_percent'), 100);

        return OwnerEarning::firstOrCreate(
            ['booking_id' => $booking->id],
            [
                'owner_id'   => $booking->field->owner_id,
                'gross'      => $gross,
                'commission' => $commission,
                'net'        => $gross - $commission,
                'status'     => OwnerEarning::STATUS_PENDING,
            ]
        );
    }

    public function summary(User $owner, ?string $from = null, ?string $to = null): array
    {
        $base = OwnerEarning::where('owner_id', $owner->id)
            ->when($from, fn ($q) => $q->whereDate('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('created_at', '<=', $to));

        $totals = (clone $base)
            ->selectRaw('COUNT(*) AS bookings_count, COALESCE(SUM(gross),0) AS gross,
                         COALESCE(SUM(commission),0) AS commission, COALESCE(SUM(net),0) AS net')
            ->first();

        $byStatus = (clone $base)->selectRaw('status, SUM(net) AS net')->groupBy('status')->pluck('net', 'status');

        return [
            'bookings_count' => (int) $totals->bookings_count,
            'gross'          => (int) $totals->gross,
            'commission'     => (int) $totals->commission,
            'net'            => (int) $totals->net,
            'net_by_status'  => [
                'pending'   => (int) ($byStatus[OwnerEarning::STATUS_PENDING] ?? 0),
                'available' => (int) ($byStatus[OwnerEarning::STATUS_AVAILABLE] ?? 0),
                'paid_out'  => (int) ($byStatus[OwnerEarning::STATUS_PAID_OUT] ?? 0),
            ],
        ];
    }

    public function list(User $owner, ?string $from = null, ?string $to = null): LengthAwarePaginator
    {
        return OwnerEarning::where('owner_id', $owner->id)
            ->with('booking.field:id,name')
            ->when($from, fn ($q) => $q->whereDate('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('created_at', '<=', $to))
            ->latest()
            ->paginate(20);
    }
}
