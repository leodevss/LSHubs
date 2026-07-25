<?php

// Single source of truth for LSHubs subscription pricing. Changing a price
// here is the only place that needs to change -- Public\Signup and
// Admin\Billing\Show both read from this file rather than hardcoding values.
return [

    'base_price' => 59.90,

    // Every screen the client (Nivel 3) can see is opt-in, chosen at signup
    // (Public\Signup) and editable later (Admin\Modules\Edit) -- price 0
    // just means "included in the base plan", not "hidden by default": each
    // one still needs to be actively toggled on, since not every business
    // (a barbearia vs. a clínica with recurring contracts) wants the same
    // set of client-facing screens.
    'catalog' => [
        'invoicing' => [
            'label' => 'Cobranças',
            'description' => 'Cliente vê e paga as cobranças em aberto direto pela área dele.',
            'price' => 0,
        ],
        'service_orders' => [
            'label' => 'Ordens de Serviço',
            'description' => 'Cliente vê o histórico dos serviços realizados.',
            'price' => 0,
        ],
        'contract' => [
            'label' => 'Contrato',
            'description' => 'Cliente vê os detalhes do contrato/assinatura com você.',
            'price' => 0,
        ],
        'scheduling' => [
            'label' => 'Agendamento',
            'description' => 'Cliente vê horários livres e marca sozinho, direto pelo Hub.',
            'price' => 30.00,
        ],
        'catalog' => [
            'label' => 'Catálogo',
            'description' => 'Cliente vê seus produtos, monta um carrinho e finaliza o pedido com pagamento pelo Asaas.',
            'price' => 40.00,
        ],
    ],

];
