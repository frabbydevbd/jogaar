<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Small representative dataset for local development/testing — not the
 * full category taxonomy. See docs/DATABASE_DESIGN.md.
 */
class CategorySeeder extends Seeder
{
    /**
     * parent => [bn, children => [child => bn]]. Slugs are unchanged from
     * the original dataset.
     *
     * @var array<string, array{0: string, 1: array<string, string>}>
     */
    protected const TREE = [
        'E-commerce' => ['ই-কমার্স', [
            'Online Shopping' => 'অনলাইন কেনাকাটা',
            'Delivery' => 'ডেলিভারি',
            'Returns' => 'পণ্য ফেরত',
            'Payments' => 'পেমেন্ট',
        ]],
        'Healthcare' => ['স্বাস্থ্যসেবা', [
            'Doctor Appointments' => 'ডাক্তারের অ্যাপয়েন্টমেন্ট',
            'Medicine Delivery' => 'ওষুধ ডেলিভারি',
        ]],
        'Transportation' => ['যাতায়াত', [
            'Ride Sharing' => 'রাইড শেয়ারিং',
            'Public Transport' => 'গণপরিবহন',
        ]],
        'Education' => ['শিক্ষা', []],
    ];

    /**
     * Safe to re-run: matched by slug, only missing rows are created, and
     * `name_bn` is filled in only where it was never translated.
     */
    public function run(): void
    {
        $sortOrder = 0;

        foreach (self::TREE as $parentName => [$parentBn, $children]) {
            $parent = $this->upsert(Str::slug($parentName), [
                'name' => $parentName,
                'name_bn' => $parentBn,
                'sort_order' => $sortOrder++,
            ]);

            $childSortOrder = 0;

            foreach ($children as $childName => $childBn) {
                $this->upsert(Str::slug($parentName.'-'.$childName), [
                    'name' => $childName,
                    'name_bn' => $childBn,
                    'parent_id' => $parent->id,
                    'sort_order' => $childSortOrder++,
                ]);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function upsert(string $slug, array $attributes): Category
    {
        $category = Category::where('slug', $slug)->first();

        if (! $category) {
            return Category::create([...$attributes, 'slug' => $slug, 'status' => Category::STATUS_ACTIVE]);
        }

        if ($category->name_bn === null || $category->name_bn === '' || $category->name_bn === $category->name) {
            $category->update(['name_bn' => $attributes['name_bn']]);
        }

        return $category;
    }
}
