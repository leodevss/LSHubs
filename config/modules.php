<?php

// Single source of truth for LSHubs subscription pricing. Changing a price
// here is the only place that needs to change -- Public\Signup and
// Admin\Billing\Show both read from this file rather than hardcoding values.
return [

    // Faixa "Hub Completo": 2 ou mais módulos reais ligados (agendamento,
    // catálogo, ordens de serviço, cobrança...) -- faixa fixa, sem soma por
    // módulo, ver Tenant::priceFor().
    'base_price' => 129.90,

    // Faixa "Hub Simples": tenant sem nenhum módulo real, só os botões de
    // link do Hub Digital (WhatsApp, Instagram, site, endereço).
    'hub_simple_price' => 9.99,

    // Faixa "Hub Essencial": exatamente 1 módulo ligado (só agenda, só
    // catálogo...). Fica entre o Simples e o Completo.
    'hub_essential_price' => 49.90,

    // Plano anual: paga esses meses e leva 12 (10 = 2 meses grátis).
    'yearly_months_charged' => 10,

    // Every screen the client (Nivel 3) can see is opt-in, chosen at signup
    // (Public\Signup) and editable later (Admin\Modules\Edit). Todos os
    // módulos aqui são "incluídos" na faixa Hub Completo (ver base_price
    // acima) -- cada um ainda precisa ser ligado manualmente, já que nem
    // todo negócio (uma barbearia vs. uma clínica com contrato recorrente)
    // quer o mesmo conjunto de telas pro cliente.
    'catalog' => [
        'invoicing' => [
            'label' => 'Cobranças',
            'description' => 'Cliente vê e paga as cobranças em aberto direto pela área dele.',
        ],
        'service_orders' => [
            'label' => 'Ordens de Serviço',
            'description' => 'Cliente vê o histórico dos serviços realizados.',
        ],
        'contract' => [
            'label' => 'Contrato',
            'description' => 'Cliente vê os detalhes do contrato/assinatura com você.',
        ],
        'scheduling' => [
            'label' => 'Agendamento',
            'description' => 'Cliente vê horários livres e marca sozinho, direto pelo Hub.',
        ],
        'catalog' => [
            'label' => 'Catálogo',
            'description' => 'Cliente vê seus produtos -- com carrinho e pagamento, ou só como vitrine. Você escolhe o modo abaixo.',
        ],
    ],

];
