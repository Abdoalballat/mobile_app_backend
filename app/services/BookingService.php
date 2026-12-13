<?php

namespace App\Services;

use App\Exceptions\SlotUnavailableException;
use App\Models\Booking;
use App\Models\Field;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class BookingService
{
    public function __construct(private SlotService $slots) {}

    /**
     * @param array{field_id:int,date:string,start_time:string,end_time:string} $data
     */
    public function create(User $player, array $data): Booking
    {
        $start = Carbon::createFromFormat('Y-m-d H:i', "{$data['date']} {$data['start_time']}");
        $end   = Carbon::createFromFormat('Y-m-d H:i', "{$data['date']} {$data['end_time']}");

        // 3 محاولات لو حصل deadlock
        return DB::transaction(function () use ($player, $data, $start, $end) {
            // القفل على صف الملعب بيرتّب الحجوزات على نفس الملعب واحد ورا التاني
            $field = Field::active()->lockForUpdate()->find($data['field_id']);

            if (! $field) {
                throw new SlotUnavailableException('This field is not available for booking.');
            }

            $pending = Booking::where('player_id', $player->id)
                ->where('status', Booking::STATUS_PENDING)
                ->where('expires_at', '>', now())
                ->count();

            if ($pending >= config('booking.max_pending_per_player')) {
                abort(429, 'You have too many unpaid bookings. Complete or cancel them first.');
            }

            $this->slots->assertBookable($field, $start, $end);

            $minutes = (int) $start->diffInMinutes($end);

            return Booking::create([
                'field_id'     => $field->id,
                'player_id'    => $player->id,
                'booking_date' => $start->toDateString(),
                'start_time'   => $start->format('H:i:s'),
                'end_time'     => $end->format('H:i:s'),
                'starts_at'    => $start,
                'ends_at'      => $end,
                'total_price'  => (int) round($field->price_per_hour * $minutes / 60),
                'status'       => Booking::STATUS_PENDING,
                'expires_at'   => now()->addMinutes(config('booking.pending_minutes')),
            ]);
        }, 3);
    }

    public function cancel(Booking $booking): Booking
    {
        return DB::transaction(function () use ($booking) {
            $booking = Booking::lockForUpdate()->findOrFail($booking->id);

            if (! in_array($booking->status, [Booking::STATUS_PENDING, Booking::STATUS_CONFIRMED], true)) {
                abort(409, 'This booking cannot be cancelled.');
            }

            if ($booking->starts_at->isPast()) {
                abort(409, 'You cannot cancel a booking that has already started.');
            }

            // TODO بعد الدفع: لو confirmed -> استرجاع الفلوس + عكس owner_earnings
            $booking->update([
                'status'       => Booking::STATUS_CANCELLED,
                'cancelled_at' => now(),
                'expires_at'   => null,
            ]);

            return $booking;
        });
    }

    /** بتتنادى كل دقيقة من الـ scheduler. */
    public function expirePending(): int
    {
        return Booking::expirable()->update(['status' => Booking::STATUS_EXPIRED]);
    }

    public function listForPlayer(User $player, ?string $status = null): LengthAwarePaginator
    {
        return $player->bookings()
            ->with('field.coverPhoto')
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest('starts_at')
            ->paginate(15);
    }

    /** @param array{date?:string,status?:string} $filters */
    public function listForOwner(User $owner, array $filters = []): LengthAwarePaginator
    {
        return Booking::query()
            ->whereIn('field_id', $owner->fields()->withTrashed()->select('id'))
            ->with(['field', 'player:id,name,phone'])
            ->when(
                $filters['status'] ?? null,
                fn ($q, $s) => $q->where('status', $s),
                fn ($q) => $q->whereIn('status', [Booking::STATUS_CONFIRMED, Booking::STATUS_COMPLETED])
            )
            ->when($filters['date'] ?? null, fn ($q, $d) => $q->whereDate('booking_date', $d))
            ->orderBy('starts_at')
            ->paginate(20);
    }
}
