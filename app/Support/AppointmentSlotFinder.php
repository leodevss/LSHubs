<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\Professional;
use App\Models\Service;
use Carbon\Carbon;

/**
 * Shared between the client-facing booking wizard (Portal\Scheduling\Index)
 * and the lojista's reschedule screen (Admin\Appointments\Reschedule) --
 * both need "what times are actually free for this professional/service".
 */
class AppointmentSlotFinder
{
    private const DAY_KEYS = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'];

    private const LOOKAHEAD_DAYS = 60;

    /**
     * @param  int|null  $excludeAppointmentId  the appointment being
     *                                          rescheduled shouldn't block its own current slot from
     *                                          reappearing as available while picking a new time
     * @return array<string, array<int, array{starts_at: Carbon, ends_at: Carbon}>> keyed by Y-m-d
     */
    public function availableSlots(Professional $professional, Service $service, ?int $excludeAppointmentId = null): array
    {
        $workingHours = $professional->working_hours ?: [];
        $duration = $service->duration_minutes;

        $rangeEnd = now()->copy()->addDays(self::LOOKAHEAD_DAYS)->endOfDay();

        $booked = Appointment::query()
            ->where('professional_id', $professional->id)
            ->where('status', 'confirmed')
            ->when($excludeAppointmentId, fn ($query) => $query->where('id', '!=', $excludeAppointmentId))
            ->whereBetween('starts_at', [now()->copy()->startOfDay(), $rangeEnd])
            ->get(['starts_at', 'ends_at']);

        $slotsByDate = [];

        for ($date = now()->copy()->startOfDay(); $date->lte($rangeEnd); $date->addDay()) {
            $dayKey = self::DAY_KEYS[$date->dayOfWeekIso - 1];

            if (! isset($workingHours[$dayKey]) || ! $professional->isAvailableOn($date)) {
                continue;
            }

            $dayHours = $workingHours[$dayKey];
            $slotStart = $date->copy()->setTimeFromTimeString($dayHours['open']);
            $dayClose = $date->copy()->setTimeFromTimeString($dayHours['close']);

            // Nobody works through lunch -- both bounds are optional, so a
            // day with no break set behaves exactly as before.
            $breakStart = ! empty($dayHours['break_start']) ? $date->copy()->setTimeFromTimeString($dayHours['break_start']) : null;
            $breakEnd = ! empty($dayHours['break_end']) ? $date->copy()->setTimeFromTimeString($dayHours['break_end']) : null;

            $daySlots = [];

            while ($slotStart->copy()->addMinutes($duration)->lte($dayClose)) {
                $slotEnd = $slotStart->copy()->addMinutes($duration);

                $overlapsBreak = $breakStart && $breakEnd
                    && $slotStart->lt($breakEnd) && $slotEnd->gt($breakStart);

                if ($slotStart->gt(now()) && ! $overlapsBreak && ! $booked->contains(
                    fn ($appointment) => $slotStart->lt($appointment->ends_at) && $slotEnd->gt($appointment->starts_at)
                )) {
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
     * Groups a day's slots into Manhã/Tarde/Noite, dropping empty periods.
     *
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
