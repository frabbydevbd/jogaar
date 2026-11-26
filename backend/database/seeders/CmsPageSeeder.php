<?php

namespace Database\Seeders;

use App\Models\CmsPage;
use Illuminate\Database\Seeder;

/**
 * Real placeholder content so the frontend isn't empty on first run — see
 * docs/DATABASE_DESIGN.md §10. Mirrors CategorySeeder's pattern.
 */
class CmsPageSeeder extends Seeder
{
    public function run(): void
    {
        $pages = [
            [
                'title' => 'How It Works',
                'title_bn' => 'যেভাবে কাজ করে',
                'slug' => 'how-it-works',
                'body' => "Jogaar Bangladesh connects real, everyday business problems with the builders working on solutions.\n\n1. Someone submits a real problem they've experienced.\n2. The community validates it — have you had this problem too? Do you need a solution? Would you pay for one?\n3. Builders discover validated problems and commit to building solutions.\n4. Solutions get published and early users can find them.\n\nEvery step is public, so anyone can follow a problem from submission to solution.",
                'body_bn' => "জোগাড় বাংলাদেশ বাস্তব, প্রতিদিনের ব্যবসায়িক সমস্যাগুলোকে সমাধানকারী নির্মাতাদের সাথে সংযুক্ত করে।\n\n১. কেউ একটি বাস্তব সমস্যা জমা দেয় যা তারা অনুভব করেছে।\n২. কমিউনিটি এটি যাচাই করে — আপনারও কি এই সমস্যা হয়েছে? সমাধান দরকার? এর জন্য টাকা দিতে রাজি?\n৩. নির্মাতারা যাচাইকৃত সমস্যাগুলো খুঁজে পান এবং সমাধান তৈরির প্রতিশ্রুতি দেন।\n৪. সমাধান প্রকাশিত হয় এবং প্রাথমিক ব্যবহারকারীরা তা খুঁজে পান।\n\nপ্রতিটি ধাপ পাবলিক, তাই যে কেউ একটি সমস্যাকে জমা দেওয়া থেকে সমাধান পর্যন্ত অনুসরণ করতে পারে।",
                'meta_title' => 'How It Works — Jogaar Bangladesh',
                'meta_description' => 'Learn how Jogaar Bangladesh connects real problems with the builders working on solutions.',
            ],
            [
                'title' => 'Terms of Service',
                'title_bn' => 'ব্যবহারের শর্তাবলী',
                'slug' => 'terms',
                'body' => self::content('terms.en.html'),
                'legacy_body' => 'By using Jogaar Bangladesh, you agree to submit only real, honest problems and feedback, to respect other users, and to not misuse the platform for spam or harassment. Content you submit may be publicly visible. This is placeholder content — replace with real legal terms before production launch.',
                'body_bn' => self::content('terms.bn.html'),
                'meta_title' => 'Terms of Service — Jogaar Bangladesh',
                'meta_description' => 'The rules for using Jogaar Bangladesh: what you may post, how submissions are reviewed, and what we do and do not promise.',
            ],
            [
                'title' => 'Privacy Policy',
                'title_bn' => 'গোপনীয়তা নীতি',
                'slug' => 'privacy',
                'body' => self::content('privacy.en.html'),
                'legacy_body' => 'Jogaar Bangladesh collects only the information needed to operate the platform: your name and email for your account, and the content you choose to submit. Individual validation signals and budgets are never shown publicly — only aggregate counts are. This is placeholder content — replace with a real privacy policy before production launch.',
                'body_bn' => self::content('privacy.bn.html'),
                'meta_title' => 'Privacy Policy — Jogaar Bangladesh',
                'meta_description' => 'What Jogaar Bangladesh collects, why, who it is shared with (including Google Analytics and the Meta Pixel), and your choices.',
            ],
            [
                'title' => 'About Jogaar',
                'title_bn' => 'জোগাড় সম্পর্কে',
                'slug' => 'about',
                'body' => 'Jogaar Bangladesh exists to surface the real problems Bangladeshis face every day, and to connect them with the builders who can solve them. We believe the best products start with a validated, real problem — not a guess.',
                'body_bn' => 'জোগাড় বাংলাদেশ প্রতিদিন বাংলাদেশিরা যে বাস্তব সমস্যার মুখোমুখি হয় তা তুলে ধরার জন্য এবং তাদের সমাধানকারী নির্মাতাদের সাথে সংযুক্ত করার জন্য বিদ্যমান। আমরা বিশ্বাস করি সেরা পণ্যগুলো একটি যাচাইকৃত, বাস্তব সমস্যা দিয়ে শুরু হয় — অনুমান দিয়ে নয়।',
                'meta_title' => 'About — Jogaar Bangladesh',
                'meta_description' => 'About Jogaar Bangladesh and why it exists.',
            ],
        ];

        // Safe to re-run: a missing page is created; an existing page is only
        // updated when it still holds the original one-paragraph placeholder
        // (`legacy_body`) — an admin's own edits are never overwritten.
        foreach ($pages as $page) {
            $legacy = $page['legacy_body'] ?? null;
            unset($page['legacy_body']);

            $existing = CmsPage::where('slug', $page['slug'])->first();

            if (! $existing) {
                CmsPage::create([
                    ...$page,
                    'status' => CmsPage::STATUS_PUBLISHED,
                    'published_at' => now(),
                ]);

                continue;
            }

            if ($legacy !== null && trim((string) $existing->body) === trim($legacy)) {
                $existing->update([
                    'body' => $page['body'],
                    'body_bn' => $page['body_bn'],
                    'meta_description' => $page['meta_description'],
                ]);
            }
        }
    }

    /**
     * Long legal drafts live in database/seeders/content/ as HTML (the CMS
     * body format; tags limited to what CmsHtmlSanitizer allows).
     */
    protected static function content(string $file): string
    {
        return trim(file_get_contents(__DIR__.'/content/'.$file));
    }
}
