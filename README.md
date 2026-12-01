<p align="center">
  <img src="public/img/leo/avatar-leo.png" alt="Léo" width="120">
</p>

<h1 align="center">LSHubs</h1>

<p align="center">
  SaaS multi-tenant da <strong>LewSoft</strong> para negócios de serviço brasileiros —
  salões, oficinas, clínicas e lojas — com o <strong>Léo</strong>, um assistente de IA
  que opera o sistema por conversa.
</p>

<p align="center">
  <img alt="PHP" src="https://img.shields.io/badge/PHP-8.3-777BB4?logo=php&logoColor=white">
  <img alt="Laravel" src="https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white">
  <img alt="Livewire" src="https://img.shields.io/badge/Livewire-4-4E56A6?logo=livewire&logoColor=white">
  <img alt="Tailwind" src="https://img.shields.io/badge/Tailwind-4-06B6D4?logo=tailwindcss&logoColor=white">
  <img alt="Gemini" src="https://img.shields.io/badge/IA-Google%20Gemini-8E75B2?logo=googlegemini&logoColor=white">
</p>

---

Cada negócio (tenant) ganha seu próprio subdomínio ou domínio próprio, um painel de gestão e um **Hub Digital** público — o "link na bio" por onde os clientes agendam, compram, pagam e falam com a loja.

## Sumário

- [O Léo, assistente de IA](#o-léo-assistente-de-ia)
- [Módulos](#módulos)
- [Painéis](#painéis)
- [Arquitetura](#arquitetura)
- [Rodando localmente](#rodando-localmente)
- [Testes](#testes)

---

## O Léo, assistente de IA

O Léo é o assistente do LSHubs. Em vez de navegar por menus, o lojista **pede por mensagem** e o Léo resolve: *"quem está me devendo?"*, *"marca um corte pra Ana amanhã às 15h"*, *"manda a 2ª via do boleto pro João"*, *"muda a cor do meu Hub pra verde"*.

Ele aparece em quatro lugares, cada um com seu escopo e sua cota:

| Onde | Quem usa | O que faz | Código |
|---|---|---|---|
| **Painel do lojista** (`/admin/leo`) | Dono do negócio | Opera o sistema inteiro por conversa (ver lista abaixo). Também instalável como app (PWA). | [`Admin/Leo.php`](app/Livewire/Admin/Leo.php) |
| **Hub Digital** | Cliente final | Tira dúvidas sobre serviços e produtos, **agenda horário pelo chat** e, depois de confirmar a identidade, consulta as próprias cobranças, pedidos e agendamentos. | [`Portal/HubChat.php`](app/Livewire/Portal/HubChat.php) |
| **Landing do LSHubs** | Visitante | Apresenta o produto e mostra prints das telas do sistema dentro da conversa. | [`Public/LandingChat.php`](app/Livewire/Public/LandingChat.php) |
| **Portfólio pessoal** | Visitante do portfólio | Endpoint `POST /api/portfolio-chat` com CORS restrito, usado pelo site estático. | [`PortfolioChatController.php`](app/Http/Controllers/PortfolioChatController.php) |

### O que o Léo faz no painel do lojista

As funções oferecidas à IA dependem dos módulos que o tenant tem ligados.

- **Financeiro:** inadimplentes, resumo financeiro, vencimentos próximos, gerar cobrança (PIX/boleto), reenviar 2ª via, lembrete em massa no WhatsApp e negativação no Serasa via Asaas.
- **Agenda:** ver a agenda de um dia ou período, marcar horário (conferindo se está livre), cancelar e cadastrar serviços.
- **Clientes:** ficha completa de um cliente (pendências, contrato, histórico, próximos horários), cadastro, atualização e envio de mensagem no WhatsApp.
- **Catálogo e operação:** cadastrar ou atualizar produtos, mudar status de pedidos, abrir e atualizar ordens de serviço e criar orçamentos em PDF.
- **Configuração guiada:** mostra o que falta configurar, conecta o WhatsApp pelo QR code ali mesmo e conecta a conta do Asaas.
- **Hub Digital:** altera cores, frase de boas-vindas, especialidades e história da página pública, com prévia antes de aplicar.
- **Panorama:** resumo geral do negócio e atalhos para qualquer tela do painel.

Ele entende continuações como *"e ele?"* ou *"manda pra ele"*, mantendo o cliente da conversa em foco.

### Como funciona

```
Lojista ──► Léo (Livewire) ──► Gemini escolhe a função + argumentos
                                      │
                         (período, dia, cor, tela… nunca dado de cliente)
                                      ▼
                     Laravel executa a consulta/ação no banco do tenant
                                      ▼
                   Resultado vira um cartão na tela ──► [Confirmar] se muda dado
```

- **Function calling:** o Gemini só *interpreta* o pedido e escolhe qual função chamar. Quem executa é o Laravel, e a resposta (com contagens e totais) é montada no servidor. É uma chamada ao Google por mensagem.
- **Nada muda sem confirmação:** negativar, mandar lembrete, cobrar, cadastrar ou mudar o visual do Hub sempre passam por um botão de confirmação do lojista. A IA nunca altera dados sozinha.
- **Integrações reais:** as ações usam o Asaas (cobranças e negativação) e a Evolution API (WhatsApp) já configurados no tenant.

### Privacidade (LGPD)

O Léo foi desenhado para rodar no free tier do Gemini, em que o Google pode usar o conteúdo enviado. Por isso **nenhum dado pessoal de cliente vai para o modelo**:

- No painel e no Hub, a IA recebe só a intenção e argumentos neutros. Nomes, valores e datas são buscados e exibidos pelo Laravel, e a IA recebe de volta apenas um resumo sem dados (*"mostrei o último pagamento"*).
- Todo texto digitado passa pelo [`PiiRedactor`](app/Support/PiiRedactor.php), que remove CPF, CNPJ, e-mail, telefone e cartão antes da chamada.
- No Hub, o cliente só vê os próprios dados depois de confirmar CPF + 4 últimos dígitos do telefone, com bloqueio após tentativas erradas.
- O histórico do chat do Hub é apagado automaticamente após 90 dias (`model:prune` agendado).

### Cotas

Uma única chave do Gemini atende todos os tenants, então o [`AssistantQuota`](app/Support/AssistantQuota.php) controla o uso em camadas: teto global diário, teto por Hub, teto por IP por hora e limite de turnos por conversa. Ao estourar, o chat oferece o WhatsApp em vez de falhar no meio da conversa. Os limites ficam em [`config/assistente.php`](config/assistente.php).

---

## Módulos

Cada tenant ativa só o que usa ([`config/modules.php`](config/modules.php)), e isso define o preço mensal da assinatura.

- **Agendamento:** profissionais, serviços, horários, reagendamento e lembretes automáticos no WhatsApp.
- **Catálogo:** produtos, carrinho, retirada ou entrega com agendamento de horário.
- **Ordens de Serviço e Orçamentos:** abertura de OS e orçamentos em PDF.
- **Faturamento:** cobranças recorrentes com lembrete automático e juros/multa por atraso.
- **Contratos:** mensalidade, início e fim por cliente.
- **Hub Digital:** página pública do tenant com link único para WhatsApp, catálogo, agendamento, portfólio e avaliações.

Também há indicações, avaliações, portfólio, notificações no painel, resumo diário e domínio próprio por tenant.

## Painéis

| Área | Para quem | Rotas |
|---|---|---|
| Admin | O lojista, gestão do próprio negócio (`/admin`) | [`routes/admin.php`](routes/admin.php) |
| Portal | O cliente final, com login por CPF | [`routes/portal.php`](routes/portal.php) |
| Profissional | Funcionários vendo a própria agenda | [`routes/professional.php`](routes/professional.php) |
| Dev | A LewSoft: tenants, prospecção comercial e problemas reportados (subdomínio `painel`) | [`routes/dev.php`](routes/dev.php) |

## Arquitetura

- **Stack:** Laravel 13 (PHP 8.3), Livewire 4 com Alpine.js e Tailwind CSS 4.
- **Banco:** SQLite em modo WAL.
- **WhatsApp:** Evolution API (self-hosted), com envio em fila.
- **Pagamentos:** Asaas, usado tanto pela cobrança de cada tenant aos seus clientes quanto pela assinatura do LSHubs cobrada pela LewSoft.
- **IA:** Google Gemini (Flash-Lite) via [`GeminiClient`](app/Support/GeminiClient.php), com retry e timeout curto na primeira tentativa.

### Multi-tenancy

O isolamento é por `tenant_id` via `App\Scopes\TenantScope`, que é **fail-closed**: sem um tenant vinculado ao contexto atual (`App\Support\TenantContext`), a query não retorna nada, nunca "todas as linhas". Consultas administrativas legítimas que atravessam tenants usam `TenantContext::runWithoutTenant()`.

## Rodando localmente

```bash
composer install
npm install
cp .env.example .env   # preencher as chaves necessárias
php artisan key:generate
php artisan migrate --seed
npm run build
```

Para ligar o Léo, gere uma chave gratuita no [Google AI Studio](https://aistudio.google.com) e preencha no `.env`:

```env
GEMINI_API_KEY=sua-chave
GEMINI_MODEL=gemini-flash-lite-latest
```

Sem a chave, o resto do sistema funciona normalmente. Os chats respondem com uma mensagem padrão e, no painel, os atalhos do Léo continuam funcionando.

## Testes

```bash
php artisan config:clear && php artisan test
```

O `phpunit.xml` aponta para um banco `:memory:`. Rode sempre `config:clear` antes: senão um `config:cache` anterior pode fazer os testes lerem a config de produção. O Léo tem cobertura própria em `tests/Feature/LeoAssistantTest.php`, `HubChatTest.php`, `LandingChatTest.php` e `PortfolioChatTest.php`, com o Gemini simulado.
