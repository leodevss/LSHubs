<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoBrandTest extends TestCase
{
    use RefreshDatabase;

    public function test_www_redirects_to_the_main_domain(): void
    {
        $this->get('http://www.ardesk.test/criar-conta?x=1')
            ->assertStatus(301)
            ->assertRedirect('https://ardesk.test/criar-conta?x=1');
    }

    public function test_landing_tells_google_the_site_name_logo_and_icons(): void
    {
        $html = $this->get('http://ardesk.test/')->assertOk()->getContent();

        $this->assertStringContainsString('<link rel="canonical" href="https://ardesk.test/">', $html);
        $this->assertStringContainsString('href="/favicon-48x48.png"', $html);
        $this->assertStringContainsString('<meta property="og:site_name" content="LSHubs">', $html);

        preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
        $data = json_decode($m[1] ?? '', true);
        $this->assertIsArray($data);
        $types = collect($data['@graph'])->keyBy('@type');
        $this->assertSame('LSHubs', $types['WebSite']['name']);
        $this->assertSame('https://ardesk.test/img/brand/ls-icon-full-1024.png', $types['Organization']['logo']['url']);
    }

    public function test_icon_and_sitemap_files_exist(): void
    {
        foreach (['favicon.ico', 'favicon-48x48.png', 'favicon-96x96.png', 'favicon-192x192.png', 'sitemap.xml', 'img/brand/ls-icon-full-1024.png'] as $file) {
            $this->assertFileExists(public_path($file));
        }
        $this->assertStringContainsString('Sitemap: https://lshubs.com/sitemap.xml', file_get_contents(public_path('robots.txt')));
    }
}
