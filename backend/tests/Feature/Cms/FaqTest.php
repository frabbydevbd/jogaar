<?php

namespace Tests\Feature\Cms;

use App\Models\Faq;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Phase 5.17 — see docs/DATABASE_DESIGN.md §10.
 */
class FaqTest extends TestCase
{
    use RefreshDatabase;

    // --- Public ---

    public function test_public_list_returns_only_active_faqs(): void
    {
        $active = Faq::factory()->create(['question' => 'Active Q']);
        $inactive = Faq::factory()->inactive()->create(['question' => 'Inactive Q']);

        $response = $this->getJson('/api/v1/faqs');

        $ids = collect($response->json('data'))->pluck('id');
        $this->assertTrue($ids->contains($active->id));
        $this->assertFalse($ids->contains($inactive->id));
    }

    public function test_public_list_is_ordered_by_sort_order(): void
    {
        $third = Faq::factory()->create(['sort_order' => 2]);
        $first = Faq::factory()->create(['sort_order' => 0]);
        $second = Faq::factory()->create(['sort_order' => 1]);

        $response = $this->getJson('/api/v1/faqs');

        $ids = collect($response->json('data'))->pluck('id')->values()->all();
        $this->assertSame([$first->id, $second->id, $third->id], $ids);
    }

    public function test_public_list_does_not_require_authentication(): void
    {
        Faq::factory()->create();

        $this->getJson('/api/v1/faqs')->assertOk();
    }

    // --- Admin auth ---

    public function test_guest_cannot_access_admin_faqs(): void
    {
        $this->getJson('/api/v1/admin/cms/faqs')->assertStatus(401);
    }

    public function test_non_admin_cannot_access_admin_faqs(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->getJson('/api/v1/admin/cms/faqs')->assertStatus(403);
    }

    // --- Admin CRUD ---

    public function test_admin_can_create_a_faq(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->postJson('/api/v1/admin/cms/faqs', [
            'question' => 'Is this a test?',
            'question_bn' => 'এটি কি একটি পরীক্ষা?',
            'answer' => 'Yes.',
            'answer_bn' => 'হ্যাঁ।',
        ]);

        $response->assertStatus(201)->assertJsonPath('data.status', 'active');
        $this->assertDatabaseHas('faqs', ['question' => 'Is this a test?']);
    }

    public function test_admin_can_update_a_faq_including_reordering(): void
    {
        $admin = User::factory()->admin()->create();
        $faq = Faq::factory()->create(['sort_order' => 0]);

        $response = $this->actingAs($admin)->putJson("/api/v1/admin/cms/faqs/{$faq->id}", [
            'question' => $faq->question,
            'question_bn' => $faq->question_bn,
            'answer' => $faq->answer,
            'answer_bn' => $faq->answer_bn,
            'sort_order' => 5,
        ]);

        $response->assertOk()->assertJsonPath('data.sort_order', 5);
    }

    public function test_admin_can_deactivate_a_faq_via_status_toggle(): void
    {
        $admin = User::factory()->admin()->create();
        $faq = Faq::factory()->create(); // active

        $response = $this->actingAs($admin)->putJson("/api/v1/admin/cms/faqs/{$faq->id}/status", [
            'status' => 'inactive',
        ]);

        $response->assertOk()->assertJsonPath('data.status', 'inactive');

        // No longer visible publicly.
        $publicIds = collect($this->getJson('/api/v1/faqs')->json('data'))->pluck('id');
        $this->assertFalse($publicIds->contains($faq->id));
    }

    public function test_invalid_status_value_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        $faq = Faq::factory()->create();

        $this->actingAs($admin)->putJson("/api/v1/admin/cms/faqs/{$faq->id}/status", ['status' => 'archived'])
            ->assertStatus(422);
    }

    public function test_response_shape_is_stable(): void
    {
        $admin = User::factory()->admin()->create();
        $faq = Faq::factory()->create();

        $response = $this->actingAs($admin)->getJson("/api/v1/admin/cms/faqs/{$faq->id}");

        $response->assertOk()->assertJsonStructure([
            'data' => [
                'id', 'question', 'question_bn', 'answer', 'answer_bn',
                'category', 'sort_order', 'status', 'created_at', 'updated_at',
            ],
        ]);
    }
}
