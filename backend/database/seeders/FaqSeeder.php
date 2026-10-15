<?php

namespace Database\Seeders;

use App\Models\Faq;
use Illuminate\Database\Seeder;

/**
 * Real Q&A about this actual platform — see docs/DATABASE_DESIGN.md §10.
 */
class FaqSeeder extends Seeder
{
    public function run(): void
    {
        $faqs = [
            [
                'question' => 'What is Jogaar Bangladesh?',
                'question_bn' => 'জোগাড় বাংলাদেশ কী?',
                'answer' => 'Jogaar Bangladesh is a platform for discovering real problems and turning them into opportunities. People share problems they actually face, the community validates the demand, and builders use those signals to decide what to build.',
                'answer_bn' => 'জোগাড় বাংলাদেশ হলো আসল সমস্যা খুঁজে বের করে সেগুলোকে সুযোগে পরিণত করার একটি প্ল্যাটফর্ম। মানুষ তাদের সত্যিকারের মুখোমুখি হওয়া সমস্যাগুলো শেয়ার করে, কমিউনিটি সেই চাহিদা যাচাই করে, আর নির্মাতারা সেই সংকেত দেখে ঠিক করেন কী বানাবেন।',
            ],
            [
                'question' => 'Do I need a business idea to get started?',
                'question_bn' => 'শুরু করতে কি আমার একটা ব্যবসায়িক আইডিয়া দরকার?',
                'answer' => "No. Start with a problem. If you've experienced something frustrating, inefficient, expensive, or simply broken, share it. You don't need a solution yet — the opportunity comes from understanding the problem first.",
                'answer_bn' => 'না। সমস্যা দিয়ে শুরু করুন। বিরক্তিকর, অদক্ষ, ব্যয়বহুল, বা স্রেফ ভাঙা কোনো কিছুর মুখোমুখি হয়ে থাকলে, তা শেয়ার করুন। এখনই কোনো সমাধান দরকার নেই — সুযোগটা আসে প্রথমে সমস্যাটা ভালোভাবে বোঝা থেকে।',
            ],
            [
                'question' => 'How does community validation work?',
                'question_bn' => 'কমিউনিটি যাচাইকরণ কীভাবে কাজ করে?',
                'answer' => 'People who face the same problem can signal that they have it too, need a solution, or would pay for one. These signals help builders understand whether a problem is worth solving — before spending months building.',
                'answer_bn' => 'যাদের একই সমস্যা আছে তারা সংকেত দিতে পারেন যে তাদেরও এই সমস্যা আছে, সমাধান দরকার, অথবা এর জন্য টাকা দিতে রাজি। এই সংকেতগুলো নির্মাতাদের বুঝতে সাহায্য করে একটা সমস্যা সমাধান করার মতো কিনা — মাস ধরে বানানোর আগেই।',
            ],
            [
                'question' => 'How do I become a builder?',
                'question_bn' => 'আমি কীভাবে নির্মাতা হব?',
                'answer' => "You don't need a special role or registration. Find a published problem you believe you can solve and commit to building it. You can be a developer, founder, designer, agency, student, or simply someone who knows how to make things happen.",
                'answer_bn' => 'কোনো বিশেষ ভূমিকা বা নিবন্ধনের দরকার নেই। এমন একটা প্রকাশিত সমস্যা খুঁজুন যা আপনি সমাধান করতে পারবেন বলে মনে করেন, আর সেটা বানানোর প্রতিশ্রুতি দিন। আপনি একজন ডেভেলপার, ফাউন্ডার, ডিজাইনার, এজেন্সি, শিক্ষার্থী, অথবা স্রেফ এমন কেউ হতে পারেন যিনি কাজ সম্পন্ন করতে জানেন।',
            ],
            [
                'question' => 'Is my validation signal or budget shown publicly?',
                'question_bn' => 'আমার যাচাইকরণ সংকেত বা বাজেট কি প্রকাশ্যে দেখানো হয়?',
                'answer' => 'No. Individual signals and budget figures are never shown publicly — only aggregate counts (e.g. "12 people have this problem") are visible on a problem\'s page.',
                'answer_bn' => 'না। ব্যক্তিগত সংকেত এবং বাজেটের সংখ্যা কখনো প্রকাশ্যে দেখানো হয় না — শুধুমাত্র সামষ্টিক সংখ্যা (যেমন "১২ জনের এই সমস্যা আছে") একটি সমস্যার পাতায় দৃশ্যমান।',
            ],
            [
                'question' => 'Can I submit a solution to a problem?',
                'question_bn' => 'আমি কি একটি সমস্যার সমাধান জমা দিতে পারি?',
                'answer' => 'Yes — from any published problem\'s page, use "I have a solution" to submit yours. No prior builder commitment is required first.',
                'answer_bn' => 'হ্যাঁ — যেকোনো প্রকাশিত সমস্যার পাতা থেকে, আপনার সমাধান জমা দিতে "আমার একটি সমাধান আছে" ব্যবহার করুন। প্রথমে কোনো পূর্ববর্তী নির্মাতা প্রতিশ্রুতির প্রয়োজন নেই।',
            ],
        ];

        foreach ($faqs as $index => $faq) {
            Faq::create([
                ...$faq,
                'sort_order' => $index,
                'status' => Faq::STATUS_ACTIVE,
            ]);
        }
    }
}
