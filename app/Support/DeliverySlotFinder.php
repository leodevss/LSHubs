<?php

namespace App\Support;

use App\Models\DeliverySetting;
use App\Models\Order;
use Carbon\Carbon;

/**
 * Sibling of AppointmentSlotFinder, not a shared abstraction over it: that
 * class is tightly bound to a single Professional's exclusive calendar
 * (0-or-1 booking per slot). Delivery has no "professional" -- it has
 * store-wide capacity (N orders per slot) -- so the conflict check here is a
 * count comparison instead of a boolean exists() check.
 */
class DeliverySlotFinder
{
    private const DAY_KEYS = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'];

    /** Delivery windows are booked much closer to today than a service appointment -- no need to show 60 days out. */
    private const LOOKAHEAD_DAYS = 14;

    /**
     * @param  int|null  $excludeOrderId  the order being edited shouldn't block its own current slot
     * @return array<string, array<int, array{starts_at: Carbon, ends_at: Carbon}>> keyed by Y-m-d
     */
    public function availableSlots(DeliverySetting $settings, ?int $excludeOrderId = null): array
    {
        $workingHours = $settings->working_hours ?: [];
        $duration = $settings->slot_duration_minutes;
        $capacity = $settings->capacity_per_slot;

        $rangeEnd = now()->copy()->addDays(self::LOOKAHEAD_DAYS)->endOfDay();

        $booked = Order::query()
            ->whereNotNull('scheduled_slot_starts_at')
            ->where('status', '!=', 'cancelado')
            ->when($excludeOrderId, fn ($query) => $query->where('id', '!=', $excludeOrderId))
            ->whereBetween('scheduled_slot_starts_at', [now()->copy()->startOfDay(), $rangeEnd])
            ->get(['scheduled_slot_starts_at', 'scheduled_slot_ends_at']);

        $slotsByDate = [];

        for ($date = now()->copy()->startOfDay(); $date->lte($rangeEnd); $date->addDay()) {
            $dayKey = self::DAY_KEYS[$date->dayOfWeekIso - 1];

            if (! isset($workingHours[$dayKey])) {
                continue;
            }

            [$open, $close] = $workingHours[$dayKey];
            $slotStart = $date->copy()->setTimeFromTimeString($open);
            $dayClose = $date->copy()->setTimeFromTimeString($close);
            $daySlots = [];

            while ($slotStart->copy()->addMinutes($duration)->lte($dayClose)) {
                $slotEnd = $slotStart->copy()->addMinutes($duration);

                $overlapping = $booked->filter(
                    fn ($order) => $slotStart->lt($order->scheduled_slot_ends_at) && $slotEnd->gt($order->scheduled_slot_starts_at)
                )->count();

                if ($slotStart->gt(now()) && $overlapping < $capacity) {
                    $daySlots[] = ['starts_at' => $slotStart->copy(), 'ends_at' => $slotEnd->copy()];
                }

                $slotStart->addMinutes($duration);
            }

            if ($daySlots) {
                $slotsByDate[$date->toDateString()] = $daySlots;
            }
        }

        return $slotsByDate;
    }

    /**
     * @param  array<int, array{starts_at: Carbon, ends_at: Carbon}>  $daySlots
     * @return array<string, array<int, array{starts_at: Carbon, ends_at: Carbon}>>
     */
    public function groupByPeriod(array $daySlots): array
    {
        $periods = ['Manhã' => [], 'Tarde' => [], 'Noite' => []];

        foreach ($daySlots as $slot) {
            $hour = $slot['starts_at']->hour;
            $periods[$hour < 12 ? 'Manhã' : ($hour < 18 ? 'Tarde' : 'Noite')][] = $slot;
        }

        return array_filter($periods);
    }
}
