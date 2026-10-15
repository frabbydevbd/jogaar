<?php

namespace Tests\Feature\Cms;

use App\Models\CmsPage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Phase 5.17 — see docs/DATABASE_DESIGN.md §10. Mirrors CategoryController's
 * exact conventions: plain string status, published-only public scope, no
 * delete (status toggle only).
 */
class CmsPageTest extends TestCase
{
    use RefreshDatabase;

    // --- Public ---

    public function test_public_index_returns_only_published_pages(): void
    {
        $published = CmsPage::factory()->published()->create(['title' => 'About']);
        CmsPage::factory()->create(['title' => 'Draft Page']); // draft by default

        $response = $this->getJson('/api/v1/pages');

        $response->assertOk();
        $slugs = collect($response->json('data'))->pluck('id');
        $this->assertTrue($slugs->contains($published->id));
        $this->assertCount(1, $response->json('data'));
    }

    public function test_public_index_does_not_require_authentication(): void
    {
        CmsPage::factory()->published()->create();

        $this->getJson('/api/v1/pages')->assertOk();
    }

    public function test_public_show_returns_published_page(): void
    {
        $page = CmsPage::factory()->published()->create(['slug' => 'terms']);

        $response = $this->getJson('/api/v1/pages/terms');

        $response->assertOk()->assertJsonPath('data.id', $page->id);
    }

    public function test_public_show_404s_for_draft_page(): void
    {
        CmsPage::factory()->create(['slug' => 'draft-page']); // draft by default

        $this->getJson('/api/v1/pages/draft-page')->assertStatus(404);
    }

    public function test_public_show_404s_for_nonexistent_slug(): void
    {
        $this->getJson('/api/v1/pages/does-not-exist')->assertStatus(404);
    }

    public function test_public_show_does_not_require_authentication(): void
    {
        CmsPage::factory()->published()->create(['slug' => 'about']);

        $this->getJson('/api/v1/pages/about')->assertOk();
    }

    // --- Admin auth ---

    public function test_guest_cannot_access_admin_cms_pages(): void
    {
        $this->getJson('/api/v1/admin/cms/pages')->assertStatus(401);
    }

    public function test_non_admin_cannot_access_admin_cms_pages(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->getJson('/api/v1/admin/cms/pages')->assertStatus(403);
    }

    // --- Admin CRUD ---

    public function test_admin_can_create_a_page(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->postJson('/api/v1/admin/cms/pages', [
            'title' => 'FAQ Intro',
            'title_bn' => 'এফএকিউ পরিচিতি',
            'body' => 'Body text',
            'body_bn' => 'বডি টেক্সট',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.slug', 'faq-intro')
            ->assertJsonPath('data.status', 'draft');
        $this->assertDatabaseHas('cms_pages', ['title' => 'FAQ Intro', 'status' => 'draft']);
    }

    public function test_admin_can_update_a_page(): void
    {
        $admin = User::factory()->admin()->create();
        $page = CmsPage::factory()->create(['title' => 'Old Title']);

        $response = $this->actingAs($admin)->putJson("/api/v1/admin/cms/pages/{$page->id}", [
            'title' => 'New Title',
            'title_bn' => $page->title_bn,
            'body' => $page->body,
            'body_bn' => $page->body_bn,
        ]);

        $response->assertOk()->assertJsonPath('data.title', 'New Title');
    }

    public function test_admin_can_publish_a_page_via_status_toggle(): void
    {
        $admin = User::factory()->admin()->create();
        $page = CmsPage::factory()->create(); // draft

        $response = $this->actingAs($admin)->putJson("/api/v1/admin/cms/pages/{$page->id}/status", [
            'status' => 'published',
        ]);

        $response->assertOk()->assertJsonPath('data.status', 'published');
        $this->assertNotNull($response->json('data.published_at'));

        // The page is now reachable publicly.
        $this->getJson("/api/v1/pages/{$page->slug}")->assertOk();
    }

    public function test_invalid_status_value_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        $page = CmsPage::factory()->create();

        $this->actingAs($admin)->putJson("/api/v1/admin/cms/pages/{$page->id}/status", ['status' => 'archived'])
            ->assertStatus(422);
    }

    public function test_response_shape_is_stable(): void
    {
        $admin = User::factory()->admin()->create();
        $page = CmsPage::factory()->published()->create();

        $response = $this->actingAs($admin)->getJson("/api/v1/admin/cms/pages/{$page->id}");

        $response->assertOk()->assertJsonStructure([
            'data' => [
                'id', 'title', 'title_bn', 'slug', 'body', 'body_bn',
                'meta_title', 'meta_description', 'status', 'published_at',
                'created_at', 'updated_at',
            ],
        ]);
    }
}
