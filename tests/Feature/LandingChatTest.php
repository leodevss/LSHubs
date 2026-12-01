<?php

namespace Tests\Feature;

use App\Livewire\Public\LandingChat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class LandingChatTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['assistente.gemini.key' => 'test-key']);
        Cache::flush();
    }

    private function fakeGemini(string $text, int $status = 200): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response(
                $status === 200
                    ? ['candidates' => [['content' => ['parts' => [['text' => $text]]], 'finishReason' => 'STOP']]]
                    : ['error' => ['message' => 'quota']],
                $status,
            ),
        ]);
    }

    public function test_landing_page_embeds_the_chat(): void
    {
        $host = config('ardesk.base_domain');

        $this->get("http://{$host}/")
            ->assertOk()
            ->assertSee('basta pedir para a IA que ela resolve tudo.')
            ->assertSeeLivewire(LandingChat::class);
    }

    public function test_question_gets_answer_with_screen_and_signup_action(): void
    {
        $this->fakeGemini("Na clínica o paciente **marca sozinho** pelo link.\n[[tela:agendamento]] [[cadastro]]");

        $component = Livewire::test(LandingChat::class, ['demoUrl' => 'https://schappo.example/'])
            ->set('input', 'Como ajuda minha clínica?')
            ->call('send')
            ->assertSee('Como ajuda minha clínica?')
            ->assertSet('waiting', true)
            ->call('reply')
            ->assertSet('waiting', false)
            ->assertSeeHtml('<strong>marca sozinho</strong>')
            ->assertSee('Testar grátis por 14 dias')
            // Sem print em public/img/demo ainda -> cai pro cliente real ao vivo.
            ->assertSee('Ver um cliente real ao vivo')
            ->assertDontSee('[[tela:agendamento]]');

        Http::assertSent(function ($request) {
            $body = $request->data();

            return $request->hasHeader('x-goog-api-key', 'test-key')
                && $body['contents'][0]['role'] === 'user'
                && str_contains($body['systemInstruction']['parts'][0]['text'], 'R$ '.number_format(config('modules.base_price'), 2, ',', '.'));
        });

        $this->assertCount(2, $component->get('messages'));
    }

    public function test_model_output_is_escaped_and_unknown_tags_are_dropped(): void
    {
        $this->fakeGemini('<script>alert(1)</script> oi [[tela:../../etc/passwd]] [[algo]]');

        Livewire::test(LandingChat::class)
            ->set('input', 'oi')
            ->call('send')
            ->call('reply')
            ->assertDontSeeHtml('<script>alert(1)</script>')
            ->assertSee('<script>alert(1)</script>') // visível como texto, escapado
            ->assertDontSee('[[algo]]');
    }

    public function test_reply_without_pending_question_does_not_call_the_api(): void
    {
        Http::fake();

        Livewire::test(LandingChat::class)->call('reply');

        Http::assertNothingSent();
    }

    public function test_quota_error_falls_back_to_whatsapp_and_blocks_rest_of_day(): void
    {
        $this->fakeGemini('', 429);

        Livewire::test(LandingChat::class)
            ->set('input', 'Quanto custa?')
            ->call('send')
            ->call('reply')
            ->assertSee('Falar no WhatsApp');

        // Segunda pergunta nem chega no Google.
        Http::fake();

        Livewire::test(LandingChat::class)
            ->set('input', 'E agora?')
            ->call('send')
            ->call('reply')
            ->assertSee('Falar no WhatsApp');

        Http::assertNothingSent();
    }

    public function test_without_api_key_chat_still_works_with_fallback(): void
    {
        config(['assistente.gemini.key' => null]);
        Http::fake();

        Livewire::test(LandingChat::class)
            ->set('input', 'Oi')
            ->call('send')
            ->call('reply')
            ->assertSee('Falar no WhatsApp');

        Http::assertNothingSent();
    }

    public function test_video_chip_answers_with_the_video_without_calling_the_ai(): void
    {
        Http::fake();

        Livewire::test(LandingChat::class)
            ->call('ask', LandingChat::VIDEO_SUGGESTION)
            ->assertSet('waiting', false)
            ->assertSeeHtml('youtube-nocookie.com/embed/'.LandingChat::VIDEO_ID)
            ->assertSee('Testar grátis por 14 dias')
            ->assertDontSee('[[video]]');

        Http::assertNothingSent();
    }

    public function test_landing_is_focused_on_the_leo(): void
    {
        $host = config('ardesk.base_domain');

        $this->get("http://{$host}/")
            ->assertOk()
            ->assertSee(LandingChat::VIDEO_SUGGESTION)
            ->assertSee('id="video"', false)
            ->assertSee('id="precos"', false)
            ->assertDontSee('id="sistema"', false)
            ->assertDontSee('id="ramos"', false);
    }

    public function test_site_answers_never_show_emoji_or_long_dash(): void
    {
        $this->fakeGemini('Funciona sim 😄 — a agenda marca sozinha.');

        Livewire::test(LandingChat::class)
            ->call('ask', 'Funciona pra barbearia?')
            ->call('reply')
            ->assertSee('Funciona sim, a agenda marca sozinha.')
            ->assertDontSee('😄')
            ->assertDontSee('—');
    }

    public function test_suggestion_answers_are_reused_without_calling_the_ai_again(): void
    {
        $this->fakeGemini('Funciona sim, a agenda marca sozinha.');

        Livewire::test(LandingChat::class)->call('ask', 'Funciona pra barbearia?')->call('reply')
            ->assertSee('Funciona sim, a agenda marca sozinha.');
        Livewire::test(LandingChat::class)->call('ask', 'Funciona pra barbearia?')->call('reply')
            ->assertSee('Funciona sim, a agenda marca sozinha.');

        Http::assertSentCount(1);
    }

    public function test_a_stuck_google_call_is_retried_once(): void
    {
        Http::fakeSequence('generativelanguage.googleapis.com/*')
            ->pushStatus(503)
            ->push(['candidates' => [['content' => ['parts' => [['text' => 'Respondi na segunda.']]], 'finishReason' => 'STOP']]]);

        Livewire::test(LandingChat::class)->call('ask', 'Pergunta solta qualquer')->call('reply')
            ->assertSee('Respondi na segunda.');

        Http::assertSentCount(2);
    }
}
