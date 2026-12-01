<?php

namespace App\Livewire\Admin\Appointments;

use App\Jobs\SendWhatsAppMessage;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Professional;
use App\Models\Service;
use App\Support\AppointmentSlotFinder;
use App\Support\TenantContext;
use Carbon\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Lets the lojista register an appointment booked outside the app (phone
 * call, WhatsApp chat) so it shows up on the same calendar as self-service
 * bookings -- otherwise those never enter the system at all.
 */
#[Layout('layouts.admin')]
class Create extends Component
{
    public ?int $selectedServiceId = null;

    public ?int $selectedProfessionalId = null;

    public ?string $selectedDate = null;

    public ?string $selectedSlotStartsAt = null;

    public string $customerCpf = '';

    public ?Customer $customer = null;

    public bool $customerSearched = false;

    public string $newCustomerName = '';

    public string $newCustomerPhone = '';

    public bool $notifyCustomer = true;

    public function mount(): void
    {
        abort_unless(TenantContext::current()->hasModule('scheduling'), 404);

        // Vindo da ficha do cliente (?customer=ID): já começa com ele escolhido.
        if ($id = request()->integer('customer')) {
            $this->customer = Customer::query()->find($id);
            $this->customerCpf = (string) $this->customer?->cpf;
            $this->customerSearched = (bool) $this->customer;
        }
    }

    public function updatedSelectedServiceId(): void
    {
        $this->selectedDate = null;
        $this->selectedSlotStartsAt = null;
    }

    public function updatedSelectedProfessionalId(): void
    {
        $this->selectedDate = null;
        $this->selectedSlotStartsAt = null;
    }

    public function selectDate(string $date): void
    {
        $this->selectedDate = $date;
        $this->selectedSlotStartsAt = null;
    }

    public function selectSlot(string $startsAt): void
    {
        $this->selectedSlotStartsAt = $startsAt;
    }

    public function searchCustomer(): void
    {
        $this->validate(['customerCpf' => ['required', 'string']], [], ['customerCpf' => 'CPF']);

        $cpf = preg_replace('/\D/', '', $this->customerCpf);

        if (strlen($cpf) !== 11) {
            $this->addError('customerCpf', 'CPF deve ter 11 dígitos.');

            return;
        }

        $this->customer = Customer::query()
            ->where('tenant_id', TenantContext::current()->id)
            ->where('cpf', $cpf)
            ->first();

        $this->customerSearched = true;
        $this->newCustomerName = '';
        $this->newCustomerPhone = '';
    }

    public function changeCustomer(): void
    {
        $this->customer = null;
        $this->customerSearched = false;
        $this->reset('customerCpf', 'newCustomerName', 'newCustomerPhone');
    }

    public function save(): void
    {
        $this->validate([
            'selectedServiceId' => ['required'],
            'selectedProfessionalId' => ['required'],
            'selectedSlotStartsAt' => ['required'],
        ], [
            'selectedServiceId.required' => 'Escolha um serviço.',
            'selectedProfessionalId.required' => 'Escolha um profissional.',
            'selectedSlotStartsAt.required' => 'Escolha um horário livre.',
        ]);

        $customer = $this->customer;

        if (! $customer) {
            if (! $this->customerSearched) {
                $this->addError('customerCpf', 'Busque o CPF do cliente primeiro.');

                return;
            }

            $this->validate([
                'newCustomerName' => ['required', 'string', 'max:255'],
                'newCustomerPhone' => ['required', 'string', 'max:30'],
            ], [], ['newCustomerName' => 'nome', 'newCustomerPhone' => 'telefone']);

            $cpf = preg_replace('/\D/', '', $this->customerCpf);

            $customer = Customer::query()->create([
                'name' => $this->newCustomerName,
                'phone' => preg_replace('/\D/', '', $this->newCustomerPhone),
                'cpf' => $cpf,
            ]);
        }

        $service = Service::query()->find($this->selectedServiceId);
        $professional = Professional::query()->find($this->selectedProfessionalId);

        $start = Carbon::parse($this->selectedSlotStartsAt);
        $end = $start->copy()->addMinutes($service->duration_minutes);

        // Same overlap check AppointmentSlotFinder already used to build the
        // slot list -- guards against the rare double-booking race where
        // someone else takes this exact slot between listing and saving.
        $taken = Appointment::query()
            ->where('professional_id', $professional->id)
            ->where('status', 'confirmed')
            ->where('starts_at', '<', $end)
            ->where('ends_at', '>', $start)
            ->exists();

        if ($taken) {
            $this->addError('selectedSlotStartsAt', 'Esse horário acabou de ser ocupado. Escolha outro.');
            $this->selectedSlotStartsAt = null;

            return;
        }

        Appointment::query()->create([
            'customer_id' => $customer->id,
            'professional_id' => $professional->id,
            'service_id' => $service->id,
            'starts_at' => $start,
            'ends_at' => $end,
            'status' => 'confirmed',
        ]);

        if ($this->notifyCustomer && $customer->phone) {
            $tenant = TenantContext::current();
            $message = $tenant->renderAppointmentConfirmationMessage([
                'nome' => explode(' ', $customer->name)[0],
                'servico' => $service->name,
                'profissional' => $professional->name,
                'data' => $start->format('d/m'),
                'hora' => $start->format('H:i'),
            ]);

            SendWhatsAppMessage::dispatch($tenant, $customer->phone, $message);
        }

        $this->redirectRoute('admin.appointments.index', navigate: true);
    }

    public function render(AppointmentSlotFinder $slotFinder)
    {
        $slotsByDate = [];
        $periodsForSelectedDate = [];

        if ($this->selectedServiceId && $this->selectedProfessionalId) {
            $service = Service::query()->find($this->selectedServiceId);
            $professional = Professional::query()->find($this->selectedProfessionalId);

            if ($service && $professional) {
                $slotsByDate = $slotFinder->availableSlots($professional, $service);

                if ($this->selectedDate === null || ! isset($slotsByDate[$this->selectedDate])) {
                    $this->selectedDate = array_key_first($slotsByDate);
                }

                if ($this->selectedDate) {
                    $periodsForSelectedDate = $slotFinder->groupByPeriod($slotsByDate[$this->selectedDate]);
                }
            }
        }

        return view('livewire.admin.appointments.create', [
            'services' => Service::query()->where('active', true)->orderBy('position')->get(),
            'professionals' => Professional::query()->where('active', true)->orderBy('position')->get(),
            'slotsByDate' => $slotsByDate,
            'periodsForSelectedDate' => $periodsForSelectedDate,
        ]);
    }
}
