<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PortfolioChatTest extends TestCase
{
    use RefreshDatabase;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();
        config(['assistente.gemini.key' => 'test-key']);
        Cache::flush();
        $this->url = 'http://'.config('ardesk.base_domain').'/api/portfolio-chat';
    }

    private function fakeGemini(string $text): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(
            ['candidates' => [['content' => ['parts' => [['text' => $text]]], 'finishReason' => 'STOP']]]
        )]);
    }

    private function ask(string $question, string $origin = 'https://leodevss.github.io')
    {
        return $this->withHeaders(['Origin' => $origin])
            ->postJson($this->url, ['messages' => [['role' => 'user', 'text' => $question]]]);
    }

    public function test_answers_from_the_portfolio_origin_with_cors_headers(): void
    {
        $this->fakeGemini('Ele é **desenvolvedor full stack** 😄 — e criou o LSHubs.');

        $this->ask('Quem é o Leonardo?')
            ->assertOk()
            ->assertHeader('Access-Control-Allow-Origin', 'https://leodevss.github.io')
            ->assertJson(['reply' => 'Ele é **desenvolvedor full stack**, e criou o LSHubs.']);

        Http::assertSent(fn ($req) => str_contains(json_encode($req->data()), 'Batista'));
    }

    public function test_other_sites_are_refused(): void
    {
        Http::fake();

        $this->ask('Quem é o Leonardo?', 'https://site-qualquer.com')->assertForbidden();

        Http::assertNothingSent();
    }

    public function test_preflight_allows_the_portfolio(): void
    {
        $this->withHeaders(['Origin' => 'https://leodevss.github.io'])
            ->withHeaders(['Access-Control-Request-Method' => 'POST'])
            ->options($this->url)
            ->assertHeader('Access-Control-Allow-Origin', 'https://leodevss.github.io');
    }

    public function test_suggested_questions_are_cached(): void
    {
        $this->fakeGemini('Ele é desenvolvedor full stack.');

        $this->ask('Quem é o Leonardo?')->assertOk();
        $this->ask('Quem é o Leonardo?')->assertJson(['reply' => 'Ele é desenvolvedor full stack.']);

        Http::assertSentCount(1);
    }

    public function test_long_questions_are_rejected(): void
    {
        Http::fake();

        $this->ask(str_repeat('a', 500))->assertStatus(422);

        Http::assertNothingSent();
    }
}
