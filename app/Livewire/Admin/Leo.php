<?php

namespace App\Livewire\Admin;

use App\Jobs\SendWhatsAppMessage;
use App\Livewire\Admin\Orders\Show;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\HubModuleSetting;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Product;
use App\Models\Professional;
use App\Models\Quote;
use App\Models\QuoteItem;
use App\Models\Service;
use App\Models\ServiceOrder;
use App\Support\AppointmentSlotFinder;
use App\Support\AsaasClient;
use App\Support\AssistantQuota;
use App\Support\EvolutionApiClient;
use App\Support\GeminiClient;
use App\Support\GeminiQuotaException;
use App\Support\PiiRedactor;
use App\Support\SetupProgress;
use App\Support\TenantContext;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Throwable;

/**
 * Léo -- assistente do lojista (Ponto de Contato 3 do Módulo Assistente).
 *
 * Function calling: o Gemini só INTERPRETA o pedido e escolhe a função (com
 * argumentos que nunca são dado de cliente: período, dia, cor, tela). Quem
 * executa é o Laravel, aqui, e o resultado é desenhado direto na tela -- o
 * texto da resposta também é montado aqui, com contagens e totais, nunca
 * nomes. Uma chamada ao Google por mensagem.
 *
 * Nada que muda dado acontece só porque a IA pediu: negativar, mandar
 * lembrete, cadastrar e mudar o visual do Hub sempre passam por um botão de
 * confirmação do lojista.
 */
#[Layout('layouts.admin')]
#[Title('Léo')]
class Leo extends Component
{
    /** @var array<int, array{role: 'user'|'model', text: string, card?: array}> */
    public array $messages = [];

    public string $input = '';

    public bool $waiting = false;

    /** Conexão do WhatsApp pelo Léo: estado e QR atual (atualizados por poll). */
    public ?string $whatsappState = null;

    public ?string $whatsappQr = null;

    /** Chave do Asaas digitada no cartão (nunca vai pra IA nem pras mensagens). */
    public string $asaasKey = '';

    public string $asaasEnvironment = 'production';

    /** Cliente da conversa: "e ele?", "manda pra ele" usam esse. */
    public ?int $focusCustomerId = null;

    /** @var array{name: string, cpf: string, phone: string, email: string} */
    public array $newCustomer = ['name' => '', 'cpf' => '', 'phone' => '', 'email' => ''];

    /** Pergunta vinda do dashboard ("/admin/leo?q=...") já sai enviada. */
    public function mount(): void
    {
        if (request()->boolean('setup')) {
            $this->messages[] = ['role' => 'user', 'text' => 'O que falta configurar?'];
            $this->messages[] = $this->run('progresso_configuracao', []);

            return;
        }

        // Botão "Perguntar ao Léo" da ficha do cliente: resposta direta, sem IA.
        if ($customerId = (int) request()->query('cliente')) {
            if ($customer = Customer::query()->find($customerId)) {
                $this->messages[] = ['role' => 'user', 'text' => 'O que tem pendente com '.$customer->name.'?', 'summary' => 'O que tem pendente com esse cliente?'];
                $this->messages[] = $this->profileReply($customer, 'tudo');

                return;
            }
        }

        $q = trim(mb_substr((string) request()->query('q', ''), 0, config('assistente.leo.max_input_chars')));

        if ($q !== '') {
            $this->messages[] = ['role' => 'user', 'text' => $q];
            $this->waiting = true; // a view chama reply() assim que carrega
        }
    }

    public function send(): void
    {
        $text = trim(mb_substr($this->input, 0, config('assistente.leo.max_input_chars')));

        if ($text === '' || $this->waiting) {
            return;
        }

        $this->messages[] = ['role' => 'user', 'text' => $text];
        $this->input = '';
        $this->waiting = true;
        $this->js('$wire.reply()');
    }

    public function ask(string $question): void
    {
        $this->input = $question;
        $this->send();
    }

    /**
     * "Relatar problema": manda o que deu errado (e a conversa, se o lojista
     * deixar) pra equipe do LSHubs -- aparece no painel.lshubs.com e chega
     * por e-mail. $flagIndex = a resposta do Léo que ele marcou como errada.
     */
    public function reportProblem(string $description = '', ?int $flagIndex = null, bool $includeChat = true): void
    {
        $tenant = TenantContext::current();
        $result = \App\Support\SupportReporter::report('leo', $description, $this->messages, $flagIndex, $includeChat, 'tenant:'.$tenant->id, 5, [
            'tenant_id' => $tenant->id,
            'user_id' => auth('admin')->id(),
        ]);

        if (is_string($result)) {
            $this->addError('report', $result);

            return;
        }

        $this->resetErrorBag('report');
        $this->dispatch('report-sent');
        $this->messages[] = ['role' => 'model', 'text' => 'Pronto, avisei a equipe do LSHubs (protocolo **#'.$result->id.'**). Obrigado por avisar, é assim que eu melhoro!'];
    }

    public function clear(): void
    {
        $this->reset('messages', 'input', 'waiting', 'newCustomer', 'focusCustomerId');
    }

    public function reply(): void
    {
        if (! $this->waiting || (end($this->messages)['role'] ?? null) !== 'user') {
            $this->waiting = false;

            return;
        }

        $this->messages[] = $this->think();
        $this->waiting = false;
    }

    /** @return array{role: 'model', text: string, card?: array} */
    private function think(): array
    {
        $tenant = TenantContext::current();
        $fallback = ['role' => 'model', 'text' => 'Não consegui pensar agora Tenta de novo em instantes, ou usa os atalhos aqui embaixo.'];

        if (! GeminiClient::isConfigured()) {
            return $fallback;
        }

        if (! AssistantQuota::attempt('leo-'.$tenant->id, config('assistente.leo.daily_limit_per_tenant'), config('assistente.leo.per_ip_hourly_limit'))) {
            return ['role' => 'model', 'text' => 'Bati o limite de mensagens de hoje. Amanhã eu volto 100% — enquanto isso, os atalhos aqui embaixo continuam funcionando.'];
        }

        try {
            // Resposta com dado de cliente (nome, valores, telefone) vai pra IA só
            // como um resumo sem esses dados -- o suficiente pra entender "e ele?".
            $history = collect($this->messages)->take(-10)->map(fn (array $m) => [
                'role' => $m['role'],
                'text' => isset($m['summary']) ? $m['summary']
                    : ($m['role'] === 'user' ? PiiRedactor::redact($m['text']) : $m['text']),
            ])->filter(fn ($m) => trim($m['text']) !== '')->values()->all();

            $result = GeminiClient::generateWithTools($this->systemPrompt(), $history, $this->functions());
        } catch (GeminiQuotaException) {
            AssistantQuota::exhaustForToday();

            return $fallback;
        } catch (Throwable $e) {
            Log::warning("Leo ({$tenant->subdomain}): ".$e->getMessage());

            return $fallback;
        }

        if ($result['call']) {
            return $this->run($result['call']['name'], $result['call']['args']);
        }

        $text = trim((string) $result['text']);

        return ['role' => 'model', 'text' => $text !== '' ? $text : 'Não peguei bem o que você quer. Pode me dizer de outro jeito? Ex.: "o que o João está devendo?", "agenda de amanhã", "quanto entrou esse mês?".'];
    }

    /** Atalhos (botões) chamam as funções direto, sem gastar cota da IA. */
    public function shortcut(string $function, array $args = []): void
    {
        if ($this->waiting || ! array_key_exists($function, $this->availableFunctionNames())) {
            return;
        }

        $this->messages[] = ['role' => 'user', 'text' => $this->availableFunctionNames()[$function]];
        $this->messages[] = $this->run($function, $args);
    }

    /** @return array<string, string> nome => texto do atalho */
    private function availableFunctionNames(): array
    {
        $tenant = TenantContext::current();

        $setupPending = collect(SetupProgress::steps($tenant))->contains('done', false);

        return array_filter([
            'progresso_configuracao' => $setupPending ? 'O que falta configurar?' : null,
            'listar_inadimplentes' => $tenant->hasModule('invoicing') ? 'Quem está devendo?' : null,
            'resumo_financeiro' => $tenant->hasModule('invoicing') ? 'Como estão as finanças do mês?' : null,
            'agenda' => $tenant->hasModule('scheduling') ? 'Agenda de hoje' : null,
            'pedidos_pendentes' => $tenant->hasModule('catalog') ? 'Pedidos pendentes' : null,
            'resumo_geral' => 'Resumo do negócio',
            'cadastrar_cliente' => 'Cadastrar cliente',
        ]);
    }

    /** @return array<int, array> declarações pro function calling do Gemini */
    private function functions(): array
    {
        $tenant = TenantContext::current();
        $periodo = ['type' => 'string', 'enum' => ['mes_atual', 'mes_passado', 'todos'], 'description' => 'Período. Padrão: mes_atual.'];

        $functions = [];

        if ($tenant->hasModule('invoicing')) {
            $functions[] = ['name' => 'listar_inadimplentes', 'description' => 'Lista os clientes com cobranças vencidas e não pagas (quem não pagou / devedores / atrasados).', 'parameters' => ['type' => 'object', 'properties' => ['periodo' => [
                'type' => 'string', 'enum' => ['todos', 'mes_atual', 'mes_passado'],
                'description' => 'todos (padrão) = todo mundo que está devendo hoje, inclusive de meses anteriores. Use mes_atual só se o lojista pedir explicitamente as cobranças que VENCERAM este mês.',
            ]]]];
            $functions[] = ['name' => 'resumo_financeiro', 'description' => 'Resumo financeiro: quanto entrou, quanto está a receber e quanto está atrasado.', 'parameters' => ['type' => 'object', 'properties' => ['periodo' => $periodo]]];
            $functions[] = ['name' => 'negativar_atrasados', 'description' => 'Prepara o envio dos clientes atrasados há mais de 30 dias para negativação no Serasa (via Asaas). Mostra a lista e pede confirmação.'];
            $functions[] = ['name' => 'lembrar_atrasados', 'description' => 'Prepara o envio de lembrete de pagamento no WhatsApp para os clientes atrasados. Mostra a lista e pede confirmação.'];
        }

        if ($tenant->hasModule('invoicing')) {
            $functions[] = ['name' => 'vencimentos', 'description' => 'Lista as cobranças que VÃO VENCER (ainda não venceram e não foram pagas): quem paga hoje, nesta semana, neste mês ou no mês que vem, e quanto vai entrar.', 'parameters' => ['type' => 'object', 'properties' => [
                'periodo' => ['type' => 'string', 'enum' => ['hoje', 'semana', 'mes', 'proximo_mes'], 'description' => 'Padrão: semana.'],
            ]]];
        }

        if ($tenant->hasModule('scheduling')) {
            $functions[] = ['name' => 'agenda', 'description' => 'Mostra os agendamentos de um dia ou de um período (qualquer data, passada ou futura).', 'parameters' => ['type' => 'object', 'properties' => [
                'dia' => ['type' => 'string', 'description' => 'O dia: "hoje", "amanha", "ontem", "depois de amanha", um dia da semana ("quarta") ou a data em AAAA-MM-DD. Se o usuário disser "18/11", mande AAAA-11-18 com o ano atual (ou o próximo, se a data já passou há meses). Padrão: hoje.'],
                'periodo' => ['type' => 'string', 'enum' => ['dia', 'semana'], 'description' => 'dia (padrão) = só aquele dia; semana = 7 dias a partir do dia.'],
            ]]];
        }

        if ($tenant->hasModule('catalog')) {
            $functions[] = ['name' => 'pedidos_pendentes', 'description' => 'Lista os pedidos do catálogo que ainda não foram entregues.'];
        }

        $cliente = ['type' => 'string', 'description' => 'Nome (ou parte do nome) do cliente, como o lojista escreveu.'];

        if ($tenant->hasModule('invoicing')) {
            $functions[] = ['name' => 'criar_cobranca', 'description' => 'Gera uma cobrança/boleto/PIX pra um cliente. Mostra a prévia e pede confirmação.', 'parameters' => ['type' => 'object', 'properties' => [
                'cliente' => $cliente,
                'valor' => ['type' => 'number', 'description' => 'Valor em reais, ex: 150.5'],
                'vencimento' => ['type' => 'string', 'description' => 'Data de vencimento no formato AAAA-MM-DD. Se o lojista não disser, use daqui a 7 dias.'],
                'descricao' => ['type' => 'string', 'description' => 'Referente a quê (ex: Manutenção do ar)'],
                'forma' => ['type' => 'string', 'enum' => ['boleto', 'pix', 'qualquer'], 'description' => 'Padrão: qualquer (cliente escolhe)'],
            ], 'required' => ['cliente', 'valor']]];
            $functions[] = ['name' => 'reenviar_cobranca', 'description' => 'Reenvia pelo WhatsApp o link de pagamento das cobranças em aberto de um cliente (2ª via). Pede confirmação.', 'parameters' => ['type' => 'object', 'properties' => ['cliente' => $cliente], 'required' => ['cliente']]];
        }

        $functions[] = ['name' => 'ficha_cliente', 'description' => 'Responde QUALQUER pergunta sobre UM cliente específico: o que está pendente, quanto deve, cobranças em aberto/atrasadas, se pagou, último pagamento, próxima cobrança, contrato (início, fim, mensalidade), próximos horários, pedidos, ordens de serviço, telefone/e-mail/endereço. Use também pra "procura o cliente X" e pra perguntas de continuação sobre o cliente da conversa ("e ele?", "e o contrato dele?").', 'parameters' => ['type' => 'object', 'properties' => [
            'cliente' => ['type' => 'string', 'description' => 'Nome (ou parte), ou CPF, como o lojista escreveu. Deixe VAZIO se ele se referir ao cliente que já está na conversa (ele, ela, dele, esse cliente).'],
            'assunto' => ['type' => 'string', 'enum' => ['tudo', 'cobrancas', 'pagamentos', 'contrato', 'agenda', 'pedidos', 'servicos', 'contato'], 'description' => 'tudo (padrão) = visão geral com tudo que está pendente. Use um assunto específico quando a pergunta for só sobre aquilo.'],
        ]]];
        $functions[] = ['name' => 'enviar_whatsapp', 'description' => 'Manda uma mensagem de WhatsApp pra um cliente, em nome da loja. Mostra a prévia e pede confirmação.', 'parameters' => ['type' => 'object', 'properties' => [
            'cliente' => $cliente,
            'mensagem' => ['type' => 'string', 'description' => 'Texto da mensagem, já escrito de forma educada e pronta pra enviar.'],
        ], 'required' => ['cliente', 'mensagem']]];

        if ($tenant->hasModule('catalog')) {
            $functions[] = ['name' => 'cadastrar_produto', 'description' => 'Cadastra um produto novo no catálogo. Pede confirmação.', 'parameters' => ['type' => 'object', 'properties' => [
                'nome' => ['type' => 'string'], 'preco' => ['type' => 'number', 'description' => 'Preço em reais'], 'descricao' => ['type' => 'string'], 'estoque' => ['type' => 'integer'],
            ], 'required' => ['nome']]];
            $functions[] = ['name' => 'mudar_status_pedido', 'description' => 'Muda a situação de um pedido do catálogo (e avisa o cliente no WhatsApp). Pede confirmação.', 'parameters' => ['type' => 'object', 'properties' => [
                'numero' => ['type' => 'integer', 'description' => 'Número do pedido (#)'],
                'status' => ['type' => 'string', 'enum' => ['novo', 'preparando', 'pronto', 'entregue', 'cancelado']],
            ], 'required' => ['numero', 'status']]];
        }

        if ($tenant->hasModule('scheduling')) {
            $functions[] = ['name' => 'criar_agendamento', 'description' => 'Marca um horário pra um cliente. Confere se o horário está livre e mostra prévia pra confirmar.', 'parameters' => ['type' => 'object', 'properties' => [
                'cliente' => $cliente,
                'servico' => ['type' => 'string', 'description' => 'Nome do serviço, como o lojista escreveu'],
                'profissional' => ['type' => 'string', 'description' => 'Nome do profissional (opcional)'],
                'data' => ['type' => 'string', 'description' => 'AAAA-MM-DD'],
                'hora' => ['type' => 'string', 'description' => 'HH:MM (24h)'],
            ], 'required' => ['cliente', 'servico', 'data']]];
            $functions[] = ['name' => 'cancelar_agendamento', 'description' => 'Mostra os próximos horários de um cliente pra cancelar.', 'parameters' => ['type' => 'object', 'properties' => ['cliente' => $cliente], 'required' => ['cliente']]];
            $functions[] = ['name' => 'cadastrar_servico', 'description' => 'Cadastra um serviço novo pra agenda (ex: corte, limpeza). Pede confirmação.', 'parameters' => ['type' => 'object', 'properties' => [
                'nome' => ['type' => 'string'], 'preco' => ['type' => 'number'], 'duracao_minutos' => ['type' => 'integer', 'description' => 'Padrão 60'], 'descricao' => ['type' => 'string'],
            ], 'required' => ['nome']]];
        }

        $functions[] = ['name' => 'progresso_configuracao', 'description' => 'Mostra o que já foi configurado na conta e o que ainda falta (WhatsApp, Asaas, Hub, módulos, serviços, clientes). Use pra "o que falta configurar", "como começo", "me ajuda a configurar".'];
        $functions[] = ['name' => 'conectar_whatsapp', 'description' => 'Conecta o WhatsApp da loja (mostra o QR code pra escanear). Use pra "conectar/ligar o WhatsApp".'];
        if ($tenant->hasModule('invoicing')) {
            $functions[] = ['name' => 'configurar_asaas', 'description' => 'Conecta a conta do Asaas (chave de API) pra gerar PIX/boleto. Use pra "configurar/conectar o Asaas", "receber pagamentos".'];
        }
        if ($tenant->hasModule('service_orders')) {
            $functions[] = ['name' => 'criar_ordem_servico', 'description' => 'Abre uma ordem de serviço pra um cliente. Pede confirmação.', 'parameters' => ['type' => 'object', 'properties' => [
                'cliente' => $cliente,
                'descricao' => ['type' => 'string', 'description' => 'O que vai ser feito'],
                'valor' => ['type' => 'number', 'description' => 'Valor em reais (opcional)'],
            ], 'required' => ['cliente', 'descricao']]];
            $functions[] = ['name' => 'atualizar_ordem_servico', 'description' => 'Muda a situação de uma ordem de serviço pelo número. Pede confirmação.', 'parameters' => ['type' => 'object', 'properties' => [
                'numero' => ['type' => 'integer'],
                'status' => ['type' => 'string', 'enum' => ['aberta', 'em_andamento', 'concluida', 'cancelada']],
            ], 'required' => ['numero', 'status']]];
            $functions[] = ['name' => 'criar_orcamento', 'description' => 'Cria um orçamento com itens (gera PDF). Pede confirmação.', 'parameters' => ['type' => 'object', 'properties' => [
                'cliente' => ['type' => 'string', 'description' => 'Nome de quem vai receber o orçamento'],
                'local' => ['type' => 'string', 'description' => 'Endereço/local do serviço (opcional)'],
                'observacoes' => ['type' => 'string'],
                'itens' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => [
                    'descricao' => ['type' => 'string'], 'quantidade' => ['type' => 'number'], 'valor_unitario' => ['type' => 'number'],
                ], 'required' => ['descricao', 'valor_unitario']]],
            ], 'required' => ['cliente', 'itens']]];
        }
        if ($tenant->hasModule('catalog')) {
            $functions[] = ['name' => 'atualizar_produto', 'description' => 'Muda preço, estoque ou visibilidade (mostrar/esconder no catálogo) de um produto existente. Pede confirmação.', 'parameters' => ['type' => 'object', 'properties' => [
                'produto' => ['type' => 'string', 'description' => 'Nome (ou parte) do produto'],
                'preco' => ['type' => 'number'], 'estoque' => ['type' => 'integer'], 'ativo' => ['type' => 'boolean', 'description' => 'true = mostrar no catálogo, false = esconder'],
            ], 'required' => ['produto']]];
        }
        $functions[] = ['name' => 'atualizar_cliente', 'description' => 'Atualiza telefone, e-mail ou situação (ativo/inativo) de um cliente. Pede confirmação.', 'parameters' => ['type' => 'object', 'properties' => [
            'cliente' => $cliente, 'telefone' => ['type' => 'string'], 'email' => ['type' => 'string'], 'ativo' => ['type' => 'boolean'],
        ], 'required' => ['cliente']]];
        $functions[] = ['name' => 'resumo_geral', 'description' => 'Panorama do negócio: clientes, visitas do Hub, agenda de hoje, pedidos, ordens de serviço e cobranças.'];
        $functions[] = ['name' => 'cadastrar_cliente', 'description' => 'Abre o formulário para cadastrar um cliente novo. Não passe dados do cliente: o lojista preenche no formulário.'];
        $functions[] = ['name' => 'alterar_visual_hub', 'description' => 'Muda o Hub Digital (página pública da loja): cores, frase de boas-vindas, especialidades, cidade e/ou história. Mostra uma prévia e pede confirmação.', 'parameters' => ['type' => 'object', 'properties' => [
            'cor_fundo' => ['type' => 'string', 'description' => 'Cor de fundo em hexadecimal, ex: #0a0a0b'],
            'cor_botao' => ['type' => 'string', 'description' => 'Cor dos botões em hexadecimal, ex: #22c58f'],
            'frase' => ['type' => 'string', 'description' => 'Nova frase de boas-vindas (até 120 caracteres)'],
            'especialidades' => ['type' => 'string', 'description' => 'Linha de especialidades, ex: Instalação · Manutenção · Higienização'],
            'cidade' => ['type' => 'string', 'description' => 'Cidade, ex: São João Batista · SC'],
            'historia' => ['type' => 'string', 'description' => 'Texto "Nossa história" (até 600 caracteres), em primeira pessoa do plural'],
        ]]];
        $functions[] = ['name' => 'abrir_tela', 'description' => 'Leva o lojista para uma tela do painel quando não há função específica.', 'parameters' => ['type' => 'object', 'properties' => [
            'tela' => ['type' => 'string', 'enum' => array_keys($this->screens())],
        ], 'required' => ['tela']]];

        return $functions;
    }

    /** @return array<string, array{label: string, route: string}> */
    private function screens(): array
    {
        $tenant = TenantContext::current();

        return array_filter([
            'clientes' => ['label' => 'Clientes', 'route' => 'admin.customers.index'],
            'cobrancas' => $tenant->hasModule('invoicing') ? ['label' => 'Cobranças', 'route' => 'admin.invoices.index'] : null,
            'asaas' => $tenant->hasModule('invoicing') ? ['label' => 'Asaas', 'route' => 'admin.asaas.edit'] : null,
            'agenda' => $tenant->hasModule('scheduling') ? ['label' => 'Agendamentos', 'route' => 'admin.appointments.index'] : null,
            'servicos' => $tenant->hasModule('scheduling') ? ['label' => 'Serviços', 'route' => 'admin.services.index'] : null,
            'produtos' => $tenant->hasModule('catalog') ? ['label' => 'Produtos', 'route' => 'admin.products.index'] : null,
            'pedidos' => $tenant->hasModule('catalog') ? ['label' => 'Pedidos', 'route' => 'admin.orders.index'] : null,
            'hub' => ['label' => 'Hub Digital', 'route' => 'admin.hub-settings.edit'],
            'whatsapp' => ['label' => 'WhatsApp', 'route' => 'admin.whatsapp.edit'],
            'modulos' => ['label' => 'Módulos', 'route' => 'admin.modules.edit'],
            'conta' => ['label' => 'Minha Conta', 'route' => 'admin.profile.edit'],
        ]);
    }

    private function systemPrompt(): string
    {
        $tenant = TenantContext::current();
        $today = now('America/Sao_Paulo')->locale('pt_BR')->isoFormat('dddd, D [de] MMMM [de] YYYY, HH:mm');
        $snapshot = $this->businessSnapshot();
        $firstName = strtok(trim((string) auth('admin')->user()?->name), ' ') ?: 'o lojista';
        $voice = \App\Support\ChatText::voiceRules("- Quem fala com você é {$firstName}, o dono da loja. Pode chamar pelo primeiro nome de vez em quando (não em toda mensagem). Emoji só de vez em quando, no máximo 1.");
        $focus = $this->focusCustomerId ? 'Há um cliente em foco na conversa (o último que o lojista consultou).' : 'Nenhum cliente em foco na conversa ainda.';

        return <<<PROMPT
        Você é o Léo, assistente virtual do painel LSHubs da loja "{$tenant->name}". Hoje é {$today}.
        O lojista fala com você por texto, geralmente no celular. Seu trabalho é RESOLVER:
        toda pergunta precisa terminar com a resposta de verdade, não com "achei" ou "vou ver".

        NÚMEROS DO NEGÓCIO AGORA (dados reais do sistema, pode responder com eles direto)
        {$snapshot}

        CONVERSA: {$focus}

        - Pergunta sobre UM cliente (o que está pendente, quanto deve, se pagou, quando
          vence, contrato, horário marcado, pedido, OS, telefone) -> ficha_cliente, com o
          assunto certo. "O que tem pendente com o Leonardo?" -> ficha_cliente(cliente=Leonardo, assunto=tudo).
          Pergunta de continuação ("e o contrato dele?", "ele pagou?", "e o telefone?")
          -> ficha_cliente com cliente VAZIO e o assunto da pergunta.
        - Perguntas gerais que os NÚMEROS DO NEGÓCIO respondem ("quantos clientes tenho?",
          "quanto entrou esse mês?", "quanto tenho atrasado?", "tenho agenda hoje?"):
          responda direto, com o número exato, em 1 ou 2 frases. Não chame função pra isso,
          a não ser que ele peça a LISTA (aí use a função da lista).
        - "Quem paga essa semana?", "o que vence hoje?", "quanto vai entrar no mês?" -> vencimentos.
        - Nunca invente números, nomes ou datas: use só os números acima ou chame a função.
        - "Quem não pagou (esse mês)", "devedores", "atrasados" -> listar_inadimplentes
          com periodo=todos (todo mundo devendo hoje).
        - "Manda pro Serasa", "negativa", "sim, pode negativar" -> negativar_atrasados.
        - "Cobra eles", "manda lembrete" -> lembrar_atrasados.
        - Pedidos de mudar cor/visual/frase do Hub -> alterar_visual_hub, convertendo
          nomes de cor para hexadecimal (ex: azul marinho -> #1e3a5f).
        - "Cobra o João em 150 pra dia 20" -> criar_cobranca. "Manda a 2ª via pro João" -> reenviar_cobranca.
        - "Avisa o Fulano que ..." / "manda mensagem pro ..." -> enviar_whatsapp (escreva a mensagem
          completa e educada, em nome da loja).
        - "Cadastra o produto ...", "cadastra o serviço ..." -> cadastrar_produto / cadastrar_servico.
        - "Pedido 12 saiu pra entrega" -> mudar_status_pedido (pronto). "Entreguei o 12" -> entregue.
        - "Procura o cliente ..." / "qual o telefone do ..." -> ficha_cliente (assunto contato pro telefone).
        - "Agenda a Ana pra limpeza amanhã às 14h" -> criar_agendamento. "Cancela o horário da Ana" -> cancelar_agendamento.
        - Agenda de qualquer dia ou semana -> agenda com o dia certo: "agendamentos do dia 18/11" -> dia "AAAA-11-18" com o ano atual; "e quarta?" -> dia "quarta"; "agenda da semana" -> periodo "semana". Use a data de hoje informada acima pra resolver.
        - Mensagem curta que só corrige ou completa a anterior ("seria quarta", "e amanhã?", "e na sexta") continua o MESMO assunto da pergunta anterior: chame a mesma função com o dado novo.
        - "Abre uma OS pro João: instalação do split, 450" -> criar_ordem_servico. "A OS 3 foi concluída" -> atualizar_ordem_servico.
        - "Faz um orçamento pra ..." com itens e valores -> criar_orcamento.
        - "Muda o preço do split 9000 pra 1.199" / "acabou o estoque do X" / "esconde o produto X" -> atualizar_produto.
        - "Muda o telefone do João pra ..." / "desativa o cliente X" -> atualizar_cliente.
        - Mudar frase, especialidades, cidade ou história do Hub -> alterar_visual_hub.
        - "O que falta configurar?", "como começo?" -> progresso_configuracao. "Conecta meu WhatsApp" ->
          conectar_whatsapp. "Configura o Asaas" / "quero receber por PIX" -> configurar_asaas.
          Nunca peça a chave do Asaas na conversa: o cartão tem um campo próprio pra isso.
        - Datas relativas ("dia 20", "sexta", "mês que vem") -> converta pra AAAA-MM-DD a partir de hoje.
        - Tudo que muda algo é confirmado pelo lojista num botão -- então pode chamar a função
          direto, sem perguntar "tem certeza?".
        - Se não existir função para o pedido, use abrir_tela para levar à tela certa e explique
          em uma frase como fazer lá.
        - Ações sobre o cliente da conversa ("manda a 2ª via pra ele", "cobra ele em 150")
          -> chame a função com cliente vazio.
        - Sem função necessária (dúvida de como usar o sistema, conversa): responda
          curto (até 3 frases), explicando onde clicar no painel quando for o caso.
        - Se faltar uma informação essencial pra agir (ex.: valor da cobrança), pergunte
          só ela, numa frase.
        - Você não precisa de dados pessoais de clientes: nunca peça CPF, telefone etc.

        {$voice}
        PROMPT;
    }

    // ------------------------------------------------------------------
    // Execução das funções (Laravel) -- o resultado vai pra tela, não pra IA.
    // ------------------------------------------------------------------

    /** @return array{role: 'model', text: string, card?: array} */
    private function run(string $name, array $args): array
    {
        $tenant = TenantContext::current();

        return match ($name) {
            'listar_inadimplentes' => $tenant->hasModule('invoicing') ? $this->overdueReply($this->periodArg($args, 'todos'), 'list') : $this->missingModule('Cobranças'),
            'negativar_atrasados' => $tenant->hasModule('invoicing') ? $this->overdueReply('todos', 'serasa') : $this->missingModule('Cobranças'),
            'lembrar_atrasados' => $tenant->hasModule('invoicing') ? $this->overdueReply('todos', 'reminder') : $this->missingModule('Cobranças'),
            'resumo_financeiro' => $tenant->hasModule('invoicing') ? $this->summaryReply($this->periodArg($args)) : $this->missingModule('Cobranças'),
            'agenda' => $tenant->hasModule('scheduling') ? $this->agendaReply((string) ($args['dia'] ?? 'hoje'), (string) ($args['periodo'] ?? 'dia')) : $this->missingModule('Agendamento'),
            'pedidos_pendentes' => $tenant->hasModule('catalog') ? $this->ordersReply() : $this->missingModule('Catálogo'),
            'cadastrar_cliente' => ['role' => 'model', 'text' => 'Bora! Preenche aqui que eu cadastro:', 'card' => ['type' => 'customer_form', 'done' => null]],
            'buscar_cliente' => $this->customerProfileReply((string) ($args['busca'] ?? ''), 'tudo'),
            'ficha_cliente' => $this->customerProfileReply((string) ($args['cliente'] ?? ''), (string) ($args['assunto'] ?? 'tudo')),
            'vencimentos' => $tenant->hasModule('invoicing') ? $this->dueSoonReply((string) ($args['periodo'] ?? 'semana')) : $this->missingModule('Cobranças'),
            'criar_cobranca' => $tenant->hasModule('invoicing') ? $this->newInvoiceReply($args) : $this->missingModule('Cobranças'),
            'reenviar_cobranca' => $tenant->hasModule('invoicing') ? $this->customerActionReply('resend', (string) ($args['cliente'] ?? ''), []) : $this->missingModule('Cobranças'),
            'enviar_whatsapp' => $this->customerActionReply('whatsapp', (string) ($args['cliente'] ?? ''), ['message' => mb_substr(trim((string) ($args['mensagem'] ?? '')), 0, 1000)]),
            'cadastrar_produto' => $tenant->hasModule('catalog') ? $this->newProductReply($args) : $this->missingModule('Catálogo'),
            'cadastrar_servico' => $tenant->hasModule('scheduling') ? $this->newServiceReply($args) : $this->missingModule('Agendamento'),
            'mudar_status_pedido' => $tenant->hasModule('catalog') ? $this->orderStatusReply($args) : $this->missingModule('Catálogo'),
            'resumo_geral' => $this->overviewReply(),
            'criar_agendamento' => $tenant->hasModule('scheduling') ? $this->newAppointmentReply($args) : $this->missingModule('Agendamento'),
            'cancelar_agendamento' => $tenant->hasModule('scheduling') ? $this->customerActionReply('appointments_cancel', (string) ($args['cliente'] ?? ''), []) : $this->missingModule('Agendamento'),
            'criar_ordem_servico' => $tenant->hasModule('service_orders') ? $this->customerActionReply('service_order', (string) ($args['cliente'] ?? ''), [
                'description' => mb_substr(trim((string) ($args['descricao'] ?? '')), 0, 1000),
                'value' => isset($args['valor']) && (float) $args['valor'] > 0 ? round((float) $args['valor'], 2) : null,
            ]) : $this->missingModule('Ordens de Serviço'),
            'atualizar_ordem_servico' => $tenant->hasModule('service_orders') ? $this->serviceOrderStatusReply($args) : $this->missingModule('Ordens de Serviço'),
            'criar_orcamento' => $tenant->hasModule('service_orders') ? $this->newQuoteReply($args) : $this->missingModule('Ordens de Serviço'),
            'atualizar_produto' => $tenant->hasModule('catalog') ? $this->productUpdateReply($args) : $this->missingModule('Catálogo'),
            'atualizar_cliente' => $this->customerActionReply('customer_update', (string) ($args['cliente'] ?? ''), ['changes' => array_filter([
                'phone' => isset($args['telefone']) && trim((string) $args['telefone']) !== '' ? mb_substr(trim((string) $args['telefone']), 0, 30) : null,
                'email' => isset($args['email']) && filter_var(trim((string) $args['email']), FILTER_VALIDATE_EMAIL) ? trim((string) $args['email']) : null,
                'active' => isset($args['ativo']) ? (bool) $args['ativo'] : null,
            ], fn ($v) => $v !== null)]),
            'progresso_configuracao' => $this->setupReply(),
            'conectar_whatsapp' => $this->whatsappSetupReply(),
            'configurar_asaas' => $tenant->hasModule('invoicing') ? $this->asaasSetupReply() : $this->missingModule('Cobranças'),
            'alterar_visual_hub' => $this->hubVisualReply($args),
            'abrir_tela' => $this->screenReply((string) ($args['tela'] ?? '')),
            default => ['role' => 'model', 'text' => 'Não sei fazer isso ainda'],
        };
    }

    private function missingModule(string $module): array
    {
        return ['role' => 'model', 'text' => "O módulo {$module} não está ativo na sua conta. Dá pra ligar em Módulos.", 'card' => ['type' => 'link', 'label' => 'Abrir Módulos', 'url' => route('admin.modules.edit')]];
    }

    private function periodArg(array $args, string $default = 'mes_atual'): string
    {
        return in_array($args['periodo'] ?? null, ['mes_atual', 'mes_passado', 'todos'], true) ? $args['periodo'] : $default;
    }

    /** @return array{0: ?Carbon, 1: ?Carbon} */
    private function periodRange(string $period): array
    {
        return match ($period) {
            'mes_passado' => [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()],
            'todos' => [null, null],
            default => [now()->startOfMonth(), now()->endOfMonth()],
        };
    }

    private function periodLabel(string $period): string
    {
        return ['mes_atual' => 'este mês', 'mes_passado' => 'no mês passado', 'todos' => 'hoje'][$period];
    }

    /** Cobranças vencidas e não pagas -- recalculado a cada render/ação, nunca guardado no estado. */
    public function overdueInvoices(string $period): Collection
    {
        [$from, $to] = $this->periodRange($period);

        return Invoice::query()
            ->with('customer')
            ->whereIn('status', ['pendente', 'atrasado'])
            ->whereDate('due_date', '<', now()->toDateString())
            ->when($from, fn ($q) => $q->whereDate('due_date', '>=', $from->toDateString())->whereDate('due_date', '<=', $to->toDateString()))
            ->orderBy('due_date')
            ->get();
    }

    public function serasaEligible(Collection $invoices): Collection
    {
        if (! TenantContext::current()->hasAsaasConfigured()) {
            return collect();
        }

        return $invoices->filter(fn (Invoice $i) => $i->isEligibleForDunning(config('assistente.leo.dunning_min_days'))
            && $i->customer?->hasCompleteAddressForDunning());
    }

    private function overdueReply(string $period, string $focus): array
    {
        $invoices = $this->overdueInvoices($period);
        $customers = $invoices->pluck('customer_id')->unique()->count();
        $total = 'R$ '.number_format((float) $invoices->sum('amount'), 2, ',', '.');

        if ($invoices->isEmpty()) {
            return ['role' => 'model', 'text' => 'Boa notícia: ninguém com cobrança vencida '.$this->periodLabel($period).'.'];
        }

        $eligible = $this->serasaEligible($invoices)->pluck('customer_id')->unique()->count();
        $text = "Temos **{$customers} cliente(s) atrasado(s)** {$this->periodLabel($period)}, somando **{$total}**.";

        $text .= match ($focus) {
            'serasa' => $eligible
                ? "\n{$eligible} deles já passaram de ".config('assistente.leo.dunning_min_days').' dias e podem ir pro Serasa. Confirma no botão?'
                : "\nNenhum ainda pode ir pro Serasa (precisa de mais de ".config('assistente.leo.dunning_min_days').' dias de atraso, cobrança no Asaas e endereço completo do cliente).',
            'reminder' => "\nQuer que eu mande um lembrete no WhatsApp pra eles? Confirma no botão.",
            default => $eligible ? "\nQuer que eu mande os {$eligible} com mais de ".config('assistente.leo.dunning_min_days').' dias para o Serasa?' : "\nQuer que eu mande um lembrete no WhatsApp pra eles?",
        };

        return ['role' => 'model', 'text' => $text, 'card' => ['type' => 'overdue', 'period' => $period, 'done' => null]];
    }

    private function summaryReply(string $period): array
    {
        [$from, $to] = $this->periodRange($period);
        $base = Invoice::query();

        $received = (clone $base)->where('status', 'pago')
            ->when($from, fn ($q) => $q->whereBetween('paid_at', [$from, $to]))->sum('amount');
        $toReceive = (clone $base)->where('status', 'pendente')->whereDate('due_date', '>=', now()->toDateString())
            ->when($from, fn ($q) => $q->whereDate('due_date', '<=', $to->toDateString()))->sum('amount');
        $overdue = $this->overdueInvoices($period)->sum('amount');

        $fmt = fn ($v) => 'R$ '.number_format((float) $v, 2, ',', '.');

        return ['role' => 'model', 'text' => 'Resumo '.$this->periodLabel($period).':', 'card' => ['type' => 'summary', 'rows' => [
            ['label' => 'Recebido', 'value' => $fmt($received), 'tone' => 'green'],
            ['label' => 'A receber', 'value' => $fmt($toReceive), 'tone' => 'neutral'],
            ['label' => 'Atrasado', 'value' => $fmt($overdue), 'tone' => 'red'],
        ]]];
    }

    /** Data local (Brasília) a partir do que o usuário/IA disse: hoje, amanhã, quarta, 18/11, 2026-11-18... */
    public static function parseAgendaDay(string $value): \Carbon\Carbon
    {
        $v = trim(mb_strtolower($value));
        $today = now('America/Sao_Paulo')->startOfDay();

        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $m)) {
            return $today->copy()->setDate((int) $m[1], (int) $m[2], (int) $m[3]);
        }
        if (preg_match('/^(\d{1,2})\/(\d{1,2})(?:\/(\d{2,4}))?$/', $v, $m)) {
            $year = isset($m[3]) ? (int) (strlen($m[3]) === 2 ? '20'.$m[3] : $m[3]) : $today->year;

            return $today->copy()->setDate($year, (int) $m[2], (int) $m[1]);
        }
        if (str_contains($v, 'depois de amanh')) {
            return $today->copy()->addDays(2);
        }
        if (str_contains($v, 'amanh')) {
            return $today->copy()->addDay();
        }
        if (str_contains($v, 'ontem')) {
            return $today->copy()->subDay();
        }
        foreach (['domingo' => 0, 'segunda' => 1, 'terça' => 2, 'terca' => 2, 'quarta' => 3, 'quinta' => 4, 'sexta' => 5, 'sábado' => 6, 'sabado' => 6] as $name => $dow) {
            if (str_contains($v, $name)) {
                return $today->copy()->addDays(($dow - $today->dayOfWeek + 7) % 7);
            }
        }

        return $today;
    }

    private function agendaReply(string $day, string $period = 'dia'): array
    {
        $date = self::parseAgendaDay($day);
        $today = now('America/Sao_Paulo')->startOfDay();

        if ($period === 'semana') {
            $until = $date->copy()->addDays(6);
            $count = Appointment::query()->where('status', 'confirmed')
                ->whereDate('starts_at', '>=', $date->toDateString())->whereDate('starts_at', '<=', $until->toDateString())->count();
            $label = 'de '.$date->format('d/m').' a '.$until->format('d/m');

            return ['role' => 'model', 'text' => $count ? "Você tem **{$count} horário(s)** {$label}:" : \App\Support\ChatText::pick(["Nada marcado {$label} por enquanto.", "Semana livre: nenhum horário {$label}."], count($this->messages)),
                'card' => $count ? ['type' => 'agenda', 'date' => $date->toDateString(), 'until' => $until->toDateString()] : ['type' => 'none']];
        }

        $label = match ((int) $today->diffInDays($date, false)) {
            0 => 'hoje',
            1 => 'amanhã',
            -1 => 'ontem',
            default => 'em '.$date->locale('pt_BR')->isoFormat('dddd, D/MM'),
        };
        $count = Appointment::query()->where('status', 'confirmed')->whereDate('starts_at', $date->toDateString())->count();
        $past = $date->lt($today);

        $seed = count($this->messages);
        $text = match (true) {
            $count && $past => "Teve **{$count} horário(s)** {$label}:",
            $count && $label === 'hoje' => \App\Support\ChatText::pick(["Hoje você tem **{$count} horário(s)**:", "Pra hoje são **{$count} horário(s)**:"], $seed),
            $count && $label === 'amanhã' => \App\Support\ChatText::pick(["Amanhã você tem **{$count} horário(s)**:", "Pra amanhã são **{$count} horário(s)**:"], $seed),
            (bool) $count => "Você tem **{$count} horário(s)** {$label}:",
            $past => "Não teve nenhum horário {$label}.",
            $label === 'hoje' => \App\Support\ChatText::pick(["Hoje tá livre, nenhum horário marcado.\n\nQuer que eu veja como tá a semana?", "Nada marcado pra hoje.\n\nSe quiser, te mostro a agenda da semana."], $seed),
            $label === 'amanhã' => \App\Support\ChatText::pick(["Amanhã tá livre por enquanto, nenhum horário marcado.", "Nada marcado pra amanhã ainda."], $seed),
            default => \App\Support\ChatText::pick(["Nada marcado {$label} por enquanto.", "Livre {$label}: nenhum horário marcado."], $seed),
        };

        return ['role' => 'model', 'text' => $text,
            'card' => $count ? ['type' => 'agenda', 'date' => $date->toDateString()] : ['type' => 'none']];
    }

    /** Agendamentos de um período (pro cartão da semana). */
    public function appointmentsBetween(string $from, string $until): Collection
    {
        return Appointment::query()->with(['customer', 'service', 'professional'])
            ->where('status', 'confirmed')->whereDate('starts_at', '>=', $from)->whereDate('starts_at', '<=', $until)->orderBy('starts_at')->get();
    }

    public function appointmentsOn(string $date): Collection
    {
        return Appointment::query()->with(['customer', 'service', 'professional'])
            ->where('status', 'confirmed')->whereDate('starts_at', $date)->orderBy('starts_at')->get();
    }

    public function pendingOrders(): Collection
    {
        return Order::query()->with('customer')->whereIn('status', ['novo', 'preparando', 'pronto'])->latest()->limit(15)->get();
    }

    private function ordersReply(): array
    {
        $count = Order::query()->whereIn('status', ['novo', 'preparando', 'pronto'])->count();

        return ['role' => 'model', 'text' => $count ? "Tem **{$count} pedido(s)** esperando entrega:" : \App\Support\ChatText::pick(['Nenhum pedido esperando, tá tudo entregue!', 'Tudo entregue por aqui, nenhum pedido pendente.'], count($this->messages)), 'card' => $count ? ['type' => 'orders'] : ['type' => 'none']];
    }

    private function hubVisualReply(array $args): array
    {
        $hex = fn ($v) => is_string($v) && preg_match('/^#[0-9a-f]{6}$/i', trim($v)) ? strtolower(trim($v)) : null;
        $changes = array_filter([
            'background' => $hex($args['cor_fundo'] ?? null),
            'button' => $hex($args['cor_botao'] ?? null),
            'tagline' => isset($args['frase']) && is_string($args['frase']) && trim($args['frase']) !== '' ? mb_substr(trim($args['frase']), 0, 120) : null,
            'specialties' => isset($args['especialidades']) && is_string($args['especialidades']) && trim($args['especialidades']) !== '' ? mb_substr(trim($args['especialidades']), 0, 160) : null,
            'city' => isset($args['cidade']) && is_string($args['cidade']) && trim($args['cidade']) !== '' ? mb_substr(trim($args['cidade']), 0, 80) : null,
            'about' => isset($args['historia']) && is_string($args['historia']) && trim($args['historia']) !== '' ? mb_substr(trim($args['historia']), 0, 700) : null,
        ]);

        if (! $changes) {
            return ['role' => 'model', 'text' => 'Me diz o que quer mudar no Hub: cores, frase de boas-vindas, especialidades, cidade ou a história?'];
        }

        return ['role' => 'model', 'text' => 'Olha como fica. Aplico no seu Hub?', 'card' => ['type' => 'hub_visual', 'changes' => $changes, 'done' => null]];
    }

    private function screenReply(string $screen): array
    {
        $screens = $this->screens();

        if (! isset($screens[$screen])) {
            return ['role' => 'model', 'text' => 'Não achei essa tela. Dá uma olhada no menu ao lado.'];
        }

        return ['role' => 'model', 'text' => 'É por aqui:', 'card' => ['type' => 'link', 'label' => 'Abrir '.$screens[$screen]['label'], 'url' => route($screens[$screen]['route'])]];
    }

    // ------------------------------------------------------------------
    // Confirmações (botões) -- só aqui algo muda de verdade.
    // ------------------------------------------------------------------

    private function pendingCard(int $index, string $type): ?array
    {
        $card = $this->messages[$index]['card'] ?? null;

        return $card && $card['type'] === $type && empty($card['done']) ? $card : null;
    }

    public function confirmSerasa(int $index): void
    {
        $card = $this->pendingCard($index, 'overdue');
        $tenant = TenantContext::current();

        if (! $card || ! $tenant->hasModule('invoicing')) {
            return;
        }

        $sent = 0;
        $failed = 0;

        foreach ($this->serasaEligible($this->overdueInvoices($card['period'])) as $invoice) {
            try {
                $invoice->update(AsaasClient::for($tenant)->createDunning($invoice));
                $sent++;
            } catch (Throwable $e) {
                Log::warning('Leo: falha ao negativar.', ['invoice_id' => $invoice->id, 'error' => $e->getMessage()]);
                $failed++;
            }
        }

        $this->messages[$index]['card']['done'] = 'serasa';
        $this->messages[] = ['role' => 'model', 'text' => $sent
            ? "Feito! Enviei **{$sent} cobrança(s)** para negativação. O Asaas avisa o cliente antes, como manda a lei."
              .($failed ? " {$failed} deram erro — confira na ficha do cliente." : '')
            : 'Não enviei nenhuma: '.($failed ? 'o Asaas recusou — confira na ficha do cliente.' : 'nenhuma cobrança está apta agora.')];
    }

    public function confirmReminders(int $index): void
    {
        $card = $this->pendingCard($index, 'overdue');
        $tenant = TenantContext::current();

        if (! $card || ! $tenant->hasModule('invoicing')) {
            return;
        }

        $queued = 0;

        foreach ($this->overdueInvoices($card['period'])->unique('customer_id') as $invoice) {
            $customer = $invoice->customer;

            if (! $customer?->phone) {
                continue;
            }

            $message = $tenant->renderInvoiceOverdueMessage([
                'nome' => $customer->name,
                'valor' => number_format((float) $invoice->amount, 2, ',', '.'),
                'vencimento' => $invoice->due_date->format('d/m/Y'),
                'descricao' => collect([$invoice->installmentLabel(), $invoice->description])->filter()->implode(' · '),
                'link' => $invoice->paymentLinkUrl(),
            ]);

            // Espaçado de propósito: mensagens em rajada fazem o WhatsApp
            // marcar o número como robô (mesmo cuidado do SendInvoiceReminders).
            SendWhatsAppMessage::dispatch($tenant, $customer->phone, $message)->delay(now()->addSeconds($queued * random_int(20, 40)));
            $queued++;
        }

        $this->messages[$index]['card']['done'] = 'reminder';
        $this->messages[] = ['role' => 'model', 'text' => $queued
            ? "Pronto! Coloquei **{$queued} lembrete(s)** na fila do WhatsApp. Vão saindo aos poucos nos próximos minutos."
            : 'Nenhum desses clientes tem telefone cadastrado, então não consegui mandar.'];
    }

    public function saveCustomer(int $index): void
    {
        if (! $this->pendingCard($index, 'customer_form')) {
            return;
        }

        $this->validate([
            'newCustomer.name' => ['required', 'string', 'max:255'],
            'newCustomer.cpf' => ['required', 'string'],
            'newCustomer.phone' => ['nullable', 'string', 'max:30'],
            'newCustomer.email' => ['nullable', 'email', 'max:255'],
        ], [], ['newCustomer.name' => 'nome', 'newCustomer.cpf' => 'CPF', 'newCustomer.phone' => 'telefone', 'newCustomer.email' => 'e-mail']);

        $cpf = preg_replace('/\D/', '', $this->newCustomer['cpf']);

        if (strlen($cpf) !== 11) {
            $this->addError('newCustomer.cpf', 'CPF deve ter 11 dígitos.');

            return;
        }

        if (Customer::query()->where('cpf', $cpf)->exists()) {
            $this->addError('newCustomer.cpf', 'Já existe um cliente com esse CPF.');

            return;
        }

        $customer = Customer::query()->create([
            'name' => $this->newCustomer['name'],
            'cpf' => $cpf,
            'phone' => $this->newCustomer['phone'] ?: null,
            'email' => $this->newCustomer['email'] ?: null,
        ]);

        $this->messages[$index]['card']['done'] = 'saved';
        $this->messages[$index]['card']['customer_id'] = $customer->id;
        $this->messages[] = ['role' => 'model', 'text' => 'Cliente cadastrado! Endereço e contrato você completa na ficha dele.', 'card' => ['type' => 'link', 'label' => 'Abrir ficha do cliente', 'url' => route('admin.customers.show', $customer)]];
        $this->reset('newCustomer');
    }

    public function applyHubVisual(int $index): void
    {
        $card = $this->pendingCard($index, 'hub_visual');

        if (! $card) {
            return;
        }

        $tenant = TenantContext::current();
        $changes = $card['changes'];
        $settings = HubModuleSetting::query()->firstOrCreate(['tenant_id' => $tenant->id], ['background_color' => '#0a0a0b', 'button_color' => '#f5f5f5']);

        $settings->update(array_filter([
            'background_color' => $changes['background'] ?? null,
            'button_color' => $changes['button'] ?? null,
        ]));

        $tenant->update(array_filter([
            'hub_tagline' => $changes['tagline'] ?? null,
            'hub_specialties' => $changes['specialties'] ?? null,
            'hub_city' => $changes['city'] ?? null,
            'hub_about' => $changes['about'] ?? null,
        ]));

        $this->messages[$index]['card']['done'] = 'applied';
        $this->messages[] = ['role' => 'model', 'text' => 'Aplicado! Seu Hub já está com o visual novo.', 'card' => ['type' => 'link', 'label' => 'Ver meu Hub', 'url' => $tenant->publicUrl('portal.hub')]];
    }

    // ------------------------------------------------------------------
    // Clientes, cobranças, mensagens, catálogo, serviços, pedidos.
    // ------------------------------------------------------------------

    /** Clientes que batem com o que o lojista escreveu (nome ou CPF). */
    private function findCustomers(string $search): Collection
    {
        $search = trim(preg_replace('/^(o|a)\s+(cliente\s+)?/iu', '', trim($search)));
        $digits = preg_replace('/\D/', '', $search);

        // "ele", "dele", "esse cliente" ou vazio: o cliente que já está na conversa.
        if ($search === '' || preg_match('/^(ele|ela|dele|dela|nele|nela|esse|essa|este|esta|mesmo|mesma|cliente|esse cliente|essa cliente|o mesmo|a mesma)$/iu', $search)) {
            return $this->focusCustomerId ? Customer::query()->whereKey($this->focusCustomerId)->get() : collect();
        }

        return Customer::query()
            ->where(function ($q) use ($search, $digits) {
                $q->where(function ($byName) use ($search) {
                    foreach (preg_split('/\s+/u', $search) as $word) {
                        if (mb_strlen($word) >= 2) {
                            $byName->where('name', 'like', '%'.str_replace(['%', '_'], ['\\%', '\\_'], $word).'%');
                        }
                    }
                });
                if (strlen($digits) >= 5) {
                    $q->orWhere('cpf', 'like', "%{$digits}%");
                }
            })
            ->orderByDesc('active')->orderBy('name')->limit(6)->get();
    }

    private function searchReply(string $search): array
    {
        $found = $this->findCustomers($search);

        if ($found->isEmpty()) {
            return ['role' => 'model', 'text' => 'Não achei nenhum cliente com “'.mb_strimwidth($search, 0, 40, '…').'”. Quer cadastrar?', 'card' => ['type' => 'customer_form', 'done' => null]];
        }

        return ['role' => 'model', 'text' => $found->count() === 1 ? 'Achei:' : 'Achei '.$found->count().' clientes:', 'card' => ['type' => 'customers', 'ids' => $found->pluck('id')->all()]];
    }

    public function customersByIds(array $ids): Collection
    {
        return Customer::query()->whereIn('id', $ids)->withCount(['invoices as open_invoices_count' => fn ($q) => $q->whereIn('status', ['pendente', 'atrasado'])])->get()
            ->sortBy(fn ($c) => array_search($c->id, $ids))->values();
    }

    /**
     * Ação sobre um cliente: se o nome bater com mais de um, o cartão pede pra
     * escolher; com um só, já vem selecionado. Nada acontece antes do botão.
     */
    private function customerActionReply(string $type, string $search, array $extra): array
    {
        $found = $this->findCustomers($search);

        if ($found->isEmpty()) {
            return ['role' => 'model', 'text' => 'Não achei nenhum cliente com “'.mb_strimwidth($search, 0, 40, '…').'”. Confere o nome?'];
        }

        $text = match ($type) {
            'invoice' => 'Confere a cobrança antes de eu gerar:',
            'resend' => 'Vou mandar o link de pagamento das cobranças em aberto pelo WhatsApp:',
            'whatsapp' => 'Confere a mensagem antes de eu mandar:',
            'appointment' => 'Confere o agendamento:',
            'appointments_cancel' => 'Esses são os próximos horários dele — qual cancelo?',
            'service_order' => 'Confere a ordem de serviço antes de eu abrir:',
            'customer_update' => 'Confere a alteração:',
            default => 'Confere antes de eu fazer:',
        };

        if ($found->count() === 1) {
            $this->focusCustomerId = $found->first()->id;
        }

        return ['role' => 'model', 'text' => $found->count() > 1 ? 'Achei mais de um cliente com esse nome — qual deles?' : $text, 'card' => [
            'type' => $type,
            'candidates' => $found->pluck('id')->all(),
            'selected' => $found->count() === 1 ? $found->first()->id : null,
            'done' => null,
        ] + $extra];
    }

    public function selectCustomer(int $index, int $customerId): void
    {
        $card = $this->messages[$index]['card'] ?? null;

        if ($card && empty($card['done']) && in_array($customerId, $card['candidates'] ?? [], true)) {
            $this->messages[$index]['card']['selected'] = $customerId;
            $this->focusCustomerId = $customerId;
        }
    }

    // ------------------------------------------------------------------
    // Ficha do cliente: responde de verdade (o que deve, contrato, agenda...).
    // O texto é montado aqui com os dados do banco; pra IA vai só um resumo
    // sem nome nem valores.
    // ------------------------------------------------------------------

    private function customerProfileReply(string $search, string $topic): array
    {
        $topic = in_array($topic, ['tudo', 'cobrancas', 'pagamentos', 'contrato', 'agenda', 'pedidos', 'servicos', 'contato'], true) ? $topic : 'tudo';
        $found = $this->findCustomers($search);

        if ($found->isEmpty()) {
            if (trim($search) === '' || ! $this->focusCustomerId && preg_match('/^(ele|ela|dele|dela|esse|essa)$/iu', trim($search))) {
                return ['role' => 'model', 'text' => 'De qual cliente você está falando? Me diz o nome.'];
            }

            return ['role' => 'model', 'text' => 'Não achei nenhum cliente com “'.mb_strimwidth(trim($search), 0, 40, '…').'”. Confere o nome (ou me passa o CPF)?', 'card' => ['type' => 'customer_form', 'done' => null]];
        }

        if ($found->count() > 1) {
            return ['role' => 'model', 'text' => 'Achei '.$found->count().' clientes com esse nome. De qual você está falando?', 'card' => ['type' => 'pick_profile', 'candidates' => $found->pluck('id')->all(), 'topic' => $topic]];
        }

        return $this->profileReply($found->first(), $topic);
    }

    /** Cliente escolhido na lista "de qual você está falando?". */
    public function pickProfile(int $index, int $customerId): void
    {
        $card = $this->messages[$index]['card'] ?? null;

        if (! $card || ($card['type'] ?? null) !== 'pick_profile' || ! in_array($customerId, $card['candidates'] ?? [], true)) {
            return;
        }

        $customer = Customer::query()->find($customerId);
        if ($customer) {
            $this->messages[$index]['card'] = ['type' => 'none'];
            $this->messages[$index]['text'] = 'Certo:';
            $this->messages[] = $this->profileReply($customer, $card['topic'] ?? 'tudo');
        }
    }

    /** Ações rápidas da ficha (sem IA): 2ª via, nova cobrança, agendar. */
    public function profileAction(int $index, string $action): void
    {
        $card = $this->messages[$index]['card'] ?? null;
        $customer = ($card['type'] ?? null) === 'profile' ? Customer::query()->find($card['id']) : null;

        if (! $customer || $this->waiting) {
            return;
        }

        $this->focusCustomerId = $customer->id;
        $base = ['candidates' => [$customer->id], 'selected' => $customer->id, 'done' => null];

        if ($action === 'resend' && TenantContext::current()->hasModule('invoicing')) {
            $this->messages[] = ['role' => 'user', 'text' => 'Manda a 2ª via pra ele'];
            $this->messages[] = ['role' => 'model', 'text' => 'Vou mandar o link de pagamento das cobranças em aberto pelo WhatsApp:', 'card' => ['type' => 'resend'] + $base];
        }
    }

    /** @return array{role: 'model', text: string, card: array, summary: string} */
    private function profileReply(Customer $customer, string $topic): array
    {
        $tenant = TenantContext::current();
        $this->focusCustomerId = $customer->id;
        $fmt = fn ($v) => 'R$ '.number_format((float) $v, 2, ',', '.');
        $day = fn ($d) => $d->locale('pt_BR')->isoFormat('ddd DD/MM');
        $all = $topic === 'tudo';
        $lines = [];
        $facts = []; // resumo sem dado pessoal, pra IA entender a conversa
        $pending = 0;

        $lines[] = '**'.$customer->name.'**'.($customer->active ? '' : ' (cliente inativo)');

        if ($tenant->hasModule('invoicing') && ($all || in_array($topic, ['cobrancas', 'pagamentos'], true))) {
            $invoices = $customer->invoices()->orderBy('due_date')->get();
            $open = $invoices->whereIn('status', ['pendente', 'atrasado'])->values();
            $late = $open->filter(fn ($i) => $i->status === 'atrasado' || $i->due_date->lt(today()));

            if ($open->isEmpty()) {
                $lines[] = 'Nenhuma cobrança em aberto.';
            } else {
                $pending += $open->count();
                $head = '**'.$open->count().' cobrança(s) em aberto**, somando **'.$fmt($open->sum('amount')).'**';
                if ($late->isNotEmpty()) {
                    $head .= ' — **'.$late->count().' atrasada(s)** ('.$fmt($late->sum('amount')).')';
                }
                $lines[] = $head.':';
                foreach ($open->take(8) as $inv) {
                    $label = collect([$inv->installmentLabel(), $inv->description])->filter()->implode(' · ');
                    $when = $inv->due_date->lt(today())
                        ? 'venceu '.$inv->due_date->format('d/m').' ('.$inv->due_date->diffInDays(today()).' dias de atraso)'
                        : ($inv->due_date->isToday() ? 'vence hoje' : 'vence '.$inv->due_date->format('d/m'));
                    $lines[] = '- '.$fmt($inv->amount).' · '.$when.($label ? ' · '.$label : '').($inv->dunning_requested_at ? ' · no Serasa' : '');
                }
                if ($open->count() > 8) {
                    $lines[] = '- e mais '.($open->count() - 8).'...';
                }
                $facts[] = $open->count().' cobrança(s) em aberto, '.$late->count().' atrasada(s)';
            }

            $lastPaid = $invoices->where('status', 'pago')->sortByDesc(fn ($i) => $i->paid_at ?? $i->due_date)->first();
            if ($lastPaid) {
                $lines[] = 'Último pagamento: '.$fmt($lastPaid->amount).' em '.($lastPaid->paid_at ?? $lastPaid->due_date)->format('d/m/Y').'.';
            } elseif ($topic === 'pagamentos') {
                $lines[] = 'Ainda não tem nenhum pagamento registrado.';
            }
            if ($topic === 'pagamentos') {
                $paid = $invoices->where('status', 'pago');
                $lines[] = 'Já pagou '.$paid->count().' cobrança(s), total de '.$fmt($paid->sum('amount')).'.';
            }
        }

        if ($all || $topic === 'contrato') {
            if ($customer->is_one_time_sale) {
                $lines[] = 'Contrato: venda avulsa (sem mensalidade).';
            } elseif ($customer->contract_started_at || $customer->contract_ends_at || $customer->contract_monthly_value) {
                $parts = [];
                if ($customer->contract_ends_at) {
                    $days = today()->diffInDays($customer->contract_ends_at, false);
                    $parts[] = $days >= 0
                        ? 'vai até '.$customer->contract_ends_at->format('d/m/Y').' (faltam '.($days > 60 ? (int) round($days / 30).' meses' : (int) $days.' dias').')'
                        : 'terminou em '.$customer->contract_ends_at->format('d/m/Y');
                }
                if ($customer->contract_started_at) {
                    $parts[] = 'começou em '.$customer->contract_started_at->format('d/m/Y');
                }
                if ($customer->contract_monthly_value) {
                    $parts[] = 'mensalidade de '.$fmt($customer->contract_monthly_value);
                }
                $lines[] = 'Contrato: '.implode(', ', $parts).($customer->contract_path ? ' · PDF anexado' : '').'.';
            } elseif ($topic === 'contrato') {
                $lines[] = 'Não tem contrato cadastrado.';
            }
        }

        if ($tenant->hasModule('scheduling') && ($all || $topic === 'agenda')) {
            $next = Appointment::query()->with('service')->where('customer_id', $customer->id)->where('status', 'confirmed')
                ->where('starts_at', '>=', now())->orderBy('starts_at')->limit(3)->get();
            if ($next->isNotEmpty()) {
                $pending += $next->count();
                $lines[] = 'Próximo(s) horário(s): '.$next->map(fn ($a) => $day($a->starts_at).' às '.$a->starts_at->format('H:i').($a->service ? ' ('.$a->service->name.')' : ''))->implode('; ').'.';
                $facts[] = $next->count().' horário(s) marcado(s)';
            } elseif ($topic === 'agenda') {
                $lines[] = 'Nenhum horário marcado.';
            }
        }

        if ($tenant->hasModule('catalog') && ($all || $topic === 'pedidos')) {
            $orders = Order::query()->where('customer_id', $customer->id)->whereIn('status', ['novo', 'preparando', 'pronto'])->latest()->limit(5)->get();
            if ($orders->isNotEmpty()) {
                $pending += $orders->count();
                $lines[] = 'Pedido(s) em andamento: '.$orders->map(fn ($o) => '#'.$o->id.' ('.$o->status.', '.$fmt($o->total_amount).')')->implode('; ').'.';
                $facts[] = $orders->count().' pedido(s) em andamento';
            } elseif ($topic === 'pedidos') {
                $lines[] = 'Nenhum pedido em andamento.';
            }
        }

        if ($tenant->hasModule('service_orders') && ($all || $topic === 'servicos')) {
            $os = ServiceOrder::query()->where('customer_id', $customer->id)->whereIn('status', ['aberta', 'em_andamento'])->latest()->limit(5)->get();
            if ($os->isNotEmpty()) {
                $pending += $os->count();
                $lines[] = 'Ordem(ns) de serviço aberta(s): '.$os->map(fn ($o) => 'OS #'.$o->id.' ('.str_replace('_', ' ', $o->status).') '.Str::limit((string) $o->description, 40))->implode('; ').'.';
                $facts[] = $os->count().' OS aberta(s)';
            } elseif ($topic === 'servicos') {
                $lines[] = 'Nenhuma ordem de serviço aberta.';
            }
        }

        if ($topic === 'contato') {
            $address = collect([trim($customer->address_line.($customer->address_number ? ', '.$customer->address_number : '')), $customer->address_neighborhood, $customer->address_city])->filter()->implode(' · ');
            $lines[] = 'Telefone: '.($customer->phone ?: 'não cadastrado').'.';
            $lines[] = 'E-mail: '.($customer->email ?: 'não cadastrado').'.';
            $lines[] = 'Endereço: '.($address ?: 'não cadastrado').'.';
        }

        if ($all && $pending === 0) {
            $lines[] = 'Nada pendente: está tudo em dia com esse cliente.';
        }

        $summary = '[Mostrei ao lojista a ficha do cliente da conversa (assunto: '.$topic.'): '
            .($facts ? implode(', ', $facts) : 'nada pendente')
            .'. Nome, valores e contato ficam fora daqui por privacidade. Perguntas sobre "ele/esse cliente" -> ficha_cliente com cliente vazio.]';

        return ['role' => 'model', 'text' => implode("\n", $lines), 'summary' => $summary, 'card' => [
            'type' => 'profile',
            'id' => $customer->id,
            'canResend' => $tenant->hasModule('invoicing') && $customer->invoices()->whereIn('status', ['pendente', 'atrasado'])->exists(),
        ]];
    }

    /** Cobranças que vão vencer num período (quem paga e quanto entra). */
    private function dueSoonReply(string $period): array
    {
        [$from, $to, $label] = match ($period) {
            'hoje' => [today(), today(), 'hoje'],
            'mes' => [today(), today()->endOfMonth(), 'até o fim do mês'],
            'proximo_mes' => [today()->addMonthNoOverflow()->startOfMonth(), today()->addMonthNoOverflow()->endOfMonth(), 'no mês que vem'],
            default => [today(), today()->addDays(6), 'nos próximos 7 dias'],
        };
        $fmt = fn ($v) => 'R$ '.number_format((float) $v, 2, ',', '.');

        $due = Invoice::query()->with('customer')->where('status', 'pendente')
            ->whereDate('due_date', '>=', $from->toDateString())->whereDate('due_date', '<=', $to->toDateString())
            ->orderBy('due_date')->get();

        if ($due->isEmpty()) {
            return ['role' => 'model', 'text' => "Nenhuma cobrança vence {$label}.", 'summary' => "[Nenhuma cobrança vence {$label}.]"];
        }

        $lines = ['**'.$due->count()." cobrança(s)** vencem {$label}, somando **".$fmt($due->sum('amount')).'**:'];
        foreach ($due->take(15) as $inv) {
            $lines[] = '- '.$inv->due_date->format('d/m').' · '.($inv->customer?->name ?? 'Cliente').' · '.$fmt($inv->amount);
        }
        if ($due->count() > 15) {
            $lines[] = '- e mais '.($due->count() - 15).'...';
        }

        return ['role' => 'model', 'text' => implode("\n", $lines), 'summary' => '[Mostrei ao lojista as '.$due->count()." cobranças que vencem {$label}. Nomes e valores ficam fora daqui por privacidade.]"];
    }

    /**
     * Números do negócio agora (sem nenhum dado pessoal), pro Léo responder
     * perguntas gerais direto: quantos clientes, quanto entrou, quanto está
     * atrasado, agenda de hoje...
     */
    private function businessSnapshot(): string
    {
        $tenant = TenantContext::current();
        $fmt = fn ($v) => 'R$ '.number_format((float) $v, 2, ',', '.');
        $rows = [
            'Clientes ativos: '.Customer::query()->where('active', true)->count().' (inativos: '.Customer::query()->where('active', false)->count().')',
            'Visitas no Hub Digital: '.(int) $tenant->hub_visits_count,
        ];

        if ($tenant->hasModule('invoicing')) {
            $month = [now()->startOfMonth(), now()->endOfMonth()];
            $overdue = $this->overdueInvoices('todos');
            $rows[] = 'Recebido este mês: '.$fmt(Invoice::query()->where('status', 'pago')->whereBetween('paid_at', $month)->sum('amount'));
            $rows[] = 'Recebido mês passado: '.$fmt(Invoice::query()->where('status', 'pago')->whereBetween('paid_at', [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()])->sum('amount'));
            $rows[] = 'A receber até o fim do mês (ainda não venceu): '.$fmt(Invoice::query()->where('status', 'pendente')->whereDate('due_date', '>=', today())->whereDate('due_date', '<=', now()->endOfMonth())->sum('amount'));
            $rows[] = 'Atrasado (todas as datas): '.$fmt($overdue->sum('amount')).' em '.$overdue->count().' cobrança(s) de '.$overdue->pluck('customer_id')->unique()->count().' cliente(s)';
            $rows[] = 'Cobranças em aberto no total: '.Invoice::query()->whereIn('status', ['pendente', 'atrasado'])->count();
        }
        if ($tenant->hasModule('scheduling')) {
            $rows[] = 'Agendamentos hoje: '.Appointment::query()->where('status', 'confirmed')->whereDate('starts_at', today())->count().' · amanhã: '.Appointment::query()->where('status', 'confirmed')->whereDate('starts_at', today()->addDay())->count();
            $rows[] = 'Serviços cadastrados: '.Service::query()->where('active', true)->count().' · profissionais ativos: '.Professional::query()->where('active', true)->count();
        }
        if ($tenant->hasModule('catalog')) {
            $rows[] = 'Pedidos pendentes (não entregues): '.Order::query()->whereIn('status', ['novo', 'preparando', 'pronto'])->count();
            $rows[] = 'Produtos ativos: '.Product::query()->where('active', true)->count().' · esgotados: '.Product::query()->where('active', true)->where('stock_quantity', '<=', 0)->count();
        }
        if ($tenant->hasModule('service_orders')) {
            $rows[] = 'Ordens de serviço abertas/em andamento: '.ServiceOrder::query()->whereIn('status', ['aberta', 'em_andamento'])->count();
            $rows[] = 'Orçamentos feitos: '.Quote::query()->count();
        }
        $rows[] = 'Módulos ligados: '.collect(['invoicing' => 'Cobranças', 'scheduling' => 'Agenda', 'catalog' => 'Catálogo', 'service_orders' => 'Ordens de serviço', 'contract' => 'Contratos'])->filter(fn ($l, $k) => $tenant->hasModule($k))->implode(', ');

        return '- '.implode("\n        - ", $rows);
    }

    private function newInvoiceReply(array $args): array
    {
        $amount = round((float) ($args['valor'] ?? 0), 2);

        if ($amount <= 0) {
            return ['role' => 'model', 'text' => 'Qual o valor da cobrança?'];
        }

        try {
            $due = Carbon::parse((string) ($args['vencimento'] ?? ''))->startOfDay();
        } catch (Throwable) {
            $due = null;
        }

        if (! $due || $due->lt(today())) {
            $due = today()->addDays(7);
        }

        return $this->customerActionReply('invoice', (string) ($args['cliente'] ?? ''), [
            'amount' => $amount,
            'due' => $due->toDateString(),
            'description' => mb_substr(trim((string) ($args['descricao'] ?? '')), 0, 200) ?: null,
            'billing' => ['boleto' => 'BOLETO', 'pix' => 'PIX'][$args['forma'] ?? ''] ?? 'UNDEFINED',
        ]);
    }

    public function confirmInvoice(int $index): void
    {
        $card = $this->pendingCard($index, 'invoice');
        $tenant = TenantContext::current();

        if (! $card || ! $card['selected'] || ! $tenant->hasModule('invoicing')) {
            return;
        }

        $customer = Customer::query()->find($card['selected']);

        if (! $customer) {
            return;
        }

        $invoice = Invoice::query()->create([
            'customer_id' => $customer->id,
            'amount' => $card['amount'],
            'description' => $card['description'],
            'due_date' => $card['due'],
            'status' => 'pendente',
        ]);

        $asaasOk = true;

        if ($tenant->hasAsaasConfigured()) {
            try {
                $invoice->update(AsaasClient::for($tenant)->createCharge($invoice, $card['billing']));
            } catch (Throwable $e) {
                Log::warning('Leo: falha ao criar cobrança no Asaas.', ['invoice_id' => $invoice->id, 'error' => $e->getMessage()]);
                $asaasOk = false;
            }
        }

        $this->messages[$index]['card']['done'] = 'created';
        $this->messages[] = ['role' => 'model', 'text' => 'Cobrança gerada!'.(! $tenant->hasAsaasConfigured() ? ' (Sem Asaas configurado: ela ficou só no sistema, sem boleto/PIX.)' : (! $asaasOk ? ' Mas o Asaas recusou o boleto/PIX — confira na ficha do cliente.' : ' O boleto/PIX já está no Asaas e na área do cliente.')),
            'card' => ['type' => 'link', 'label' => 'Abrir ficha do cliente', 'url' => route('admin.customers.show', $customer)]];
    }

    public function confirmResend(int $index): void
    {
        $card = $this->pendingCard($index, 'resend');
        $tenant = TenantContext::current();
        $customer = $card && $card['selected'] ? Customer::query()->find($card['selected']) : null;

        if (! $customer) {
            return;
        }

        $open = Invoice::query()->where('customer_id', $customer->id)->whereIn('status', ['pendente', 'atrasado'])->orderBy('due_date')->get();

        if ($open->isEmpty() || ! $customer->phone) {
            $this->messages[$index]['card']['done'] = 'cancelled';
            $this->messages[] = ['role' => 'model', 'text' => $open->isEmpty() ? 'Esse cliente não tem nenhuma cobrança em aberto.' : 'Esse cliente não tem telefone cadastrado.'];

            return;
        }

        $lines = $open->map(fn ($i) => '• R$ '.number_format((float) $i->amount, 2, ',', '.').' — vence '.$i->due_date->format('d/m/Y').': '.$i->paymentLinkUrl())->implode("\n");
        $message = 'Olá, '.strtok(trim($customer->name), ' ')."! Segue o link pra pagamento:\n{$lines}\n\n{$tenant->name}";

        SendWhatsAppMessage::dispatch($tenant, $customer->phone, $message);
        $this->messages[$index]['card']['done'] = 'sent';
        $this->messages[] = ['role' => 'model', 'text' => 'Mandei! O link de '.$open->count().' cobrança(s) já está indo pro WhatsApp do cliente.'];
    }

    public function confirmWhatsapp(int $index): void
    {
        $card = $this->pendingCard($index, 'whatsapp');
        $customer = $card && $card['selected'] ? Customer::query()->find($card['selected']) : null;

        if (! $customer || trim($card['message'] ?? '') === '') {
            return;
        }

        if (! $customer->phone) {
            $this->messages[] = ['role' => 'model', 'text' => 'Esse cliente não tem telefone cadastrado.'];

            return;
        }

        SendWhatsAppMessage::dispatch(TenantContext::current(), $customer->phone, $card['message']);
        $this->messages[$index]['card']['done'] = 'sent';
        $this->messages[] = ['role' => 'model', 'text' => 'Mensagem enviada!'];
    }

    private function newProductReply(array $args): array
    {
        $name = mb_substr(trim((string) ($args['nome'] ?? '')), 0, 255);

        if ($name === '') {
            return ['role' => 'model', 'text' => 'Qual o nome do produto?'];
        }

        return ['role' => 'model', 'text' => 'Confere o produto antes de eu cadastrar:', 'card' => ['type' => 'product', 'done' => null,
            'name' => $name,
            'price' => isset($args['preco']) && (float) $args['preco'] > 0 ? round((float) $args['preco'], 2) : null,
            'description' => mb_substr(trim((string) ($args['descricao'] ?? '')), 0, 1000) ?: null,
            'stock' => isset($args['estoque']) ? max(0, (int) $args['estoque']) : null,
        ]];
    }

    public function confirmProduct(int $index): void
    {
        $card = $this->pendingCard($index, 'product');

        if (! $card || ! TenantContext::current()->hasModule('catalog')) {
            return;
        }

        Product::query()->create([
            'name' => $card['name'],
            'price' => $card['price'] ?? 0,
            'hide_price' => $card['price'] === null,
            'description' => $card['description'],
            'stock_quantity' => $card['stock'],
            'active' => true,
            'position' => (int) Product::query()->max('position') + 1,
        ]);

        $this->messages[$index]['card']['done'] = 'created';
        $this->messages[] = ['role' => 'model', 'text' => 'Produto cadastrado e já aparecendo no catálogo! Foto você coloca na tela de produtos.', 'card' => ['type' => 'link', 'label' => 'Abrir Produtos', 'url' => route('admin.products.index')]];
    }

    private function newServiceReply(array $args): array
    {
        $name = mb_substr(trim((string) ($args['nome'] ?? '')), 0, 255);

        if ($name === '') {
            return ['role' => 'model', 'text' => 'Qual o nome do serviço?'];
        }

        return ['role' => 'model', 'text' => 'Confere o serviço antes de eu cadastrar:', 'card' => ['type' => 'service', 'done' => null,
            'name' => $name,
            'price' => isset($args['preco']) && (float) $args['preco'] > 0 ? round((float) $args['preco'], 2) : null,
            'duration' => max(5, min(600, (int) ($args['duracao_minutos'] ?? 60) ?: 60)),
            'description' => mb_substr(trim((string) ($args['descricao'] ?? '')), 0, 1000) ?: null,
        ]];
    }

    public function confirmService(int $index): void
    {
        $card = $this->pendingCard($index, 'service');

        if (! $card || ! TenantContext::current()->hasModule('scheduling')) {
            return;
        }

        Service::query()->create([
            'name' => $card['name'],
            'price' => $card['price'],
            'duration_minutes' => $card['duration'],
            'description' => $card['description'],
            'active' => true,
            'position' => (int) Service::query()->max('position') + 1,
        ]);

        $this->messages[$index]['card']['done'] = 'created';
        $this->messages[] = ['role' => 'model', 'text' => 'Serviço cadastrado! Ele já aparece na agenda do Hub.', 'card' => ['type' => 'link', 'label' => 'Abrir Serviços', 'url' => route('admin.services.index')]];
    }

    private function orderStatusReply(array $args): array
    {
        $order = Order::query()->with('customer')->find((int) ($args['numero'] ?? 0));
        $status = $args['status'] ?? null;

        if (! $order) {
            return ['role' => 'model', 'text' => 'Não achei o pedido #'.((int) ($args['numero'] ?? 0)).'. Confere o número?', 'card' => ['type' => 'link', 'label' => 'Abrir Pedidos', 'url' => route('admin.orders.index')]];
        }

        if (! in_array($status, ['novo', 'preparando', 'pronto', 'entregue', 'cancelado'], true) || $status === $order->status) {
            return ['role' => 'model', 'text' => 'O pedido #'.$order->id.' já está como “'.$order->status.'”.'];
        }

        return ['role' => 'model', 'text' => 'Confere antes de eu mudar:', 'card' => ['type' => 'order_status', 'order_id' => $order->id, 'status' => $status, 'done' => null]];
    }

    public function confirmOrderStatus(int $index): void
    {
        $card = $this->pendingCard($index, 'order_status');
        $order = $card ? Order::query()->with(['customer', 'items'])->find($card['order_id']) : null;

        if (! $order || ! TenantContext::current()->hasModule('catalog')) {
            return;
        }

        $previous = $order->status;

        // Mesmo comportamento da tela do pedido (Admin\Orders\Show::save).
        if ($card['status'] === 'cancelado' && $previous !== 'cancelado') {
            foreach ($order->items as $item) {
                if ($item->product_id) {
                    Product::query()->where('id', $item->product_id)->increment('stock_quantity', $item->quantity);
                }
            }
        }

        $order->update(['status' => $card['status']]);

        $phrase = Show::STATUS_MESSAGES[$card['status']] ?? null;
        if ($card['status'] === 'pronto' && $order->isDelivery()) {
            $phrase = 'Seu pedido está pronto e sai pra entrega em breve!';
        }
        if ($phrase && $order->customer?->phone) {
            SendWhatsAppMessage::dispatch(TenantContext::current(), $order->customer->phone, \App\Support\WhatsAppVoice::opening(TenantContext::current(), $order->customer->name)."\n\n".'Sobre o seu pedido #'.$order->id.': '.$phrase);
        }

        $this->messages[$index]['card']['done'] = 'updated';
        $this->messages[] = ['role' => 'model', 'text' => 'Pedido #'.$order->id.' atualizado!'.($phrase && $order->customer?->phone ? ' Avisei o cliente no WhatsApp.' : '')];
    }

    private function overviewReply(): array
    {
        $tenant = TenantContext::current();
        $fmt = fn ($v) => 'R$ '.number_format((float) $v, 2, ',', '.');

        $rows = array_values(array_filter([
            ['label' => 'Clientes', 'value' => (string) Customer::query()->count(), 'tone' => 'neutral'],
            ['label' => 'Visitas no Hub', 'value' => (string) $tenant->hub_visits_count, 'tone' => 'neutral'],
            $tenant->hasModule('scheduling') ? ['label' => 'Agenda hoje', 'value' => (string) Appointment::query()->where('status', 'confirmed')->whereDate('starts_at', today())->count(), 'tone' => 'neutral'] : null,
            $tenant->hasModule('catalog') ? ['label' => 'Pedidos pendentes', 'value' => (string) Order::query()->whereIn('status', ['novo', 'preparando', 'pronto'])->count(), 'tone' => 'neutral'] : null,
            $tenant->hasModule('service_orders') ? ['label' => 'OS abertas', 'value' => (string) ServiceOrder::query()->whereIn('status', ['aberta', 'em_andamento'])->count(), 'tone' => 'neutral'] : null,
            $tenant->hasModule('invoicing') ? ['label' => 'Recebido no mês', 'value' => $fmt(Invoice::query()->where('status', 'pago')->whereBetween('paid_at', [now()->startOfMonth(), now()->endOfMonth()])->sum('amount')), 'tone' => 'green'] : null,
            $tenant->hasModule('invoicing') ? ['label' => 'Atrasado', 'value' => $fmt($this->overdueInvoices('todos')->sum('amount')), 'tone' => 'red'] : null,
        ]));

        return ['role' => 'model', 'text' => 'Aqui está o panorama de hoje:', 'card' => ['type' => 'summary', 'rows' => $rows]];
    }

    // ------------------------------------------------------------------
    // Configuração da conta pelo Léo.
    // ------------------------------------------------------------------

    public function setupSteps(): array
    {
        return SetupProgress::steps(TenantContext::current());
    }

    private function setupReply(): array
    {
        $steps = $this->setupSteps();
        $missing = collect($steps)->where('done', false)->count();

        return ['role' => 'model', 'text' => $missing
            ? 'Sua conta está **'.(count($steps) - $missing).' de '.count($steps).'** configurada. Faltam '.$missing.' passo(s) — dá pra fazer quase tudo aqui comigo:'
            : 'Sua conta está **100% configurada**. Agora é só usar!', 'card' => ['type' => 'setup']];
    }

    /** Botão "Fazer agora" de um passo do progresso. */
    public function setupStep(string $key): void
    {
        if ($this->waiting) {
            return;
        }

        $label = collect($this->setupSteps())->firstWhere('key', $key)['label'] ?? null;

        if (! $label) {
            return;
        }

        $this->messages[] = ['role' => 'user', 'text' => $label];
        $this->messages[] = match ($key) {
            'whatsapp' => $this->whatsappSetupReply(),
            'asaas' => $this->asaasSetupReply(),
            'customer' => ['role' => 'model', 'text' => 'Bora! Preenche aqui que eu cadastro:', 'card' => ['type' => 'customer_form', 'done' => null]],
            default => ['role' => 'model', 'text' => 'Esse passo é feito numa tela própria:', 'card' => ['type' => 'link', 'label' => 'Abrir', 'url' => route(collect($this->setupSteps())->firstWhere('key', $key)['route'])]],
        };
    }

    private function whatsappSetupReply(): array
    {
        $this->refreshWhatsapp();

        if ($this->whatsappState === 'open') {
            return ['role' => 'model', 'text' => 'Seu WhatsApp **já está conectado**. Os lembretes e avisos saem por ele automaticamente.'];
        }

        return ['role' => 'model', 'text' => 'Vamos conectar! No celular da loja, abra o WhatsApp → **Aparelhos conectados** → **Conectar um aparelho**, e aponte pro QR code que vai aparecer aqui:', 'card' => ['type' => 'setup_whatsapp', 'done' => null]];
    }

    public function connectWhatsapp(EvolutionApiClient $client): void
    {
        $tenant = TenantContext::current();

        try {
            if ($this->whatsappState === null) {
                $client->createInstance($tenant);
            }
            $this->whatsappQr = $client->qrCode($tenant);
            $this->whatsappState = 'connecting';
        } catch (Throwable $e) {
            Log::warning('Leo: falha ao gerar QR do WhatsApp.', ['error' => $e->getMessage()]);
            $this->whatsappState = 'error';
        }
    }

    /** Chamado a cada poucos segundos enquanto o QR está na tela. */
    public function refreshWhatsapp(): void
    {
        $tenant = TenantContext::current();
        $client = app(EvolutionApiClient::class);

        try {
            $previous = $this->whatsappState;
            $this->whatsappState = $client->status($tenant)['state'] ?? null;
            $this->whatsappQr = $this->whatsappState === 'connecting' ? $client->qrCode($tenant) : null;

            Cache::forget(SetupProgress::whatsappCacheKey($tenant));

            if ($previous === 'connecting' && $this->whatsappState === 'open') {
                foreach ($this->messages as $i => $m) {
                    if (($m['card']['type'] ?? null) === 'setup_whatsapp' && empty($m['card']['done'])) {
                        $this->messages[$i]['card']['done'] = 'connected';
                    }
                }
                $this->messages[] = ['role' => 'model', 'text' => 'Pronto, **WhatsApp conectado**! A partir de agora os lembretes e avisos saem por ele.'];
            }
        } catch (Throwable) {
            $this->whatsappState = 'error';
        }
    }

    private function asaasSetupReply(): array
    {
        $tenant = TenantContext::current();

        return ['role' => 'model', 'text' => $tenant->hasAsaasConfigured()
            ? 'O Asaas **já está conectado**. Se quiser trocar a chave, é só colar a nova aqui:'
            : 'Vamos conectar o Asaas, é rapidinho. No Asaas, vá em **Integrações → Chaves de API**, gere uma chave e cole aqui embaixo:',
            'card' => ['type' => 'setup_asaas', 'done' => null, 'result' => null]];
    }

    public function saveAsaas(int $index): void
    {
        if (! $this->pendingCard($index, 'setup_asaas')) {
            return;
        }

        $this->validate([
            'asaasKey' => ['required', 'string', 'min:20', 'max:300'],
            'asaasEnvironment' => ['required', 'in:production,sandbox'],
        ], [], ['asaasKey' => 'chave de API']);

        $tenant = TenantContext::current();
        $tenant->update(['asaas_api_key' => trim($this->asaasKey), 'asaas_environment' => $this->asaasEnvironment]);

        if (! $tenant->asaas_webhook_token) {
            $tenant->update(['asaas_webhook_token' => Str::random(48)]);
        }

        $this->asaasKey = '';

        try {
            $result = AsaasClient::for($tenant->fresh())->testConnection();
        } catch (Throwable $e) {
            $result = ['ok' => false, 'message' => $e->getMessage()];
        }

        $this->messages[$index]['card']['result'] = ['ok' => (bool) $result['ok'], 'message' => (string) $result['message']];

        if ($result['ok']) {
            $this->messages[$index]['card']['done'] = 'saved';
            $this->messages[] = ['role' => 'model', 'text' => 'Chave salva e **conexão testada com sucesso**! Último passo: no Asaas, em **Integrações → Webhooks**, cadastre o endereço e o token abaixo. É isso que faz a cobrança ser marcada como paga sozinha.', 'card' => ['type' => 'asaas_webhook']];
        }
    }

    public function asaasWebhook(): array
    {
        $tenant = TenantContext::current();

        return ['url' => $tenant->publicUrl('webhooks.asaas'), 'token' => (string) $tenant->asaas_webhook_token];
    }

    // ------------------------------------------------------------------
    // Agenda, ordens de serviço, orçamentos, produtos e clientes.
    // ------------------------------------------------------------------

    private function newAppointmentReply(array $args): array
    {
        $serviceName = trim((string) ($args['servico'] ?? ''));
        $service = Service::query()->where('active', true)->where('name', 'like', "%{$serviceName}%")->orderBy('position')->first()
            ?? (Service::query()->where('active', true)->count() === 1 ? Service::query()->where('active', true)->first() : null);

        if (! $service) {
            $names = Service::query()->where('active', true)->orderBy('position')->pluck('name')->implode(', ');

            return ['role' => 'model', 'text' => 'Não achei o serviço “'.mb_strimwidth($serviceName, 0, 40, '…').'”.'.($names ? ' Os serviços cadastrados são: '.$names.'.' : ' Cadastre os serviços primeiro.')];
        }

        $profName = trim((string) ($args['profissional'] ?? ''));
        $professionals = Professional::query()->where('active', true)
            ->when($profName !== '', fn ($q) => $q->where('name', 'like', "%{$profName}%"))
            ->orderBy('position')->get();

        if ($professionals->isEmpty()) {
            return ['role' => 'model', 'text' => $profName !== '' ? 'Não achei o profissional “'.$profName.'”.' : 'Nenhum profissional ativo na agenda ainda.'];
        }

        try {
            $date = Carbon::parse((string) ($args['data'] ?? ''))->startOfDay();
        } catch (Throwable) {
            return ['role' => 'model', 'text' => 'Pra qual dia?'];
        }

        $wanted = null;
        if (preg_match('/^(\d{1,2})(?::|h)?(\d{2})?$/', trim((string) ($args['hora'] ?? '')), $m)) {
            $wanted = $date->copy()->setTime((int) $m[1], (int) ($m[2] ?? 0));
        }

        // Procura o horário pedido em cada profissional; se não couber, junta
        // as opções livres daquele dia pra o lojista escolher com um toque.
        $finder = app(AppointmentSlotFinder::class);
        $chosen = null;
        $options = [];
        foreach ($professionals as $prof) {
            $daySlots = $finder->availableSlots($prof, $service)[$date->toDateString()] ?? [];
            foreach ($daySlots as $slot) {
                if ($wanted && $slot['starts_at']->equalTo($wanted) && ! $chosen) {
                    $chosen = ['professional_id' => $prof->id, 'starts_at' => $slot['starts_at']->toIso8601String()];
                }
                if (count($options) < 8) {
                    $options[] = ['professional_id' => $prof->id, 'starts_at' => $slot['starts_at']->toIso8601String()];
                }
            }
        }

        if (! $chosen && ! $options) {
            return ['role' => 'model', 'text' => 'Não tem nenhum horário livre pra '.$service->name.' em '.$date->format('d/m').'. Quer tentar outro dia?'];
        }

        $reply = $this->customerActionReply('appointment', (string) ($args['cliente'] ?? ''), [
            'service_id' => $service->id,
            'slot' => $chosen,
            'options' => $chosen ? [] : $options,
        ]);

        if (! $chosen && isset($reply['card'])) {
            $reply['text'] = ($wanted ? 'O horário das '.$wanted->format('H:i').' não está livre. ' : '').'Esses são os horários livres em '.$date->format('d/m').' — toca no que preferir:';
        }

        return $reply;
    }

    public function chooseSlot(int $index, int $option): void
    {
        $card = $this->pendingCard($index, 'appointment');

        if ($card && isset($card['options'][$option])) {
            $this->messages[$index]['card']['slot'] = $card['options'][$option];
        }
    }

    public function confirmAppointment(int $index): void
    {
        $card = $this->pendingCard($index, 'appointment');
        $tenant = TenantContext::current();

        if (! $card || ! $card['selected'] || ! $card['slot'] || ! $tenant->hasModule('scheduling')) {
            return;
        }

        $customer = Customer::query()->find($card['selected']);
        $service = Service::query()->find($card['service_id']);
        $professional = Professional::query()->find($card['slot']['professional_id']);
        $start = Carbon::parse($card['slot']['starts_at']);
        $end = $start->copy()->addMinutes($service->duration_minutes);

        $taken = Appointment::query()->where('professional_id', $professional->id)->where('status', 'confirmed')
            ->where('starts_at', '<', $end)->where('ends_at', '>', $start)->exists();

        if ($taken) {
            $this->messages[] = ['role' => 'model', 'text' => 'Esse horário acabou de ser ocupado. Pede de novo que eu mostro outros.'];

            return;
        }

        Appointment::query()->create([
            'customer_id' => $customer->id, 'professional_id' => $professional->id, 'service_id' => $service->id,
            'starts_at' => $start, 'ends_at' => $end, 'status' => 'confirmed',
        ]);

        if ($customer->phone) {
            SendWhatsAppMessage::dispatch($tenant, $customer->phone, $tenant->renderAppointmentConfirmationMessage([
                'nome' => explode(' ', $customer->name)[0], 'servico' => $service->name, 'profissional' => $professional->name,
                'data' => $start->format('d/m'), 'hora' => $start->format('H:i'),
            ]));
        }

        $this->messages[$index]['card']['done'] = 'created';
        $this->messages[] = ['role' => 'model', 'text' => 'Agendado! **'.$start->locale('pt_BR')->isoFormat('ddd, D/MM [às] HH:mm').'** com '.$professional->name.'.'.($customer->phone ? ' O cliente recebe a confirmação no WhatsApp.' : ''),
            'card' => ['type' => 'link', 'label' => 'Ver agenda', 'url' => route('admin.appointments.index')]];
    }

    public function upcomingAppointments(int $customerId): Collection
    {
        return Appointment::query()->with(['service', 'professional'])->where('customer_id', $customerId)
            ->where('status', 'confirmed')->where('starts_at', '>=', now())->orderBy('starts_at')->limit(6)->get();
    }

    public function cancelAppointment(int $index, int $appointmentId): void
    {
        $card = $this->pendingCard($index, 'appointments_cancel');

        if (! $card || ! $card['selected']) {
            return;
        }

        $appointment = Appointment::query()->where('customer_id', $card['selected'])->where('status', 'confirmed')->find($appointmentId);

        if ($appointment) {
            $appointment->update(['status' => 'cancelled']);
            $this->messages[] = ['role' => 'model', 'text' => 'Cancelado o horário de **'.$appointment->starts_at->format('d/m \à\s H:i').'**.'];
        }
    }

    public function confirmServiceOrder(int $index): void
    {
        $card = $this->pendingCard($index, 'service_order');

        if (! $card || ! $card['selected'] || trim($card['description']) === '' || ! TenantContext::current()->hasModule('service_orders')) {
            return;
        }

        $order = ServiceOrder::query()->create([
            'customer_id' => $card['selected'], 'status' => 'aberta', 'description' => $card['description'], 'value' => $card['value'],
        ]);

        $this->messages[$index]['card']['done'] = 'created';
        $this->messages[] = ['role' => 'model', 'text' => 'Ordem de serviço **nº '.$order->id.'** aberta. O cliente já vê na área dele.', 'card' => ['type' => 'link', 'label' => 'Abrir a OS', 'url' => route('admin.service-orders.show', $order)]];
    }

    private function serviceOrderStatusReply(array $args): array
    {
        $order = ServiceOrder::query()->with('customer')->find((int) ($args['numero'] ?? 0));
        $status = $args['status'] ?? null;

        if (! $order) {
            return ['role' => 'model', 'text' => 'Não achei a ordem de serviço nº '.((int) ($args['numero'] ?? 0)).'.'];
        }
        if (! in_array($status, ['aberta', 'em_andamento', 'concluida', 'cancelada'], true) || $status === $order->status) {
            return ['role' => 'model', 'text' => 'A OS nº '.$order->id.' já está assim.'];
        }

        return ['role' => 'model', 'text' => 'Confere antes de eu mudar:', 'card' => ['type' => 'so_status', 'order_id' => $order->id, 'status' => $status, 'done' => null]];
    }

    public function confirmServiceOrderStatus(int $index): void
    {
        $card = $this->pendingCard($index, 'so_status');
        $order = $card ? ServiceOrder::query()->find($card['order_id']) : null;

        if (! $order) {
            return;
        }

        $order->update(['status' => $card['status'], 'completed_at' => $card['status'] === 'concluida' ? now() : $order->completed_at]);
        $this->messages[$index]['card']['done'] = 'updated';
        $this->messages[] = ['role' => 'model', 'text' => 'OS nº '.$order->id.' atualizada.'];
    }

    private function newQuoteReply(array $args): array
    {
        $items = collect((array) ($args['itens'] ?? []))
            ->map(fn ($i) => [
                'description' => mb_substr(trim((string) ($i['descricao'] ?? '')), 0, 255),
                'quantity' => max(1, (float) ($i['quantidade'] ?? 1)),
                'unit_price' => round(max(0, (float) ($i['valor_unitario'] ?? 0)), 2),
            ])
            ->filter(fn ($i) => $i['description'] !== '')
            ->take(30)->values()->all();

        $client = mb_substr(trim((string) ($args['cliente'] ?? '')), 0, 255);

        if ($client === '' || ! $items) {
            return ['role' => 'model', 'text' => 'Me diz pra quem é o orçamento e os itens com valor (ex: “2 splits 9000 a 1.299 e instalação 450”).'];
        }

        return ['role' => 'model', 'text' => 'Confere o orçamento:', 'card' => ['type' => 'quote', 'done' => null,
            'client' => $client,
            'location' => mb_substr(trim((string) ($args['local'] ?? '')), 0, 255) ?: null,
            'notes' => mb_substr(trim((string) ($args['observacoes'] ?? '')), 0, 1000) ?: null,
            'items' => $items,
        ]];
    }

    public function confirmQuote(int $index): void
    {
        $card = $this->pendingCard($index, 'quote');

        if (! $card || ! TenantContext::current()->hasModule('service_orders')) {
            return;
        }

        $quote = Quote::query()->create(['client_name' => $card['client'], 'client_location' => $card['location'], 'notes' => $card['notes']]);
        foreach ($card['items'] as $pos => $item) {
            QuoteItem::query()->create(['quote_id' => $quote->id, 'description' => $item['description'], 'quantity' => $item['quantity'], 'unit_price' => $item['unit_price'], 'position' => $pos]);
        }

        $this->messages[$index]['card']['done'] = 'created';
        $this->messages[] = ['role' => 'model', 'text' => 'Orçamento criado! Já dá pra baixar o PDF e mandar pro cliente.', 'card' => ['type' => 'link', 'label' => 'Abrir orçamento', 'url' => route('admin.quotes.show', $quote)]];
    }

    private function productUpdateReply(array $args): array
    {
        $search = trim((string) ($args['produto'] ?? ''));
        $product = Product::query()->where('name', 'like', "%{$search}%")->orderByDesc('active')->first();

        if (! $product) {
            return ['role' => 'model', 'text' => 'Não achei o produto “'.mb_strimwidth($search, 0, 40, '…').'”.'];
        }

        $changes = array_filter([
            'price' => isset($args['preco']) && (float) $args['preco'] > 0 ? round((float) $args['preco'], 2) : null,
            'stock_quantity' => isset($args['estoque']) ? max(0, (int) $args['estoque']) : null,
            'active' => isset($args['ativo']) ? (bool) $args['ativo'] : null,
        ], fn ($v) => $v !== null);

        if (! $changes) {
            return ['role' => 'model', 'text' => 'O que você quer mudar no '.$product->name.'? Preço, estoque ou mostrar/esconder no catálogo?'];
        }

        return ['role' => 'model', 'text' => 'Confere a alteração:', 'card' => ['type' => 'product_update', 'product_id' => $product->id, 'changes' => $changes, 'done' => null]];
    }

    public function confirmProductUpdate(int $index): void
    {
        $card = $this->pendingCard($index, 'product_update');
        $product = $card ? Product::query()->find($card['product_id']) : null;

        if (! $product) {
            return;
        }

        $product->update($card['changes']);
        $this->messages[$index]['card']['done'] = 'updated';
        $this->messages[] = ['role' => 'model', 'text' => 'Produto atualizado. O catálogo já mostra a mudança.'];
    }

    public function confirmCustomerUpdate(int $index): void
    {
        $card = $this->pendingCard($index, 'customer_update');
        $customer = $card && $card['selected'] ? Customer::query()->find($card['selected']) : null;

        if (! $customer || empty($card['changes'])) {
            return;
        }

        $customer->update($card['changes']);
        $this->messages[$index]['card']['done'] = 'updated';
        $this->messages[] = ['role' => 'model', 'text' => 'Cliente atualizado.', 'card' => ['type' => 'link', 'label' => 'Abrir ficha', 'url' => route('admin.customers.show', $customer)]];
    }

    public function dismiss(int $index): void
    {
        if (isset($this->messages[$index]['card']) && empty($this->messages[$index]['card']['done'])) {
            $this->messages[$index]['card']['done'] = 'cancelled';
        }
    }

    public function currentHubColors(): array
    {
        $settings = HubModuleSetting::query()->first();

        return ['background' => $settings->background_color ?? '#0a0a0b', 'button' => $settings->button_color ?? '#f5f5f5'];
    }

    public function format(string $text): string
    {
        $html = e(trim(\App\Support\ChatText::polish($text)));
        $html = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $html);

        return nl2br(preg_replace('/^\s*[-*]\s+/m', '• ', $html));
    }

    /** @return array<string, string> */
    public function shortcuts(): array
    {
        return array_filter($this->availableFunctionNames());
    }

    public function render()
    {
        return view('livewire.admin.leo', ['tenant' => TenantContext::current()]);
    }
}
