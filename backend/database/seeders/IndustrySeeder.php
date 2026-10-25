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
    /** @var array<string, string> name => bn (slugs unchanged) */
    protected const INDUSTRIES = [
        'Retail & E-commerce' => 'খুচরা ব্যবসা ও ই-কমার্স',
        'Healthcare' => 'স্বাস্থ্যসেবা',
        'Agriculture' => 'কৃষি',
        'Transportation & Logistics' => 'পরিবহন ও লজিস্টিকস',
        'Education' => 'শিক্ষা',
        'Financial Services' => 'আর্থিক সেবা',
    ];

    /**
     * Safe to re-run: matched by slug, only missing rows are created, and
     * `name_bn` is filled in only where it was never translated.
     */
    public function run(): void
    {
        $index = 0;

        foreach (self::INDUSTRIES as $name => $nameBn) {
            $slug = Str::slug($name);
            $industry = Industry::where('slug', $slug)->first();

            if (! $industry) {
                Industry::create([
                    'name' => $name,
                    'name_bn' => $nameBn,
                    'slug' => $slug,
                    'status' => Industry::STATUS_ACTIVE,
                    'sort_order' => $index,
                ]);
            } elseif ($industry->name_bn === null || $industry->name_bn === '' || $industry->name_bn === $industry->name) {
                $industry->update(['name_bn' => $nameBn]);
            }

            $index++;
        }
    }
}
