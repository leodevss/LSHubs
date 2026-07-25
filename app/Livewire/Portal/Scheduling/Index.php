<?php

namespace App\Livewire\Portal\Scheduling;

use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Professional;
use App\Models\Service;
use App\Support\AppointmentSlotFinder;
use App\Support\HubTheme;
use App\Support\TenantContext;
use App\Support\WhatsAppNotifier;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.portal')]
class Index extends Component
{
    /** 1 = serviço, 2 = profissional, 3 = horário. */
    public int $step = 1;

    public ?int $selectedServiceId = null;

    public ?int $selectedProfessionalId = null;

    public ?string $selectedDate = null;

    /**
     * Set the moment a not-yet-logged-in visitor taps a slot -- its presence
     * is what shows the quick sign-up modal over step 3, rather than a
     * separate step of its own.
     */
    public ?string $pendingStartsAt = null;

    /** 'new' or 'returning' -- which half of the identify modal is showing. */
    public string $identifyMode = 'new';

    public string $returningCpf = '';

    public string $identifyName = '';

    public string $identifyLastName = '';

    public string $identifyPhone = '';

    public string $identifyCpf = '';

    public bool $showViewAppointmentsModal = false;

    public string $viewAppointmentsCpf = '';

    public ?string $justBookedLabel = null;

    public function mount(): void
    {
        abort_unless(TenantContext::current()->hasModule('scheduling'), 404);

        // Deep link from the "Nossos serviços" showcase on the client's
        // Início: skips straight to picking a professional for that service
        // instead of making them pick it again from the full list.
        $serviceId = (int) request()->query('service');

        if ($serviceId && Service::query()->where('id', $serviceId)->where('active', true)->exists()) {
            $this->selectedServiceId = $serviceId;
            $this->step = 2;
        }
    }

    public function selectService(int $serviceId): void
    {
        $this->selectedServiceId = $serviceId;
        $this->selectedProfessionalId = null;
        $this->selectedDate = null;
        $this->step = 2;
    }

    public function selectProfessional(int $professionalId): void
    {
        $this->selectedProfessionalId = $professionalId;
        $this->selectedDate = null;
        $this->step = 3;
    }

    public function backTo(int $step): void
    {
        $this->step = $step;
        $this->resetErrorBag();
    }

    public function selectDate(string $date): void
    {
        $this->selectedDate = $date;
    }

    /**
     * A visitor who isn't logged in yet doesn't get bounced to a separate
     * login wall before even seeing what's available -- picking a slot only
     * opens a quick one-form sign-up modal right here, at the point they've
     * actually committed to a time. Someone already logged in (e.g.
     * rebooking from Início) skips straight to finalizeBooking().
     */
    public function book(string $startsAt, WhatsAppNotifier $notifier): void
    {
        if (! $this->slotStillFree($startsAt)) {
            $this->addError('slot', 'Esse horário acabou de ser reservado. Escolha outro.');

            return;
        }

        if (Auth::guard('portal')->check()) {
            $this->finalizeBooking($startsAt, Auth::guard('portal')->id(), $notifier);

            return;
        }

        $this->pendingStartsAt = $startsAt;
    }

    public function closeIdentifyModal(): void
    {
        $this->pendingStartsAt = null;
        $this->resetErrorBag();
    }

    public function setIdentifyMode(string $mode): void
    {
        $this->identifyMode = $mode;
        $this->resetErrorBag();
    }

    public function openViewAppointmentsModal(): void
    {
        $this->showViewAppointmentsModal = true;
        $this->resetErrorBag();
    }

    public function closeViewAppointmentsModal(): void
    {
        $this->showViewAppointmentsModal = false;
        $this->reset('viewAppointmentsCpf');
        $this->resetErrorBag();
    }

    /**
     * Lets a returning visitor check/manage what they already booked
     * without having to run the whole pick-a-new-slot flow first -- closing
     * the browser and coming back otherwise left no way to see "seus
     * agendamentos" again except by accident, mid-booking.
     */
    public function viewMyAppointments(): void
    {
        $this->validate(['viewAppointmentsCpf' => ['required', 'string']], [], ['viewAppointmentsCpf' => 'CPF']);

        $customer = $this->lookupByCpf($this->viewAppointmentsCpf, 'viewAppointmentsCpf');

        if ($customer === false) {
            return;
        }

        if (! $customer) {
            $this->addError('viewAppointmentsCpf', 'Não encontramos esse CPF.');

            return;
        }

        Auth::guard('portal')->login($customer);
        session()->regenerate();

        $this->showViewAppointmentsModal = false;
        $this->reset('viewAppointmentsCpf');
    }

    /**
     * Already-registered path: just the CPF, no need to retype name/phone
     * they gave us the first time they booked.
     */
    public function confirmReturning(WhatsAppNotifier $notifier): void
    {
        $this->validate(['returningCpf' => ['required', 'string']], [], ['returningCpf' => 'CPF']);

        $customer = $this->lookupByCpf($this->returningCpf, 'returningCpf');

        if ($customer === false) {
            return;
        }

        if (! $customer) {
            $this->addError('returningCpf', 'Não encontramos esse CPF. Se é sua primeira vez aqui, use "Sou novo por aqui".');

            return;
        }

        $this->loginAndBook($customer, $notifier);
    }

    /**
     * New-customer path: every field at once (nome, sobrenome, WhatsApp,
     * CPF) in one form. If that CPF turns out to already belong to someone
     * (they just didn't realize they'd been here before), log into that
     * account instead of erroring -- friendlier than blocking them.
     */
    public function confirmIdentity(WhatsAppNotifier $notifier): void
    {
        $this->validate([
            'identifyName' => ['required', 'string', 'max:255'],
            'identifyLastName' => ['required', 'string', 'max:255'],
            'identifyPhone' => ['required', 'string', 'max:30'],
            'identifyCpf' => ['required', 'string'],
        ], [], [
            'identifyName' => 'nome',
            'identifyLastName' => 'sobrenome',
            'identifyPhone' => 'telefone',
            'identifyCpf' => 'CPF',
        ]);

        $customer = $this->lookupByCpf($this->identifyCpf, 'identifyCpf');

        if ($customer === false) {
            return;
        }

        if (! $customer) {
            $cpf = preg_replace('/\D/', '', $this->identifyCpf);

            $customer = Customer::query()->create([
                'name' => trim("{$this->identifyName} {$this->identifyLastName}"),
                'phone' => preg_replace('/\D/', '', $this->identifyPhone),
                'cpf' => $cpf,
            ]);
        }

        $this->loginAndBook($customer, $notifier);
    }

    /**
     * @param  string  $errorField  which field gets the rate-limit error if triggered
     * @return Customer|null|false false means validation/rate-limit already handled, stop
     */
    private function lookupByCpf(string $rawCpf, string $errorField): Customer|null|false
    {
        $cpf = preg_replace('/\D/', '', $rawCpf);

        if (strlen($cpf) !== 11) {
            $this->addError($errorField, 'CPF deve ter 11 dígitos.');

            return false;
        }

        // CPF is not a secret (leaks in breaches, appears on documents), so
        // being enough by itself to land inside an existing customer's
        // account needs aggressive throttling against enumeration -- same
        // mitigation as Portal\Auth\CpfLogin.
        $throttleKey = 'portal-scheduling-cpf:'.$cpf.'|'.request()->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $this->addError($errorField, 'Muitas tentativas. Tente novamente em alguns minutos.');

            return false;
        }

        RateLimiter::hit($throttleKey, 60);

        $customer = Customer::query()
            ->where('tenant_id', TenantContext::current()->id)
            ->where('cpf', $cpf)
            ->first();

        if ($customer) {
            RateLimiter::clear($throttleKey);
        }

        return $customer;
    }

    private function loginAndBook(Customer $customer, WhatsAppNotifier $notifier): void
    {
        Auth::guard('portal')->login($customer);
        session()->regenerate();

        if (! $this->pendingStartsAt || ! $this->slotStillFree($this->pendingStartsAt)) {
            $this->addError('slot', 'Esse horário acabou de ser reservado. Escolha outro.');
            $this->pendingStartsAt = null;

            return;
        }

        $this->finalizeBooking($this->pendingStartsAt, $customer->id, $notifier);
    }

    private function slotStillFree(string $startsAt): bool
    {
        $service = Service::query()->find($this->selectedServiceId);
        $professional = Professional::query()->find($this->selectedProfessionalId);
        abort_unless($service && $professional, 404);

        $start = Carbon::parse($startsAt);
        $end = $start->copy()->addMinutes($service->duration_minutes);

        if ($start->lt(now())) {
            return false;
        }

        return ! Appointment::query()
            ->where('professional_id', $professional->id)
            ->where('status', 'confirmed')
            ->where('starts_at', '<', $end)
            ->where('ends_at', '>', $start)
            ->exists();
    }

    private function finalizeBooking(string $startsAt, int $customerId, WhatsAppNotifier $notifier): void
    {
        $service = Service::query()->find($this->selectedServiceId);
        $professional = Professional::query()->find($this->selectedProfessionalId);

        $start = Carbon::parse($startsAt);
        $end = $start->copy()->addMinutes($service->duration_minutes);

        Appointment::query()->create([
            'customer_id' => $customerId,
            'professional_id' => $professional->id,
            'service_id' => $service->id,
            'starts_at' => $start,
            'ends_at' => $end,
            'status' => 'confirmed',
        ]);

        $customer = Customer::query()->find($customerId);

        if ($customer?->phone) {
            $message = sprintf(
                "Olá, %s! Seu agendamento foi confirmado: %s com %s, dia %s às %s. Até lá!",
                explode(' ', $customer->name)[0],
                $service->name,
                $professional->name,
                $start->format('d/m'),
                $start->format('H:i'),
            );

            $notifier->send(TenantContext::current(), $customer->phone, $message);
        }

        $this->justBookedLabel = $start->translatedFormat('d/m').' às '.$start->format('H:i');
        $this->step = 1;
        $this->selectedServiceId = null;
        $this->selectedProfessionalId = null;
        $this->selectedDate = null;
        $this->pendingStartsAt = null;
        $this->identifyMode = 'new';
        $this->reset('identifyName', 'identifyLastName', 'identifyPhone', 'identifyCpf', 'returningCpf');
    }

    public function cancel(int $appointmentId): void
    {
        // Scoping by customer_id (not just id) keeps one customer from
        // cancelling another's booking by guessing/incrementing the id.
        Appointment::query()
            ->where('id', $appointmentId)
            ->where('customer_id', Auth::guard('portal')->id())
            ->update(['status' => 'cancelled']);
    }

    public function render(AppointmentSlotFinder $slotFinder)
    {
        $selectedService = $this->selectedServiceId ? Service::query()->find($this->selectedServiceId) : null;
        $selectedProfessional = $this->selectedProfessionalId ? Professional::query()->find($this->selectedProfessionalId) : null;

        $slotsByDate = [];
        $periodsForSelectedDate = [];

        if ($this->step === 3 && $selectedService && $selectedProfessional) {
            $slotsByDate = $slotFinder->availableSlots($selectedProfessional, $selectedService);

            if ($this->selectedDate === null || ! isset($slotsByDate[$this->selectedDate])) {
                $this->selectedDate = array_key_first($slotsByDate);
            }

            if ($this->selectedDate) {
                $periodsForSelectedDate = $slotFinder->groupByPeriod($slotsByDate[$this->selectedDate]);
            }
        }

        $isLoggedIn = Auth::guard('portal')->check();

        return view('livewire.portal.scheduling.index', [
            'theme' => HubTheme::current(),
            'services' => Service::query()->where('active', true)->orderBy('position')->get(),
            'professionals' => Professional::query()->where('active', true)->orderBy('position')->get(),
            'periodsForSelectedDate' => $periodsForSelectedDate,
            'selectedService' => $selectedService,
            'selectedProfessional' => $selectedProfessional,
            'slotsByDate' => $slotsByDate,
            'pendingSlotLabel' => $this->pendingStartsAt
                ? Carbon::parse($this->pendingStartsAt)->translatedFormat('d/m \à\s H:i')
                : null,
            'myAppointments' => $isLoggedIn
                ? Appointment::query()
                    ->with(['professional', 'service'])
                    ->where('customer_id', Auth::guard('portal')->id())
                    ->where('status', 'confirmed')
                    ->where('starts_at', '>=', now())
                    ->orderBy('starts_at')
                    ->get()
                : collect(),
        ]);
    }
}
