<?php

namespace Database\Seeders;

use App\Models\Industry;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Small representative dataset for local development/testing — not the
 * full industry list. See docs/DATABASE_DESIGN.md.
 */
class IndustrySeeder extends Seeder
{
    public function run(): void
    {
        $industries = [
            'Retail & E-commerce',
            'Healthcare',
            'Agriculture',
            'Transportation & Logistics',
            'Education',
            'Financial Services',
        ];

        foreach ($industries as $index => $name) {
            Industry::create([
                'name' => $name,
                'name_bn' => $name,
                'slug' => Str::slug($name),
                'status' => Industry::STATUS_ACTIVE,
                'sort_order' => $index,
            ]);
        }
    }
}
