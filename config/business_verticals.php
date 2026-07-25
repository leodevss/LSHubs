<?php

// Presets shown in Public\Signup step 2 -- picking one just pre-checks the
// matching modules (config/modules.php) on step 3; the lojista can still
// change anything before creating the account.
return [
    'salao_beleza' => [
        'label' => 'Salão de beleza / Barbearia',
        'icon' => 'scissors',
        // Só Agendamento -- nem cobrança (paga na hora, na loja) nem Ordens
        // de Serviço (isso é mais coisa de oficina/reparo). Com só esse
        // módulo, Área do Cliente nem aparece no Hub -- o botão de
        // Agendamento já cobre marcar e ver os agendamentos.
        'modules' => ['scheduling'],
    ],
    'clinica' => [
        'label' => 'Clínica / Consultório',
        'icon' => 'heart',
        'modules' => ['scheduling', 'service_orders', 'contract'],
    ],
    'oficina' => [
        'label' => 'Oficina mecânica',
        'icon' => 'wrench',
        'modules' => ['invoicing', 'service_orders'],
    ],
    'cobranca_recorrente' => [
        'label' => 'Cobrança recorrente de clientes',
        'icon' => 'coin',
        'modules' => ['invoicing', 'contract'],
    ],
    'venda_produtos' => [
        'label' => 'Venda de produtos',
        'icon' => 'shop',
        'modules' => ['invoicing', 'catalog'],
    ],
    'outro' => [
        'label' => 'Outro / ainda não sei',
        'icon' => 'dots',
        'modules' => ['invoicing', 'service_orders', 'contract'],
    ],
];
