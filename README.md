# LSHubs

SaaS multi-tenant da LewSoft pra negócios de serviço brasileiros (salões, oficinas, clínicas, lojas). Cada tenant tem seu próprio subdomínio (ou domínio próprio), painel administrativo e um Hub Digital público pros clientes finais.

## Stack

- Laravel 13 (PHP 8.3) + Livewire 4 (Alpine.js embutido) + Tailwind CSS v4
- SQLite (WAL mode) como banco
- Evolution API (WhatsApp self-hosted) pra notificações
- Asaas pra cobrança — tanto de cada tenant pros seus próprios clientes quanto da LewSoft pros tenants (assinatura do LSHubs)

## Módulos

- **Agendamento** — profissionais, serviços, horários e reagendamento
- **Catálogo** — produtos, carrinho, retirada/entrega com agendamento de horário
- **Ordens de Serviço / Orçamentos** — abertura de OS, orçamentos em PDF
- **Faturamento** — cobranças recorrentes com lembrete automático e juros/multa por atraso
- **Hub Digital** — página pública do tenant, link único pro WhatsApp, catálogo, agendamento etc.

Cada tenant ativa só os módulos que usa (`config/modules.php`), e isso define o preço mensal da assinatura.

## Multi-tenancy

Isolamento por `tenant_id` via `App\Scopes\TenantScope`, que é **fail-closed**: sem um tenant vinculado ao contexto atual (`App\Support\TenantContext`), a query não retorna nada — nunca "todas as linhas". Consultas administrativas legítimas que precisam atravessar tenants usam `TenantContext::runWithoutTenant()`.

## Três painéis (guards separados)

- `admin` — o lojista, área de gestão do próprio negócio (`/admin`)
- `portal` — o cliente final, login por CPF (área do tenant)
- `dev` — LewSoft, gestão de todos os tenants (subdomínio `painel`)

## Rodando localmente

```bash
composer install
npm install
cp .env.example .env   # preencher as chaves necessárias
php artisan key:generate
php artisan migrate --seed
npm run build
```

## Testes

```bash
php artisan config:clear && php artisan test
```

O `phpunit.xml` já aponta pra um banco `:memory:` — sempre rodar `config:clear` antes, senão um `config:cache` anterior pode fazer os testes lerem a config de produção por engano.
