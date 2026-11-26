<?php

namespace Tests\Feature\Cms;

use App\Models\CmsPage;
use Database\Seeders\CmsPageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CmsPageSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeds_full_bilingual_privacy_and_terms_drafts(): void
    {
        $this->seed(CmsPageSeeder::class);

        $privacy = CmsPage::where('slug', 'privacy')->firstOrFail();
        $this->assertStringContainsString('Google Analytics', $privacy->body);
        $this->assertStringContainsString('Meta (Facebook) Pixel', $privacy->body);
        $this->assertStringContainsString('কুকি', $privacy->body_bn);
        $this->assertStringContainsString('Bangladesh', CmsPage::where('slug', 'terms')->value('body'));
    }

    public function test_replaces_the_old_placeholder_but_never_an_admins_own_text(): void
    {
        CmsPage::create(['title' => 'Privacy Policy', 'title_bn' => 'গোপনীয়তা নীতি', 'slug' => 'privacy', 'status' => CmsPage::STATUS_PUBLISHED, 'published_at' => now(),
            'body' => 'Jogaar Bangladesh collects only the information needed to operate the platform: your name and email for your account, and the content you choose to submit. Individual validation signals and budgets are never shown publicly — only aggregate counts are. This is placeholder content — replace with a real privacy policy before production launch.',
            'body_bn' => 'old']);
        CmsPage::create(['title' => 'Terms of Service', 'title_bn' => 'শর্ত', 'slug' => 'terms', 'status' => CmsPage::STATUS_PUBLISHED, 'published_at' => now(),
            'body' => '<p>Our lawyer wrote this.</p>', 'body_bn' => '<p>আইনজীবীর লেখা।</p>']);

        $this->seed(CmsPageSeeder::class);

        $this->assertStringContainsString('Google Analytics', CmsPage::where('slug', 'privacy')->value('body'));
        $this->assertSame('<p>Our lawyer wrote this.</p>', CmsPage::where('slug', 'terms')->value('body'));
        $this->assertSame(1, CmsPage::where('slug', 'terms')->count());
    }
}
