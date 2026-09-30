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
                'answer' => 'Jogaar Bangladesh is a platform that surfaces real, everyday business problems in Bangladesh and connects them with the builders working on solutions.',
                'answer_bn' => 'জোগাড় বাংলাদেশ একটি প্ল্যাটফর্ম যা বাংলাদেশের বাস্তব, প্রতিদিনের ব্যবসায়িক সমস্যাগুলো তুলে ধরে এবং সেগুলোকে সমাধানকারী নির্মাতাদের সাথে সংযুক্ত করে।',
            ],
            [
                'question' => 'How do I submit a problem?',
                'question_bn' => 'আমি কীভাবে একটি সমস্যা জমা দেব?',
                'answer' => 'Create an account, then use the "Submit a Problem" form to describe a real problem you or your business has faced. You just write it in your own words — structuring happens after submission.',
                'answer_bn' => 'একটি অ্যাকাউন্ট তৈরি করুন, তারপর "সমস্যা জমা দিন" ফর্ম ব্যবহার করে আপনার বা আপনার ব্যবসার মুখোমুখি হওয়া একটি বাস্তব সমস্যা বর্ণনা করুন। আপনি শুধু নিজের ভাষায় লিখুন — কাঠামোবদ্ধকরণ জমা দেওয়ার পরে হয়।',
            ],
            [
                'question' => 'How does community validation work?',
                'question_bn' => 'কমিউনিটি যাচাইকরণ কীভাবে কাজ করে?',
                'answer' => 'Once a problem is published, other users can signal "I have this problem too," "I need a solution," or "I would pay for a solution." These are simple, honest signals — not a score or ranking.',
                'answer_bn' => 'একটি সমস্যা প্রকাশিত হওয়ার পর, অন্য ব্যবহারকারীরা "আমারও এই সমস্যা আছে," "আমার একটি সমাধান দরকার," বা "আমি একটি সমাধানের জন্য টাকা দেব" বলে সংকেত দিতে পারেন। এগুলো সহজ, সৎ সংকেত — কোনো স্কোর বা র‍্যাংকিং নয়।',
            ],
            [
                'question' => 'How do I become a builder?',
                'question_bn' => 'আমি কীভাবে নির্মাতা হব?',
                'answer' => 'There is no special role or registration — simply commit to any published problem via the "I\'m building this" button on its detail page. Anyone with an account can do this, including the problem\'s own submitter.',
                'answer_bn' => 'কোনো বিশেষ ভূমিকা বা নিবন্ধন নেই — কেবল যেকোনো প্রকাশিত সমস্যার বিস্তারিত পাতায় "আমি এটি তৈরি করছি" বাটনে প্রতিশ্রুতি দিন। একটি অ্যাকাউন্ট থাকা যে কেউ এটি করতে পারেন, এমনকি সমস্যাটি জমাদানকারী ব্যক্তিও।',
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
