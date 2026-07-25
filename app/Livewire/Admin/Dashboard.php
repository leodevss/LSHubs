<?php

namespace App\Livewire\Admin;

use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Professional;
use App\Models\Service;
use App\Models\ServiceOrder;
use App\Support\EvolutionApiClient;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Dashboard extends Component
{
    public function hideChecklist(): void
    {
        session(['onboarding_checklist_hidden' => true]);
    }

    /**
     * @return array<int, array{key: string, label: string, description: string, done: bool, route: string}>
     */
    private function checklist(EvolutionApiClient $whatsapp): array
    {
        $tenant = TenantContext::current();
        $customersCount = Customer::query()->count();

        $steps = [
            [
                'key' => 'hub',
                'label' => 'Personalize seu Hub Digital',
                'description' => 'Logo, cores e o link que você vai compartilhar com os clientes.',
                'done' => filled($tenant->logo_path) || filled($tenant->whatsapp_sender_number),
                'route' => 'admin.hub-settings.edit',
            ],
            [
                'key' => 'modules',
                'label' => 'Escolha o que aparece pro cliente',
                'description' => 'Cobranças, serviços, contrato, agendamento -- ative só o que faz sentido pro seu negócio.',
                'done' => $tenant->modules->isNotEmpty(),
                'route' => 'admin.modules.edit',
            ],
            [
                'key' => 'whatsapp',
                'label' => 'Conecte seu WhatsApp',
                'description' => 'Pra mandar lembretes de cobrança e (se ativado) de agendamento.',
                'done' => ($whatsapp->status($tenant)['state'] ?? null) === 'open',
                'route' => 'admin.whatsapp.edit',
            ],
        ];

        if ($tenant->hasModule('invoicing')) {
            $steps[] = [
                'key' => 'asaas',
                'label' => 'Configure o Asaas',
                'description' => 'Pra gerar cobranças automáticas e receber pagamentos dos seus clientes.',
                'done' => $tenant->hasAsaasConfigured(),
                'route' => 'admin.asaas.edit',
            ];
        }

        if ($tenant->hasModule('scheduling')) {
            $steps[] = [
                'key' => 'services',
                'label' => 'Cadastre seus serviços',
                'description' => 'O que o cliente escolhe antes de marcar um horário (ex: corte, coloração).',
                'done' => Service::query()->exists(),
                'route' => 'admin.services.index',
            ];
            $steps[] = [
                'key' => 'professionals',
                'label' => 'Cadastre seus profissionais e horários',
                'description' => 'Cada um com sua própria agenda de atendimento.',
                'done' => Professional::query()->exists(),
                'route' => 'admin.professionals.index',
            ];
        }

        $steps[] = [
            'key' => 'customer',
            'label' => 'Cadastre seu primeiro cliente',
            'description' => 'Sem isso, ninguém consegue entrar na área do cliente ainda.',
            'done' => $customersCount > 0,
            'route' => 'admin.customers.create',
        ];

        return $steps;
    }

    public function render(EvolutionApiClient $whatsapp)
    {
        $tenant = TenantContext::current();
        $checklist = $this->checklist($whatsapp);
        $checklistDone = collect($checklist)->every(fn (array $step) => $step['done']);

        return view('livewire.admin.dashboard', [
            'customersCount' => Customer::query()->count(),
            'openServiceOrders' => $tenant->hasModule('service_orders')
                ? ServiceOrder::query()->whereIn('status', ['aberta', 'em_andamento'])->count()
                : null,
            'overdueInvoices' => $tenant->hasModule('invoicing')
                ? Invoice::query()->where('status', 'atrasado')->count()
                : null,
            'appointmentsToday' => $tenant->hasModule('scheduling')
                ? Appointment::query()->where('status', 'confirmed')->whereDate('starts_at', today())->count()
                : null,
            'checklist' => $checklist,
            'showChecklist' => ! $checklistDone && ! session('onboarding_checklist_hidden'),
        ]);
    }
}
