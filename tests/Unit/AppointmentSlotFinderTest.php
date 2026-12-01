<?php

namespace Tests\Unit;

use App\Models\Professional;
use App\Models\Service;
use App\Models\Tenant;
use App\Support\AppointmentSlotFinder;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A professional's weekly working_hours recur forever by default -- these
 * cover the optional available_from/available_until bound added on top,
 * for cases like a temporary hiring window that shouldn't keep taking
 * bookings after it closes.
 */
class AppointmentSlotFinderTest extends TestCase
{
    use RefreshDatabase;

    public function test_slots_do_not_appear_before_available_from(): void
    {
        $tenant = Tenant::factory()->create();
        TenantContext::set($tenant);

        // format() (not translatedFormat()) -- the app locale is pt_BR, but
        // AppointmentSlotFinder::DAY_KEYS is always English 3-letter keys.
        $dayKey = strtolower(now()->addDays(3)->format('D'));
        $workingHours = [$dayKey => ['open' => '08:00', 'close' => '18:00', 'break_start' => null, 'break_end' => null]];

        $professional = Professional::create([
            'name' => 'Ana',
            'working_hours' => $workingHours,
            'available_from' => now()->addDays(10)->toDateString(),
            'active' => true,
        ]);
        $service = Service::create(['name' => 'Entrevista', 'duration_minutes' => 30, 'price' => 0, 'active' => true]);

        $slots = (new AppointmentSlotFinder)->availableSlots($professional, $service);

        $this->assertNotEmpty($slots, 'Expected at least one slot after available_from, within the lookahead window.');

        foreach (array_keys($slots) as $date) {
            $this->assertTrue(
                Carbon::parse($date)->gte($professional->available_from),
                "Found a slot on {$date}, before available_from."
            );
        }
    }

    public function test_slots_do_not_appear_after_available_until(): void
    {
        $tenant = Tenant::factory()->create();
        TenantContext::set($tenant);

        // Every weekday enabled so the window itself is what's under test.
        $workingHours = collect(['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'])
            ->mapWithKeys(fn ($day) => [$day => ['open' => '08:00', 'close' => '18:00', 'break_start' => null, 'break_end' => null]])
            ->all();

        $professional = Professional::create([
            'name' => 'Ana',
            'working_hours' => $workingHours,
            'available_until' => now()->addDays(5)->toDateString(),
            'active' => true,
        ]);
        $service = Service::create(['name' => 'Entrevista', 'duration_minutes' => 30, 'price' => 0, 'active' => true]);

        $slots = (new AppointmentSlotFinder)->availableSlots($professional, $service);

        $this->assertNotEmpty($slots);

        foreach (array_keys($slots) as $date) {
            $this->assertTrue(
                Carbon::parse($date)->lte($professional->available_until),
                "Found a slot on {$date}, after available_until."
            );
        }
    }

    public function test_lunch_break_excludes_overlapping_slots(): void
    {
        $tenant = Tenant::factory()->create();
        TenantContext::set($tenant);

        $dayKey = strtolower(now()->addDay()->format('D'));
        $professional = Professional::create([
            'name' => 'Ana',
            'working_hours' => [$dayKey => ['open' => '08:00', 'close' => '18:00', 'break_start' => '12:00', 'break_end' => '13:00']],
            'active' => true,
        ]);
        $service = Service::create(['name' => 'Corte', 'duration_minutes' => 30, 'price' => 0, 'active' => true]);

        $slots = (new AppointmentSlotFinder)->availableSlots($professional, $service);
        $tomorrow = now()->addDay()->toDateString();

        $this->assertArrayHasKey($tomorrow, $slots);

        foreach ($slots[$tomorrow] as $slot) {
            $breakStart = $slot['starts_at']->copy()->setTimeFromTimeString('12:00');
            $breakEnd = $slot['starts_at']->copy()->setTimeFromTimeString('13:00');

            $this->assertFalse(
                $slot['starts_at']->lt($breakEnd) && $slot['ends_at']->gt($breakStart),
                "Slot {$slot['starts_at']} to {$slot['ends_at']} overlaps the lunch break."
            );
        }
    }

    public function test_no_break_set_behaves_like_before(): void
    {
        $tenant = Tenant::factory()->create();
        TenantContext::set($tenant);

        $dayKey = strtolower(now()->addDay()->format('D'));
        $professional = Professional::create([
            'name' => 'Ana',
            'working_hours' => [$dayKey => ['open' => '08:00', 'close' => '10:00', 'break_start' => null, 'break_end' => null]],
            'active' => true,
        ]);
        $service = Service::create(['name' => 'Corte', 'duration_minutes' => 30, 'price' => 0, 'active' => true]);

        $slots = (new AppointmentSlotFinder)->availableSlots($professional, $service);
        $tomorrow = now()->addDay()->toDateString();

        // 08:00-10:00 with no break, 30-min slots -> 4 slots.
        $this->assertCount(4, $slots[$tomorrow]);
    }

    public function test_no_bounds_set_recurs_indefinitely_like_before(): void
    {
        $tenant = Tenant::factory()->create();
        TenantContext::set($tenant);

        $workingHours = collect(['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'])
            ->mapWithKeys(fn ($day) => [$day => ['open' => '08:00', 'close' => '18:00', 'break_start' => null, 'break_end' => null]])
            ->all();

        $professional = Professional::create(['name' => 'Ana', 'working_hours' => $workingHours, 'active' => true]);
        $service = Service::create(['name' => 'Entrevista', 'duration_minutes' => 30, 'price' => 0, 'active' => true]);

        $slots = (new AppointmentSlotFinder)->availableSlots($professional, $service);

        // Lookahead window is 60 days -- with every day enabled and no
        // bound, there should be a slot spanning close to that whole range.
        $this->assertGreaterThan(50, count($slots));
    }
}
