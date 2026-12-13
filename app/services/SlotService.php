<?php

namespace App\Services;

use App\Exceptions\SlotUnavailableException;
use App\Models\Booking;
use App\Models\Field;
use Carbon\Carbon;

class SlotService
{
    /**
     * المواعيد المحسوبة ليوم معين (مش متخزنة في الداتابيز).
     */
    public function forDate(Field $field, Carbon $date): array
    {
        $date  = $date->copy()->startOfDay();
        $hours = $field->workingHours()->where('day_of_week', $date->dayOfWeek)->first();

        if (! $hours) {
            return [];
        }

        $open  = $date->copy()->setTimeFromTimeString($hours->open_time);
        $close = $date->copy()->setTimeFromTimeString($hours->close_time);
        $step  = $field->slot_minutes;

        $busy = $field->bookings()->blocking()->overlapping($open, $close)->get(['starts_at', 'ends_at'])
            ->concat(
                $field->blockedSlots()
                    ->where('starts_at', '<', $close)
                    ->where('ends_at', '>', $open)
                    ->get(['starts_at', 'ends_at'])
            );

        $slots = [];

        for ($start = $open->copy(); $start->copy()->addMinutes($step)->lte($close); $start->addMinutes($step)) {
            $end = $start->copy()->addMinutes($step);

            $isBusy = $busy->contains(
                fn ($b) => $b->starts_at->lt($end) && $b->ends_at->gt($start)
            );

            $slots[] = [
                'start_time'   => $start->format('H:i'),
                'end_time'     => $end->format('H:i'),
                'price'        => (int) round($field->price_per_hour * $step / 60),
                'is_available' => ! $isBusy && $start->gt(now()),
            ];
        }

        return $slots;
    }

    /**
     * لازم تتنادى جوه الـ transaction وبعد lockForUpdate على الملعب.
     *
     * @throws SlotUnavailableException
     */
    public function assertBookable(Field $field, Carbon $start, Carbon $end): void
    {
        if ($end->lte($start)) {
            throw new SlotUnavailableException('End time must be after start time.');
        }

        if ($start->lt(now())) {
            throw new SlotUnavailableException('You cannot book a time in the past.');
        }

        $hours = $field->workingHours()->where('day_of_week', $start->dayOfWeek)->first();

        if (! $hours) {
            throw new SlotUnavailableException('The field is closed on this day.');
        }

        $open  = $start->copy()->setTimeFromTimeString($hours->open_time);
        $close = $start->copy()->setTimeFromTimeString($hours->close_time);

        if ($start->lt($open) || $end->gt($close)) {
            throw new SlotUnavailableException('The requested time is outside working hours.');
        }

        $step     = $field->slot_minutes;
        $offset   = (int) $open->diffInMinutes($start);
        $duration = (int) $start->diffInMinutes($end);

        if ($offset % $step !== 0 || $duration % $step !== 0) {
            throw new SlotUnavailableException("Bookings must follow {$step}-minute slots.");
        }

        $blocked = $field->blockedSlots()
            ->where('starts_at', '<', $end)
            ->where('ends_at', '>', $start)
            ->exists();

        if ($blocked) {
            throw new SlotUnavailableException('The field is not available at this time.');
        }

        // شرط التقاطع: existing.start < new.end AND existing.end > new.start
        $taken = Booking::where('field_id', $field->id)
            ->blocking()
            ->overlapping($start, $end)
            ->exists();

        if ($taken) {
            throw new SlotUnavailableException('This time slot has just been booked.');
        }
    }
}
