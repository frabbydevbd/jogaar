<?php

namespace App\Services;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Allowlist sanitizer for CMS page bodies, which the public frontend
 * renders with `v-html` (CmsPageView.vue). Admin-only authorship is not a
 * reason to trust the HTML: a compromised admin account or a raw API call
 * would otherwise be stored XSS on every visitor.
 *
 * The allowlist is exactly what the admin's CKEditor setup can produce
 * (admin/src/components/ui/RichTextEditor.vue — headings, bold/italic/
 * underline, links, lists, blockquote, tables), plus the <b>/<em> variants
 * pasted content tends to carry. Widen it in step with that plugin list.
 * See docs/DATABASE_DESIGN.md §10.
 */
class CmsHtmlSanitizer
{
    protected const UNWRAPPED_ELEMENTS = [
        'div', 'span', 'font', 'section', 'article', 'header', 'footer', 'main',
        'aside', 'nav', 'center', 'small', 'big', 'sub', 'sup', 's', 'strike',
        'del', 'ins', 'mark', 'code', 'pre', 'kbd', 'abbr', 'cite', 'q', 'h5',
        'h6', 'dl', 'dt', 'dd', 'caption', 'tfoot', 'figcaption', 'address',
        'label', 'details', 'summary',
    ];

    protected HtmlSanitizer $sanitizer;

    public function __construct()
    {
        $config = (new HtmlSanitizerConfig)
            // Anything not listed below is dropped with its contents — this
            // covers <script>/<style>/<iframe>/<svg>/<form>/... Deliberately
            // not defaultAction(Block): the library resolves head-capable
            // elements (<style>, <title>) to the default action even when
            // dropElement()'d, so Block would leak their CSS as text.
            ->allowElement('p')
            ->allowElement('br')
            ->allowElement('h1')
            ->allowElement('h2')
            ->allowElement('h3')
            ->allowElement('h4')
            ->allowElement('strong')
            ->allowElement('b')
            ->allowElement('i')
            ->allowElement('em')
            ->allowElement('u')
            ->allowElement('a', ['href'])
            ->allowElement('ul')
            ->allowElement('ol')
            ->allowElement('li')
            ->allowElement('blockquote')
            // CKEditor wraps every table in <figure class="table">.
            ->allowElement('figure', ['class'])
            ->allowElement('table')
            ->allowElement('thead')
            ->allowElement('tbody')
            ->allowElement('tr')
            ->allowElement('th', ['colspan', 'rowspan'])
            ->allowElement('td', ['colspan', 'rowspan'])
            ->allowLinkSchemes(['http', 'https', 'mailto', 'tel'])
            ->allowRelativeLinks()
            // The library's default cap is 20,000 *bytes* and silently
            // truncates past it — a long Bangla page (3 bytes/char) would
            // lose its ending. `body` is LONGTEXT; no cap here.
            ->withMaxInputLength(-1);

        // Harmless wrappers that pasted Word/Docs/web content carries —
        // unwrapped (tag removed, text kept) instead of dropped, so pasting
        // never silently deletes text.
        foreach (self::UNWRAPPED_ELEMENTS as $element) {
            $config = $config->blockElement($element);
        }

        $this->sanitizer = new HtmlSanitizer($config);
    }

    public function sanitize(?string $html): ?string
    {
        return $html === null ? null : $this->sanitizer->sanitize($html);
    }
}
