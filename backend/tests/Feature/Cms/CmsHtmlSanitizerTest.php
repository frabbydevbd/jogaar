<?php

namespace Tests\Feature\Cms;

use App\Models\CmsPage;
use App\Models\User;
use App\Services\CmsHtmlSanitizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * CMS page bodies are rendered with v-html on the public frontend — see
 * CmsHtmlSanitizer and docs/DATABASE_DESIGN.md §10.
 */
class CmsHtmlSanitizerTest extends TestCase
{
    use RefreshDatabase;

    protected function sanitize(string $html): string
    {
        return app(CmsHtmlSanitizer::class)->sanitize($html);
    }

    // --- What CKEditor produces survives untouched ---

    public static function ckeditorMarkup(): array
    {
        return [
            'headings + inline' => ['<h2>Title</h2><h3>Sub</h3><p><strong>b</strong> <i>i</i> <u>u</u></p>'],
            'links' => ['<p><a href="https://jogaar.com/about">abs</a> <a href="/terms">rel</a></p>'],
            'lists + quote' => ['<ul><li>a</li></ul><ol><li>b</li></ol><blockquote><p>q</p></blockquote>'],
            'table' => ['<figure class="table"><table><thead><tr><th>h</th></tr></thead><tbody><tr><td colspan="2" rowspan="2">x</td></tr></tbody></table></figure>'],
            'bangla' => ['<p>জোগাড় বাংলাদেশ</p>'],
        ];
    }

    #[DataProvider('ckeditorMarkup')]
    public function test_ckeditor_output_is_preserved(string $html): void
    {
        $this->assertSame($html, $this->sanitize($html));
    }

    public function test_mailto_links_survive(): void
    {
        // The sanitizer entity-encodes "@" inside attributes (&#64;) — same
        // href once the browser parses it.
        $this->assertSame(
            '<a href="mailto:hi&#64;jogaar.com">mail</a>',
            $this->sanitize('<a href="mailto:hi@jogaar.com">mail</a>'),
        );
    }

    // --- XSS vectors are removed ---

    public static function xssPayloads(): array
    {
        return [
            'script' => ['<p>ok</p><script>alert(1)</script>', '<p>ok</p>'],
            'event handler' => ['<p onclick="alert(1)">ok</p>', '<p>ok</p>'],
            'img onerror' => ['<p>ok</p><img src=x onerror=alert(1)>', '<p>ok</p>'],
            'javascript: link' => ['<a href="javascript:alert(1)">x</a>', '<a>x</a>'],
            'obfuscated javascript: link' => ['<a href=" JaVaScRiPt:alert(1)">x</a>', '<a>x</a>'],
            'data: link' => ['<a href="data:text/html,<script>alert(1)</script>">x</a>', '<a>x</a>'],
            'iframe' => ['<iframe src="https://evil.example"></iframe><p>ok</p>', '<p>ok</p>'],
            'svg script' => ['<svg><script>alert(1)</script></svg><p>ok</p>', '<p>ok</p>'],
            'style element' => ['<style>body{display:none}</style><p>ok</p>', '<p>ok</p>'],
            'style attribute' => ['<p style="position:fixed;inset:0">ok</p>', '<p>ok</p>'],
            'form' => ['<form action="https://evil.example"><input name="password"></form><p>ok</p>', '<p>ok</p>'],
        ];
    }

    #[DataProvider('xssPayloads')]
    public function test_dangerous_markup_is_removed(string $input, string $expected): void
    {
        $this->assertSame($expected, $this->sanitize($input));
    }

    // --- Edge cases ---

    public function test_pasted_wrapper_elements_are_unwrapped_not_deleted(): void
    {
        $this->assertSame(
            '<p>pasted <b>text</b></p>',
            $this->sanitize('<div class="MsoNormal"><p><span style="color:red">pasted</span> <b>text</b></p></div>'),
        );
    }

    public function test_long_bangla_content_is_not_truncated(): void
    {
        // ~174 KB — far past the library's 20,000-byte default cap.
        $html = str_repeat('<p>বাংলা লেখা অনেক বড়</p>', 3000);

        $this->assertSame($html, $this->sanitize($html));
    }

    public function test_sanitizing_is_idempotent(): void
    {
        $once = $this->sanitize("<p>they've said \"hi\" &amp; left</p><script>x</script>");

        $this->assertSame($once, $this->sanitize($once));
    }

    // --- Wired into every write path ---

    public function test_model_sanitizes_both_bodies_on_write(): void
    {
        $page = CmsPage::factory()->create([
            'body' => '<p>en</p><script>alert(1)</script>',
            'body_bn' => '<p onmouseover="alert(1)">bn</p>',
        ]);

        $this->assertDatabaseHas('cms_pages', ['id' => $page->id, 'body' => '<p>en</p>', 'body_bn' => '<p>bn</p>']);
    }

    public function test_migration_cleans_rows_saved_before_sanitization_existed(): void
    {
        $page = CmsPage::factory()->create(['body' => '<p>clean</p>', 'body_bn' => '<p>clean</p>']);
        // Bypass the model mutator, as a pre-existing row would have.
        DB::table('cms_pages')->where('id', $page->id)->update([
            'body' => '<p>old</p><script>alert(1)</script>',
            'body_bn' => '<p onclick="alert(1)">old</p>',
        ]);

        $migration = require database_path('migrations/2026_10_15_000003_sanitize_existing_cms_page_bodies.php');
        $migration->up();

        $this->assertDatabaseHas('cms_pages', ['id' => $page->id, 'body' => '<p>old</p>', 'body_bn' => '<p>old</p>']);
    }

    public function test_admin_create_and_update_store_sanitized_html(): void
    {
        $admin = User::factory()->admin()->create();

        $created = $this->actingAs($admin)->postJson('/api/v1/admin/cms/pages', [
            'title' => 'About',
            'title_bn' => 'সম্পর্কে',
            'body' => '<p>About</p><img src=x onerror=alert(1)>',
            'body_bn' => '<p>সম্পর্কে</p><script>alert(1)</script>',
        ])->assertStatus(201)
            ->assertJsonPath('data.body', '<p>About</p>')
            ->assertJsonPath('data.body_bn', '<p>সম্পর্কে</p>');

        $this->actingAs($admin)->putJson('/api/v1/admin/cms/pages/'.$created->json('data.id'), [
            'title' => 'About',
            'title_bn' => 'সম্পর্কে',
            'body' => '<a href="javascript:alert(1)">x</a>',
            'body_bn' => '<p>ok</p>',
        ])->assertOk()->assertJsonPath('data.body', '<a>x</a>');
    }
}
