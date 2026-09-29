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
    public function run(): void
    {
        $tree = [
            'E-commerce' => ['Online Shopping', 'Delivery', 'Returns', 'Payments'],
            'Healthcare' => ['Doctor Appointments', 'Medicine Delivery'],
            'Transportation' => ['Ride Sharing', 'Public Transport'],
            'Education' => [],
        ];

        $sortOrder = 0;

        foreach ($tree as $parentName => $children) {
            $parent = Category::create([
                'name' => $parentName,
                'name_bn' => $parentName,
                'slug' => Str::slug($parentName),
                'status' => Category::STATUS_ACTIVE,
                'sort_order' => $sortOrder++,
            ]);

            $childSortOrder = 0;

            foreach ($children as $childName) {
                Category::create([
                    'name' => $childName,
                    'name_bn' => $childName,
                    'slug' => Str::slug($parentName.'-'.$childName),
                    'parent_id' => $parent->id,
                    'status' => Category::STATUS_ACTIVE,
                    'sort_order' => $childSortOrder++,
                ]);
            }
        }
    }
}
