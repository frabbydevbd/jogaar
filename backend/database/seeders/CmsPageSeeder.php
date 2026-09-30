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
                'body' => 'By using Jogaar Bangladesh, you agree to submit only real, honest problems and feedback, to respect other users, and to not misuse the platform for spam or harassment. Content you submit may be publicly visible. This is placeholder content — replace with real legal terms before production launch.',
                'body_bn' => 'জোগাড় বাংলাদেশ ব্যবহার করে, আপনি সম্মত হচ্ছেন যে আপনি শুধুমাত্র বাস্তব ও সৎ সমস্যা এবং মতামত জমা দেবেন, অন্য ব্যবহারকারীদের সম্মান করবেন, এবং স্প্যাম বা হয়রানির জন্য প্ল্যাটফর্মটি অপব্যবহার করবেন না। আপনার জমা দেওয়া কনটেন্ট প্রকাশ্যে দৃশ্যমান হতে পারে। এটি একটি প্লেসহোল্ডার কনটেন্ট — প্রকৃত আইনি শর্তাবলী দিয়ে প্রতিস্থাপন করুন লঞ্চের আগে।',
                'meta_title' => 'Terms of Service — Jogaar Bangladesh',
                'meta_description' => 'Terms of service for using Jogaar Bangladesh.',
            ],
            [
                'title' => 'Privacy Policy',
                'title_bn' => 'গোপনীয়তা নীতি',
                'slug' => 'privacy',
                'body' => 'Jogaar Bangladesh collects only the information needed to operate the platform: your name and email for your account, and the content you choose to submit. Individual validation signals and budgets are never shown publicly — only aggregate counts are. This is placeholder content — replace with a real privacy policy before production launch.',
                'body_bn' => 'জোগাড় বাংলাদেশ শুধুমাত্র প্ল্যাটফর্ম পরিচালনার জন্য প্রয়োজনীয় তথ্য সংগ্রহ করে: আপনার অ্যাকাউন্টের জন্য নাম ও ইমেইল, এবং আপনি যে কনটেন্ট জমা দিতে বেছে নেন। ব্যক্তিগত যাচাইকরণ সংকেত এবং বাজেট কখনো প্রকাশ্যে দেখানো হয় না — শুধুমাত্র সামষ্টিক সংখ্যা দেখানো হয়। এটি একটি প্লেসহোল্ডার কনটেন্ট — লঞ্চের আগে প্রকৃত গোপনীয়তা নীতি দিয়ে প্রতিস্থাপন করুন।',
                'meta_title' => 'Privacy Policy — Jogaar Bangladesh',
                'meta_description' => 'Privacy policy for Jogaar Bangladesh.',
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

        foreach ($pages as $page) {
            CmsPage::create([
                ...$page,
                'status' => CmsPage::STATUS_PUBLISHED,
                'published_at' => now(),
            ]);
        }
    }
}
