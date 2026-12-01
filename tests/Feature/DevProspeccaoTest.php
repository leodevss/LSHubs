<?php

namespace Tests\Feature;

use App\Livewire\Dev\Prospeccao\Dashboard;
use App\Livewire\Dev\Prospeccao\Fila;
use App\Livewire\Dev\Prospeccao\Pipeline;
use App\Livewire\Dev\Prospeccao\Prospects\Buscar;
use App\Livewire\Dev\Prospeccao\Prospects\Create as ProspectsCreate;
use App\Livewire\Dev\Prospeccao\Prospects\Importar;
use App\Livewire\Dev\Prospeccao\Prospects\Index as ProspectsIndex;
use App\Livewire\Dev\Prospeccao\Prospects\Show;
use App\Livewire\Dev\Prospeccao\Templates\Create as TemplatesCreate;
use App\Livewire\Dev\Prospeccao\Templates\Edit as TemplatesEdit;
use App\Livewire\Dev\Prospeccao\Templates\Index as TemplatesIndex;
use App\Models\MessageTemplate;
use App\Models\Prospect;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class DevProspeccaoTest extends TestCase
{
    use RefreshDatabase;

    private function prospect(array $overrides = []): Prospect
    {
        // ->fresh() so DB-only defaults (usa_linktree) are populated on the
        // in-memory model, matching what route model binding would return.
        return Prospect::create(array_merge([
            'nome_negocio' => 'Salão Teste',
            'segmento' => 'salao',
            'cidade' => 'São Paulo',
            'telefone_whatsapp' => '11987654321',
            'instagram_handle' => 'salaoteste',
            'gancho' => 'perfil bonito mas sem link na bio',
            'status' => 'novo',
            'temperatura' => 'frio',
        ], $overrides))->fresh();
    }

    public function test_dashboard_renders_with_counters_and_chart(): void
    {
        $dev = User::factory()->dev()->create();
        $prospect = $this->prospect();
        $prospect->marcarComoAbordado('Oi, tudo bem?');

        $html = Livewire::actingAs($dev, 'dev')->test(Dashboard::class)->html();

        $this->assertStringContainsString('Abordagens hoje', $html);
        $this->assertStringContainsString('meta 4', $html);
    }

    public function test_dashboard_shows_a_count_per_status(): void
    {
        $dev = User::factory()->dev()->create();
        $this->prospect(['nome_negocio' => 'A', 'status' => 'novo']);
        $this->prospect(['nome_negocio' => 'B', 'status' => 'recusou']);
        $this->prospect(['nome_negocio' => 'C', 'status' => 'recusou']);

        $html = Livewire::actingAs($dev, 'dev')->test(Dashboard::class)->html();

        $this->assertStringContainsString('Prospects por status', $html);
        $this->assertStringContainsString('3 no total', $html);
        $this->assertStringContainsString('Recusou', $html);
    }

    public function test_dashboard_status_card_links_to_a_pre_filtered_prospects_list(): void
    {
        $dev = User::factory()->dev()->create();
        $this->prospect(['nome_negocio' => 'Recusado Aqui', 'status' => 'recusou']);
        $this->prospect(['nome_negocio' => 'Novo Aqui', 'status' => 'novo']);

        $html = Livewire::withQueryParams(['status' => 'recusou'])
            ->actingAs($dev, 'dev')
            ->test(ProspectsIndex::class)
            ->html();

        $this->assertStringContainsString('Recusado Aqui', $html);
        $this->assertStringNotContainsString('Novo Aqui', $html);
    }

    public function test_fila_lists_novos_and_vencidos_and_marks_abordado(): void
    {
        $dev = User::factory()->dev()->create();
        $novo = $this->prospect(['nome_negocio' => 'Barbearia Nova']);
        $vencido = $this->prospect([
            'nome_negocio' => 'Pet Vencido',
            'status' => 'abordado',
            'data_proximo_followup' => now()->subDay()->toDateString(),
        ]);

        $component = Livewire::actingAs($dev, 'dev')->test(Fila::class);

        $this->assertStringContainsString('Barbearia Nova', $component->html());
        $this->assertStringContainsString('Pet Vencido', $component->html());

        $component->set("mensagens.{$novo->id}", 'Oi! Vi seu perfil...')
            ->call('marcarAbordado', $novo->id);

        $novo->refresh();
        $this->assertSame('abordado', $novo->status);
        $this->assertSame(1, $novo->interacoes()->count());
        $this->assertNotNull($novo->data_proximo_followup);
    }

    public function test_fila_filters_by_cidade(): void
    {
        $dev = User::factory()->dev()->create();
        $this->prospect(['nome_negocio' => 'Pet Brusque', 'cidade' => 'Brusque']);
        $this->prospect(['nome_negocio' => 'Pet Tijucas', 'cidade' => 'Tijucas']);

        $component = Livewire::actingAs($dev, 'dev')->test(Fila::class);

        $this->assertStringContainsString('Pet Brusque', $component->html());
        $this->assertStringContainsString('Pet Tijucas', $component->html());

        $component->set('cidade', 'Brusque');

        $this->assertStringContainsString('Pet Brusque', $component->html());
        $this->assertStringNotContainsString('Pet Tijucas', $component->html());
    }

    public function test_fila_shows_a_step_sequence_when_the_segmento_has_more_than_one_abordagem_template(): void
    {
        $dev = User::factory()->dev()->create();
        $prospect = $this->prospect(['segmento' => 'pet', 'status' => 'novo']);
        $passo1 = MessageTemplate::create(['titulo' => 'Pergunta abridora', 'tipo' => 'abordagem', 'segmento' => 'pet', 'ordem' => 1, 'corpo' => 'Oi {{nome}}, como funciona aí?']);
        $passo2 = MessageTemplate::create(['titulo' => 'Pitch', 'tipo' => 'abordagem', 'segmento' => 'pet', 'ordem' => 2, 'corpo' => 'Monto um link pra vocês.']);

        $component = Livewire::actingAs($dev, 'dev')->test(Fila::class);

        $html = $component->html();
        $this->assertStringContainsString('Sequência de abordagem', $html);
        $this->assertStringContainsString('1. Pergunta abridora', $html);
        $this->assertStringContainsString('2. Pitch', $html);

        $component->call('usarPasso', $prospect->id, $passo1->id);
        $this->assertSame('Oi '.$prospect->nome_negocio.', como funciona aí?', $component->get("mensagens.{$prospect->id}"));
    }

    public function test_fila_falls_back_to_the_plain_template_dropdown_when_only_one_abordagem_template_exists(): void
    {
        $dev = User::factory()->dev()->create();
        $this->prospect(['segmento' => 'salao', 'status' => 'novo']);
        MessageTemplate::create(['titulo' => 'Abordagem - Salão', 'tipo' => 'abordagem', 'segmento' => 'salao', 'corpo' => 'Oi!']);

        $html = Livewire::actingAs($dev, 'dev')->test(Fila::class)->html();

        $this->assertStringContainsString('Usar template...', $html);
        $this->assertStringNotContainsString('Sequência de abordagem', $html);
    }

    public function test_prospects_index_filters_by_status_and_search(): void
    {
        $dev = User::factory()->dev()->create();
        $this->prospect(['nome_negocio' => 'Oficina do João', 'status' => 'novo']);
        $this->prospect(['nome_negocio' => 'Clínica da Ana', 'status' => 'fechado']);

        $component = Livewire::actingAs($dev, 'dev')->test(ProspectsIndex::class);
        $this->assertStringContainsString('Oficina do João', $component->html());
        $this->assertStringContainsString('Clínica da Ana', $component->html());

        $component->set('busca', 'João');
        $this->assertStringContainsString('Oficina do João', $component->html());
        $this->assertStringNotContainsString('Clínica da Ana', $component->html());
    }

    public function test_prospects_create_saves_new_prospect(): void
    {
        $dev = User::factory()->dev()->create();

        Livewire::actingAs($dev, 'dev')->test(ProspectsCreate::class)
            ->set('nomeNegocio', 'Refrigeração Central')
            ->set('segmento', 'refrigeracao')
            ->set('cidade', 'Campinas')
            ->call('save');

        $this->assertDatabaseHas('prospects', [
            'nome_negocio' => 'Refrigeração Central',
            'segmento' => 'refrigeracao',
            'status' => 'novo',
        ]);
    }

    public function test_show_updates_status_and_bumps_temperatura_and_clears_followup(): void
    {
        $dev = User::factory()->dev()->create();
        $prospect = $this->prospect(['status' => 'abordado', 'temperatura' => 'frio']);

        $component = Livewire::actingAs($dev, 'dev')->test(Show::class, ['prospect' => $prospect]);
        $component->set('novoStatus', 'respondeu')->call('salvarStatus');

        $prospect->refresh();
        $this->assertSame('respondeu', $prospect->status);
        $this->assertSame('morno', $prospect->temperatura);

        $component->set('novoStatus', 'fechado')->call('salvarStatus');
        $prospect->refresh();
        $this->assertSame('fechado', $prospect->status);
        $this->assertNull($prospect->data_proximo_followup);
    }

    public function test_show_registers_interacao_and_updates_ultimo_contato(): void
    {
        $dev = User::factory()->dev()->create();
        $prospect = $this->prospect();

        Livewire::actingAs($dev, 'dev')->test(Show::class, ['prospect' => $prospect])
            ->set('novaInteracaoCanal', 'telefone')
            ->set('novaInteracaoDirecao', 'recebida')
            ->set('novaInteracaoConteudo', 'Ligou perguntando o preço')
            ->call('registrarInteracao');

        $this->assertDatabaseHas('interacoes', [
            'prospect_id' => $prospect->id,
            'canal' => 'telefone',
            'direcao' => 'recebida',
        ]);
        $this->assertSame(now()->toDateString(), $prospect->refresh()->data_ultimo_contato->toDateString());
    }

    public function test_show_deletes_the_prospect_and_its_interacoes_then_redirects(): void
    {
        $dev = User::factory()->dev()->create();
        $prospect = $this->prospect();
        $prospect->interacoes()->create(['canal' => 'whatsapp', 'direcao' => 'enviada', 'data' => now()]);

        Livewire::actingAs($dev, 'dev')->test(Show::class, ['prospect' => $prospect])
            ->call('excluir')
            ->assertRedirect(route('dev.prospeccao.prospects.index'));

        $this->assertDatabaseMissing('prospects', ['id' => $prospect->id]);
        $this->assertDatabaseMissing('interacoes', ['prospect_id' => $prospect->id]);
    }

    public function test_importar_creates_prospects_from_csv(): void
    {
        $dev = User::factory()->dev()->create();

        $csv = "nome,telefone,instagram,cidade,segmento\n"
            ."Barbearia CSV,11999998888,barbeariacsv,Santos,barbearia\n"
            .",11900000000,semnome,Santos,barbearia\n";

        $file = UploadedFile::fake()->createWithContent('prospects.csv', $csv);

        Livewire::actingAs($dev, 'dev')->test(Importar::class)
            ->set('arquivo', $file)
            ->call('importar')
            ->assertSet('importados', 1)
            ->assertSet('ignorados', 1);

        $this->assertDatabaseHas('prospects', ['nome_negocio' => 'Barbearia CSV', 'segmento' => 'barbearia']);
    }

    public function test_templates_crud_and_variable_rendering(): void
    {
        $dev = User::factory()->dev()->create();
        $prospect = $this->prospect(['nome_negocio' => 'Pet Amigo', 'gancho' => 'sem link na bio', 'cidade' => 'Recife']);

        Livewire::actingAs($dev, 'dev')->test(TemplatesCreate::class)
            ->set('titulo', 'Abordagem padrão')
            ->set('corpo', 'Oi {{nome}}! Vi que {{gancho}} (moro perto de {{cidade}}).')
            ->call('save');

        $template = MessageTemplate::firstWhere('titulo', 'Abordagem padrão');
        $this->assertNotNull($template);
        $this->assertSame(1, $template->ordem);
        $this->assertSame(
            'Oi Pet Amigo! Vi que sem link na bio (moro perto de Recife).',
            $template->renderPara($prospect)
        );

        Livewire::actingAs($dev, 'dev')->test(TemplatesEdit::class, ['template' => $template])
            ->set('titulo', 'Abordagem padrão v2')
            ->set('ordem', 2)
            ->call('save');
        $this->assertSame('Abordagem padrão v2', $template->refresh()->titulo);
        $this->assertSame(2, $template->ordem);

        $html = Livewire::actingAs($dev, 'dev')->test(TemplatesIndex::class)->html();
        $this->assertStringContainsString('Abordagem padrão v2', $html);
    }

    public function test_buscar_shows_error_when_api_key_is_missing(): void
    {
        config(['prospeccao.google_places_api_key' => null]);
        $dev = User::factory()->dev()->create();

        $component = Livewire::actingAs($dev, 'dev')->test(Buscar::class)
            ->set('cidade', 'Campinas')
            ->call('buscar');

        $this->assertStringContainsString('GOOGLE_PLACES_API_KEY', $component->get('erro'));
        $this->assertSame([], $component->get('resultados'));
    }

    public function test_buscar_lists_results_and_imports_a_place_as_prospect(): void
    {
        config(['prospeccao.google_places_api_key' => 'fake-key']);
        $dev = User::factory()->dev()->create();

        Http::fake([
            'places.googleapis.com/*' => Http::response([
                'places' => [
                    [
                        'id' => 'place-1',
                        'displayName' => ['text' => 'Barbearia do Zé'],
                        'formattedAddress' => 'Rua Um, 123, Campinas',
                        'internationalPhoneNumber' => '+55 19 99888-7766',
                        'websiteUri' => 'https://barbeariadoze.com.br',
                    ],
                ],
            ], 200),
        ]);

        $component = Livewire::actingAs($dev, 'dev')->test(Buscar::class)
            ->set('segmento', 'barbearia')
            ->set('cidade', 'Campinas')
            ->call('buscar');

        $this->assertNull($component->get('erro'));
        $this->assertStringContainsString('Barbearia do Zé', $component->html());

        $component->call('importar', 'place-1');

        $this->assertDatabaseHas('prospects', [
            'nome_negocio' => 'Barbearia do Zé',
            'segmento' => 'barbearia',
            'cidade' => 'Campinas',
            'telefone_whatsapp' => '19998887766',
            'status' => 'novo',
        ]);

        // Importar de novo o mesmo lugar não deve duplicar -- o resultado já
        // fica marcado como "já cadastrado" depois da primeira importação.
        $component->call('importar', 'place-1');
        $this->assertSame(1, Prospect::where('nome_negocio', 'Barbearia do Zé')->count());
    }

    public function test_pipeline_groups_prospects_by_status_and_moves_between_columns(): void
    {
        $dev = User::factory()->dev()->create();
        $novo = $this->prospect(['nome_negocio' => 'Salão Kanban', 'status' => 'novo', 'temperatura' => 'frio']);

        $html = Livewire::actingAs($dev, 'dev')->test(Pipeline::class)->html();
        $this->assertStringContainsString('Salão Kanban', $html);

        Livewire::actingAs($dev, 'dev')->test(Pipeline::class)
            ->call('mover', $novo->id, 'interessado');

        $novo->refresh();
        // Mover no funil passa pelas mesmas regras de negócio da ficha --
        // "interessado" sobe a temperatura um nível.
        $this->assertSame('interessado', $novo->status);
        $this->assertSame('morno', $novo->temperatura);
    }

    public function test_pipeline_moving_to_abordado_logs_an_interacao_like_the_fila_button_does(): void
    {
        // Bug real: mover pro status "abordado" pelo Funil (ou pela Ficha)
        // não batia uma Interacao, então "abordagens hoje" no Dashboard
        // ficava invisível pra quem não passasse pelo botão da Fila.
        $dev = User::factory()->dev()->create();
        $novo = $this->prospect(['status' => 'novo']);

        Livewire::actingAs($dev, 'dev')->test(Pipeline::class)
            ->call('mover', $novo->id, 'abordado');

        $novo->refresh();
        $this->assertSame('abordado', $novo->status);
        $this->assertSame(1, $novo->interacoes()->count());
        $this->assertNotNull($novo->data_proximo_followup);

        // Mover de novo pro mesmo "abordado" não deve duplicar a interação.
        Livewire::actingAs($dev, 'dev')->test(Pipeline::class)
            ->call('mover', $novo->id, 'abordado');
        $this->assertSame(1, $novo->interacoes()->count());
    }

    public function test_marking_a_novo_prospect_as_recusou_or_sem_resposta_also_logs_an_interacao(): void
    {
        // Bug real: o atalho de descarte rápido da Fila ("Recusou" /
        // "Não respondeu" direto num prospect novo, sem passar por
        // "Abordado") não batia interação nenhuma -- então quem abordava
        // 15 pessoas e já sabia na hora que 7 iam recusar via esses botões
        // via o Dashboard mostrar só 8 abordagens.
        $recusou = $this->prospect(['status' => 'novo']);
        $recusou->atualizarStatus('recusou');

        $this->assertSame('recusou', $recusou->status);
        $this->assertSame(1, $recusou->interacoes()->count());
        $this->assertSame('enviada', $recusou->interacoes()->first()->direcao);
        $this->assertNotNull($recusou->refresh()->data_ultimo_contato);

        $semResposta = $this->prospect(['status' => 'novo']);
        $semResposta->atualizarStatus('sem_resposta');
        $this->assertSame(1, $semResposta->interacoes()->count());

        // Já vindo de um status diferente de "novo" não deve duplicar.
        $recusou->atualizarStatus('interessado');
        $this->assertSame(1, $recusou->interacoes()->count());
    }

    public function test_pipeline_ignores_an_invalid_status(): void
    {
        $dev = User::factory()->dev()->create();
        $prospect = $this->prospect(['status' => 'novo']);

        Livewire::actingAs($dev, 'dev')->test(Pipeline::class)
            ->call('mover', $prospect->id, 'status-que-nao-existe');

        $this->assertSame('novo', $prospect->fresh()->status);
    }

    public function test_message_template_gancho_conditional_blocks_avoid_a_broken_sentence(): void
    {
        // Bug real: @{{gancho}} sozinho virava "Reparei que ." (frase
        // quebrada) quando o prospect não tinha gancho cadastrado -- os
        // blocos condicionais resolvem isso com uma frase alternativa.
        $template = MessageTemplate::create([
            'titulo' => 'Com condicional',
            'tipo' => 'abordagem',
            'corpo' => 'Oi {{nome}}! {{#gancho}}Reparei que {{gancho}}. {{/gancho}}{{^gancho}}Vi o perfil de vocês. {{/gancho}}Podemos conversar?',
        ]);

        $comGancho = $this->prospect(['nome_negocio' => 'Salão A', 'gancho' => 'não tem link na bio']);
        $this->assertSame(
            'Oi Salão A! Reparei que não tem link na bio. Podemos conversar?',
            $template->renderPara($comGancho)
        );

        $semGancho = $this->prospect(['nome_negocio' => 'Salão B', 'gancho' => null]);
        $this->assertSame(
            'Oi Salão B! Vi o perfil de vocês. Podemos conversar?',
            $template->renderPara($semGancho)
        );
    }

    public function test_saudacao_placeholder_matches_the_hour_in_brazil_time_not_server_utc_time(): void
    {
        // Bug real: o servidor roda em UTC (3h à frente de Brasília) -- sem
        // converter, "boa tarde" às 14h em SP (17h UTC) viraria "boa noite".
        $template = MessageTemplate::create([
            'titulo' => 'Com saudação',
            'tipo' => 'abordagem',
            'corpo' => '{{saudacao}}! Tudo bem?',
        ]);
        $prospect = $this->prospect();

        Carbon::setTestNow(Carbon::parse('2026-09-22 14:00:00', 'America/Sao_Paulo'));
        $this->assertSame('Boa tarde! Tudo bem?', $template->renderPara($prospect));

        Carbon::setTestNow(Carbon::parse('2026-09-22 08:00:00', 'America/Sao_Paulo'));
        $this->assertSame('Bom dia! Tudo bem?', $template->renderPara($prospect));

        Carbon::setTestNow(Carbon::parse('2026-09-22 20:00:00', 'America/Sao_Paulo'));
        $this->assertSame('Boa noite! Tudo bem?', $template->renderPara($prospect));

        Carbon::setTestNow();
    }

    public function test_message_template_tipos_split_abordagem_and_objecao(): void
    {
        $dev = User::factory()->dev()->create();
        MessageTemplate::create(['titulo' => 'Abertura X', 'tipo' => 'abordagem', 'corpo' => 'Oi {{nome}}!']);
        MessageTemplate::create(['titulo' => 'Objeção Y', 'tipo' => 'objecao', 'corpo' => 'Entendo sua dúvida.']);

        $abordagem = Livewire::actingAs($dev, 'dev')->test(TemplatesIndex::class);
        $abordagem->assertSee('Abertura X')->assertDontSee('Objeção Y');

        $objecao = Livewire::actingAs($dev, 'dev')->test(TemplatesIndex::class)
            ->set('tipo', 'objecao');
        $objecao->assertSee('Objeção Y')->assertDontSee('Abertura X');
    }

    public function test_templates_create_defaults_tipo_from_query_string(): void
    {
        $dev = User::factory()->dev()->create();
        $host = config('ardesk.dev_subdomain').'.'.config('ardesk.base_domain');

        $response = $this->actingAs($dev, 'dev')->get("http://{$host}/prospeccao/templates/novo?tipo=objecao");

        $response->assertOk();
        // Livewire embeds the component's initial state as JSON in wire:snapshot.
        $this->assertStringContainsString('&quot;tipo&quot;:&quot;objecao&quot;', $response->getContent());
    }

    public function test_roteiro_presencial_page_renders_and_is_linked_from_the_sidebar(): void
    {
        $dev = User::factory()->dev()->create();
        $host = config('ardesk.dev_subdomain').'.'.config('ardesk.base_domain');

        $response = $this->actingAs($dev, 'dev')->get("http://{$host}/prospeccao/roteiro");

        $response->assertOk();
        $response->assertSeeText('Roteiro de venda presencial');
        $response->assertSeeText('Achou caro');

        // O link no menu lateral só aparece se a rota/label baterem certo.
        $response->assertSeeText('Roteiro presencial');
    }

    public function test_fila_do_dia_count_matches_what_the_fila_screen_shows(): void
    {
        $this->prospect(['nome_negocio' => 'Novo 1', 'status' => 'novo']);
        $this->prospect(['nome_negocio' => 'Novo 2', 'status' => 'novo']);
        $this->prospect([
            'nome_negocio' => 'Vencido 1',
            'status' => 'abordado',
            'data_proximo_followup' => now()->subDay()->toDateString(),
        ]);
        // Fechado com follow-up vencido não deveria contar (regra da Fila).
        $this->prospect([
            'nome_negocio' => 'Fechado vencido',
            'status' => 'fechado',
            'data_proximo_followup' => now()->subDay()->toDateString(),
        ]);

        $this->assertSame(3, Prospect::filaDoDiaCount());
    }

    public function test_using_a_suggested_gancho_from_the_fila_saves_it_and_re_renders_the_selected_template(): void
    {
        $dev = User::factory()->dev()->create();
        $prospect = $this->prospect(['gancho' => null]);
        MessageTemplate::create([
            'titulo' => 'Abordagem X', 'tipo' => 'abordagem',
            'corpo' => 'Oi {{nome}}! {{#gancho}}Reparei que {{gancho}}.{{/gancho}}{{^gancho}}Vi o perfil.{{/gancho}}',
        ]);

        $sugestao = Prospect::sugestoesGancho()[0];

        $component = Livewire::actingAs($dev, 'dev')->test(Fila::class)
            ->assertSee($sugestao)
            ->set("templateEscolhido.{$prospect->id}", MessageTemplate::firstWhere('titulo', 'Abordagem X')->id)
            ->call('usarSugestaoGancho', $prospect->id, $sugestao);

        $this->assertSame($sugestao, $prospect->fresh()->gancho);
        $this->assertSame("Oi {$prospect->nome_negocio}! Reparei que {$sugestao}.", $component->get("mensagens.{$prospect->id}"));

        // Depois de ter gancho, os botões de sugestão não aparecem mais.
        $component->assertDontSee('Sem gancho ainda');
    }

    public function test_using_an_unknown_gancho_suggestion_is_ignored(): void
    {
        $dev = User::factory()->dev()->create();
        $prospect = $this->prospect(['gancho' => null]);

        Livewire::actingAs($dev, 'dev')->test(Fila::class)
            ->call('usarSugestaoGancho', $prospect->id, 'gancho que não existe na lista');

        $this->assertNull($prospect->fresh()->gancho);
    }

    public function test_marking_sem_resposta_from_the_fila_clears_followup_and_stops_it_from_coming_back(): void
    {
        // Bug real: "sem_resposta" não estava entre os status que limpam o
        // follow-up, então um prospect que nunca respondia reaparecia na
        // Fila pra sempre, a cada 3 dias, sem jeito de sair do ciclo.
        $dev = User::factory()->dev()->create();
        $prospect = $this->prospect([
            'status' => 'abordado',
            'data_proximo_followup' => now()->subDay()->toDateString(),
        ]);

        Livewire::actingAs($dev, 'dev')->test(Fila::class)
            ->call('marcarSemResposta', $prospect->id);

        $prospect->refresh();
        $this->assertSame('sem_resposta', $prospect->status);
        $this->assertNull($prospect->data_proximo_followup);

        // Some da fila (contagem e listagem) mesmo que alguém tente forçar
        // uma data de follow-up vencida de novo nele.
        $prospect->update(['data_proximo_followup' => now()->subDay()->toDateString()]);
        $this->assertSame(0, Prospect::filaDoDiaCount());
        $this->assertStringNotContainsString(
            $prospect->nome_negocio,
            Livewire::actingAs($dev, 'dev')->test(Fila::class)->html()
        );
    }

    public function test_marking_recusou_from_the_fila_clears_followup_and_removes_it_from_the_queue(): void
    {
        $dev = User::factory()->dev()->create();
        $prospect = $this->prospect([
            'nome_negocio' => 'Não Quer Mais',
            'status' => 'abordado',
            'data_proximo_followup' => now()->subDay()->toDateString(),
        ]);

        $component = Livewire::actingAs($dev, 'dev')->test(Fila::class);
        $this->assertStringContainsString('Não Quer Mais', $component->html());

        $component->call('marcarRecusou', $prospect->id);

        $prospect->refresh();
        $this->assertSame('recusou', $prospect->status);
        $this->assertNull($prospect->data_proximo_followup);
        $this->assertStringNotContainsString(
            'Não Quer Mais',
            Livewire::actingAs($dev, 'dev')->test(Fila::class)->html()
        );
    }
}
