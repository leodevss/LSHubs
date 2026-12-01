<?php

namespace Tests\Feature;

use App\Livewire\Admin\HubSettings\Edit;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class HubCoverUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_cover_photo_and_story_are_saved(): void
    {
        Storage::fake('public');
        $tenant = Tenant::factory()->create(['trial_ends_at' => now()->addDays(7)]);
        TenantContext::set($tenant->fresh());
        $this->actingAs(User::factory()->admin($tenant)->create(), 'admin');

        Livewire::test(Edit::class)
            ->set('cover', UploadedFile::fake()->image('fachada.jpg', 2400, 1500))
            ->set('hubAbout', 'Somos especialistas em climatização.')
            ->call('saveIdentity')
            ->assertHasNoErrors();

        $tenant->refresh();
        $this->assertSame('Somos especialistas em climatização.', $tenant->hub_about);
        $this->assertNotNull($tenant->hub_cover_path);
        Storage::disk('public')->assertExists($tenant->hub_cover_path);

        // Reduzida pra no máximo 1800px.
        [$w] = getimagesizefromstring(Storage::disk('public')->get($tenant->hub_cover_path));
        $this->assertLessThanOrEqual(1800, $w);
    }
}
