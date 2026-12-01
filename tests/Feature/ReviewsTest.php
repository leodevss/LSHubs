<?php

namespace Tests\Feature;

use App\Jobs\SendWhatsAppMessage;
use App\Livewire\Admin\Reviews\Index as AdminReviews;
use App\Livewire\Portal\Reviews;
use App\Models\Review;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Livewire\Livewire;
use Tests\TestCase;

class ReviewsTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = Tenant::factory()->create([
            'trial_ends_at' => now()->addDays(7), 'subdomain' => 'avaliacoes',
            'reviews_enabled' => true, 'review_reward' => '10% de desconto na próxima compra', 'review_reward_days' => 30,
            'whatsapp_sender_number' => '5548999990000',
        ]);
        $this->tenant = $this->tenant->fresh(); // padrões do banco (ex.: publicar na hora = sim)
        TenantContext::set($this->tenant);
    }

    public function test_hub_invites_to_review_only_when_enabled(): void
    {
        $this->get('http://avaliacoes.ardesk.test/')->assertOk()
            ->assertSee('Avalie e ganhe')
            ->assertSee('10% de desconto na próxima compra por avaliar');

        $this->tenant->update(['reviews_enabled' => false]);
        $this->get('http://avaliacoes.ardesk.test/')->assertOk()->assertDontSee('Avalie e ganhe');
    }

    public function test_review_gives_a_coupon_on_screen_and_on_whatsapp(): void
    {
        Bus::fake();

        Livewire::test(Reviews::class)
            ->call('start', 5)
            ->assertSet('open', true)
            ->assertSet('rating', 5)
            ->set('comment', 'Instalação rápida e caprichada!')
            ->set('name', 'Ana Paula Souza')
            ->set('phone', '(48) 98877-6655')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSet('step', 'done')
            ->assertSee('Obrigado, Ana!')
            ->assertSee('VALEU-');

        $review = Review::query()->first();
        $this->assertSame('48988776655', $review->phone);
        $this->assertSame('approved', $review->status);
        $this->assertTrue($review->coupon_expires_at->isSameDay(now()->addDays(30)));
        Bus::assertDispatched(SendWhatsAppMessage::class);
    }

    public function test_low_rating_needs_a_comment_and_still_gets_the_reward(): void
    {
        Bus::fake();

        Livewire::test(Reviews::class)
            ->call('start', 2)->set('name', 'Bruno')->set('phone', '48988776655')
            ->call('submit')
            ->assertHasErrors('comment')
            ->set('comment', 'Atrasaram 1 hora.')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSee('Valeu pela sinceridade');

        $this->assertNotNull(Review::query()->first()->coupon_code);
    }

    public function test_same_whatsapp_cannot_collect_coupons_in_series(): void
    {
        Bus::fake();
        $form = fn () => Livewire::test(Reviews::class)->set('rating', 5)->set('name', 'Caio')->set('phone', '48988776655');

        $form()->call('submit')->assertHasNoErrors();
        $form()->call('submit')->assertHasErrors('phone');

        $this->assertSame(1, Review::query()->count());
    }

    public function test_hub_shows_published_reviews_with_first_name_only(): void
    {
        Review::query()->create(['name' => 'Mariana Costa Lima', 'phone' => '48911112222', 'rating' => 5, 'comment' => 'Atendimento nota dez!', 'status' => 'approved']);
        Review::query()->create(['name' => 'Pedro Escondido', 'phone' => '48933334444', 'rating' => 1, 'comment' => 'Ainda não aprovada', 'status' => 'pending']);

        $this->get('http://avaliacoes.ardesk.test/')->assertOk()
            ->assertSee('Atendimento nota dez!')
            ->assertSee('Mariana L.')
            ->assertDontSee('Mariana Costa Lima')
            ->assertDontSee('48911112222')
            ->assertDontSee('Ainda não aprovada')
            ->assertSee('1 avaliação de clientes');
    }

    public function test_link_with_avaliar_opens_the_review_window(): void
    {
        Livewire::withQueryParams(['avaliar' => 1, 'de' => 'chat'])->test(Reviews::class)
            ->assertSet('open', true)
            ->assertSet('source', 'chat')
            ->assertSee('Como foi sua experiência?');
    }

    public function test_admin_configures_moderates_and_redeems_coupons(): void
    {
        $admin = User::factory()->admin($this->tenant)->create();
        $review = Review::query()->create(['name' => 'Rita', 'phone' => '48955556666', 'rating' => 4, 'status' => 'pending', 'coupon_code' => 'VALEU-AB2C', 'coupon_expires_at' => now()->addDays(10)]);

        $this->actingAs($admin, 'admin')->get('http://avaliacoes.ardesk.test/admin/avaliacoes')->assertOk()->assertSee('Pedir avaliação');

        Livewire::actingAs($admin, 'admin')->test(AdminReviews::class)
            ->set('reward', 'Frete grátis na próxima compra')->set('rewardDays', 15)->set('autoPublish', false)
            ->call('saveSettings')->assertHasNoErrors()
            ->call('setStatus', $review->id, 'approved')
            ->set('couponSearch', 'ab2c')
            ->assertSee('Cupom válido')
            ->call('markCouponUsed', $review->id)
            ->assertSee('Já foi usado');

        $this->tenant->refresh();
        $this->assertSame('Frete grátis na próxima compra', $this->tenant->review_reward);
        $this->assertFalse($this->tenant->reviews_auto_publish);
        $this->assertSame('approved', $review->fresh()->status);
        $this->assertNotNull($review->fresh()->coupon_used_at);
    }
}
