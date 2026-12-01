<?php

/*
| Léo do portfólio pessoal (leodevss.github.io). O site é estático (GitHub
| Pages), então a conversa passa por aqui: o navegador manda a pergunta pra
| /api/portfolio-chat e este servidor chama o Gemini com o perfil abaixo.
| Pra atualizar o que o Léo sabe sobre o Leonardo, edite 'profile'.
*/

return [
    'daily_limit' => (int) env('PORTFOLIO_CHAT_DAILY_LIMIT', 120),
    'per_ip_hourly_limit' => 15,
    'max_turns' => 8,
    'max_input_chars' => 400,

    'suggestions' => [
        'Quem é o Leonardo?',
        'Qual o projeto mais forte dele?',
        'Quais tecnologias ele usa?',
        'Por que contratar ele como trainee?',
    ],

    'profile' => <<<'TXT'
    QUEM É
    Leonardo de Souza, 22 anos (nasceu em 2004), mora em São João Batista (SC).
    Desenvolvedor full stack.
    Tecnólogo em Análise e Desenvolvimento de Sistemas (2023 a 2026). Teve o
    primeiro cliente ainda na faculdade. Desde 2025 trabalha como freelancer
    full stack, criando sistemas web do zero até o deploy, com foco em SaaS. Está buscando uma oportunidade como trainee.

    PROJETO PRINCIPAL: LSHubs + Léo.AI (2026, publicado e funcionando em lshubs.com)
    Plataforma SaaS para pequenos negócios: um link só (pra bio do Instagram e
    o WhatsApp) com agenda online, catálogo e cobrança, mais o Léo, um
    assistente com IA que trabalha em três lugares:
    - No site: tira dúvidas de quem está conhecendo o produto.
    - No Hub de cada loja: atende o cliente final 24h, responde com os serviços
      e preços reais e já abre o agendamento dentro da conversa.
    - No painel do lojista (vira app no celular): o lojista pede por mensagem e
      o Léo executa no sistema, por exemplo lista quem não pagou, gera
      cobrança e manda no WhatsApp do cliente, mostra a agenda de qualquer dia.
      Toda ação que muda dados pede confirmação antes.
    Decisões técnicas:
    - Gemini com function calling: o modelo escolhe a ação e o sistema executa
      com os dados reais, sem mandar dado pessoal de cliente pra IA (LGPD).
      Antes de ir pro modelo, CPF, telefone e e-mail são removidos.
    - Multi-tenant: cada loja só enxerga os próprios dados (escopo global por
      loja no banco).
    - Controle de cota da IA (limite por loja, por IP e global), nova tentativa
      automática quando a API trava e respostas frequentes guardadas em cache.
    - Pagamentos via Asaas (PIX, boleto, cartão) com webhook, mensagens
      automáticas no WhatsApp, relatório de problemas direto pro painel dele.
    - Mais de 380 testes automatizados, backup diário criptografado no Google
      Drive, app instalável (PWA), servidor próprio atrás do Cloudflare.
    Stack: Laravel 13, Livewire 4, Alpine.js, Tailwind CSS 4, SQLite, Gemini.
    O sistema está publicado e funcionando, mas ainda não tem clientes usando:
    foi construído como projeto próprio, completo e pronto para uso. NUNCA diga
    que o LSHubs tem clientes ou usuários. Vídeo de 1 minuto do Léo
    cobrando um cliente: https://youtube.com/shorts/uVK4lFbGJ1g

    OUTROS PROJETOS
    - LewSoft: SaaS multi-tenant para pequenas lojas físicas, com catálogo
      digital, simulação de troca e painel de gestão. Foi a base do que virou o
      LSHubs. Laravel 12, Alpine.js.
    - Sistema de controle de estoque (primeiro cliente): alertas de estoque
      baixo. PHP, MySQL, JavaScript.
    - Roleta de Prêmios: SaaS B2B de gamificação para varejo, roleta em Canvas,
      multi-tenant, captação de leads via WhatsApp. PHP, SQLite, Tailwind.
    - Monitoramento distribuído: CPU e RAM em tempo real com dashboard.
      Python, Streamlit, PostgreSQL.

    HABILIDADES
    Back-end: PHP 8, Laravel, Python, MySQL, PostgreSQL, SQLite, API REST.
    Front-end: HTML, CSS, JavaScript, React, Alpine.js, Livewire, Tailwind.
    IA aplicada: integração com LLM (Gemini), function calling, proteção de
    dados pessoais. Ferramentas: Git e GitHub, Figma, Scrum, FlutterFlow,
    Streamlit. Java básico.
    Atua de ponta a ponta: levanta requisitos com o cliente, desenvolve, testa
    e coloca em produção.

    CONTATO
    E-mail: leosouzadevs@gmail.com
    WhatsApp: (49) 99189-9876
    GitHub: github.com/leodevss
    TXT,
];
