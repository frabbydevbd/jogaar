<?php

namespace Database\Seeders;

use App\Models\Location;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Small representative Bangladesh division/district/upazila dataset for
 * local development/testing — NOT the full geographic dataset. The
 * production dataset is imported separately; see docs/DATABASE_DESIGN.md.
 */
class LocationSeeder extends Seeder
{
    public function run(): void
    {
        $tree = [
            'Dhaka' => [
                'Dhaka' => ['Savar', 'Dhamrai'],
                'Gazipur' => ['Kaliakair', 'Sreepur'],
            ],
            'Chattogram' => [
                'Chattogram' => ['Patiya', 'Sitakunda'],
                "Cox's Bazar" => ['Teknaf', 'Ukhia'],
            ],
        ];

        $sortOrder = 0;

        foreach ($tree as $divisionName => $districts) {
            $division = Location::create([
                'name' => $divisionName,
                'name_bn' => $divisionName,
                'slug' => Str::slug($divisionName.'-division'),
                'type' => Location::TYPE_DIVISION,
                'status' => Location::STATUS_ACTIVE,
                'sort_order' => $sortOrder++,
            ]);

            $districtSortOrder = 0;

            foreach ($districts as $districtName => $upazilas) {
                $district = Location::create([
                    'name' => $districtName,
                    'name_bn' => $districtName,
                    'slug' => Str::slug($divisionName.'-'.$districtName.'-district'),
                    'type' => Location::TYPE_DISTRICT,
                    'parent_id' => $division->id,
                    'status' => Location::STATUS_ACTIVE,
                    'sort_order' => $districtSortOrder++,
                ]);

                $upazilaSortOrder = 0;

                foreach ($upazilas as $upazilaName) {
                    Location::create([
                        'name' => $upazilaName,
                        'name_bn' => $upazilaName,
                        'slug' => Str::slug($districtName.'-'.$upazilaName.'-upazila'),
                        'type' => Location::TYPE_UPAZILA,
                        'parent_id' => $district->id,
                        'status' => Location::STATUS_ACTIVE,
                        'sort_order' => $upazilaSortOrder++,
                    ]);
                }
            }
        }
    }
}
