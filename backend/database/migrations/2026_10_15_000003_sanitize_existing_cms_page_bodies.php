<?php

use App\Services\CmsHtmlSanitizer;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * New writes are sanitized by CmsPage's body/body_bn mutators; this
     * cleans rows saved before that existed. Query builder, not the model,
     * so updated_at is left alone. Not reversible — the unsanitized HTML
     * is exactly what shouldn't come back.
     */
    public function up(): void
    {
        $sanitizer = app(CmsHtmlSanitizer::class);

        DB::table('cms_pages')->orderBy('id')->each(function (object $page) use ($sanitizer) {
            $clean = [
                'body' => $sanitizer->sanitize($page->body),
                'body_bn' => $sanitizer->sanitize($page->body_bn),
            ];

            if ($clean['body'] !== $page->body || $clean['body_bn'] !== $page->body_bn) {
                DB::table('cms_pages')->where('id', $page->id)->update($clean);
            }
        });
    }

    public function down(): void
    {
        //
    }
};
