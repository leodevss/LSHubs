<?php

// Módulo Assistente (IA) -- Google Gemini via Google AI Studio.
//
// ATENÇÃO (LGPD): no free tier o Google pode usar prompts/respostas pra
// melhorar os produtos dele (e revisores humanos podem ler). Por isso NADA
// de dado pessoal de cliente vai pro modelo -- no chat da landing não há
// dado pessoal nenhum; no Hub e no Léo o modelo só escolhe a função e o
// Laravel mostra o resultado direto na tela.

return [

    'gemini' => [
        'key' => env('GEMINI_API_KEY'),
        // Alias "latest" do Google: acompanha a versão Flash-Lite atual sem
        // precisar trocar o nome do modelo quando a anterior é aposentada.
        // Flash-Lite é o que tem a maior cota no free tier.
        'model' => env('GEMINI_MODEL', 'gemini-flash-lite-latest'),
        'timeout' => (int) env('GEMINI_TIMEOUT', 20),
        // Primeira tentativa desiste antes e tenta de novo (ver GeminiClient::post).
        'first_try_timeout' => (int) env('GEMINI_FIRST_TRY_TIMEOUT', 9),
        // Teto diário somando TODOS os chats (landing + todos os Hubs + Léo),
        // já que a chave -- e a cota grátis do Google -- é uma só.
        'global_daily_limit' => (int) env('ASSISTENTE_GLOBAL_DAILY_LIMIT', 900),
    ],

    'hub' => [
        // Por Hub (lojista), por dia -- um Hub muito acessado não pode
        // consumir sozinho a cota de todos os outros.
        'daily_limit_per_tenant' => (int) env('ASSISTENTE_HUB_DAILY_LIMIT', 150),
        'per_ip_hourly_limit' => 20,
        'max_turns' => 15,
        'max_input_chars' => 400,
    ],

    'leo' => [
        'daily_limit_per_tenant' => (int) env('ASSISTENTE_LEO_DAILY_LIMIT', 120),
        'per_ip_hourly_limit' => 60,
        'max_input_chars' => 500,
        // Dias de atraso mínimos pra oferecer negativação (mesmo padrão de
        // Invoice::isEligibleForDunning).
        'dunning_min_days' => 30,
    ],

    'landing' => [
        // Teto diário de respostas (todas as visitas somadas) -- fica abaixo
        // da cota grátis do Google; passou disso o chat manda pro WhatsApp
        // em vez de estourar a cota (erro 429) no meio de uma conversa.
        'daily_limit' => (int) env('ASSISTENTE_LANDING_DAILY_LIMIT', 200),

        // Por visitante (IP), por hora.
        'per_ip_hourly_limit' => (int) env('ASSISTENTE_LANDING_IP_HOURLY_LIMIT', 15),

        // Perguntas por conversa antes de sugerir o WhatsApp/cadastro.
        'max_turns' => 12,

        'max_input_chars' => 500,

        'whatsapp' => '5549991899876',

        // Telas que a IA pode mostrar dentro da conversa, via a marcação
        // [[tela:chave]] na resposta. O print só aparece se o arquivo existir
        // em public/ -- sem o arquivo, a conversa segue só com o texto (e o
        // botão "ver ao vivo", quando houver).
        'screens' => [
            'hub' => [
                'label' => 'Hub Digital (o link na bio)',
                'image' => 'img/demo/hub.webp',
                'about' => 'página inicial do link: logo, cores da marca e botões de agendar, catálogo, WhatsApp, endereço e área do cliente',
            ],
            'agendamento' => [
                'label' => 'Agendamento online',
                'image' => 'img/demo/agendamento.webp',
                'about' => 'cliente escolhe serviço, profissional e um horário livre e confirma sozinho',
            ],
            'catalogo' => [
                'label' => 'Catálogo com carrinho',
                'image' => 'img/demo/catalogo.webp',
                'about' => 'vitrine de produtos com fotos, carrinho e pagamento por PIX, boleto ou cartão',
            ],
            'cobranca' => [
                'label' => 'Cobrança pro cliente pagar',
                'image' => 'img/demo/cobranca.webp',
                'about' => 'cobrança aberta na área do cliente, com valor, vencimento, botão Pagar agora (PIX/cartão) e boleto em PDF',
            ],
            'lembrete' => [
                'label' => 'Aviso automático no WhatsApp',
                'image' => 'img/demo/whatsapp.webp',
                'about' => 'mensagem que o cliente recebe sozinha no WhatsApp quando sai uma cobrança, com valor, vencimento e o link pra pagar',
            ],
            'area_cliente' => [
                'label' => 'Área do cliente',
                'image' => 'img/demo/area-cliente.webp',
                'about' => 'área do cliente final depois do login por CPF: situação das cobranças, WhatsApp da loja e menu com cobranças, loja e conta',
            ],
            'painel' => [
                'label' => 'Painel do lojista',
                'image' => 'img/demo/painel.webp',
                'about' => 'painel administrativo onde o dono liga módulos e acompanha agendamentos, pedidos e cobranças',
            ],
        ],
    ],

];
