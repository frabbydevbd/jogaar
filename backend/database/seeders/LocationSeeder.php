<?php

namespace Database\Seeders;

use App\Models\Location;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * All 8 divisions and 64 districts of Bangladesh with Bangla names, plus a
 * few upazilas — see docs/DATABASE_DESIGN.md. Upazilas (~495) are not all
 * here: the rest come in through the submit form's "Others" option, which
 * an admin approves into a real location (ProblemSuggestionService), or
 * the admin Locations screen.
 *
 * Safe to re-run on a live database: a row is matched by its slug (slugs
 * are unchanged from the earlier dev dataset, so existing URLs and problem
 * links keep working), only missing rows are created, and `name_bn` is
 * filled in only where it was never translated (still equal to `name`) —
 * an admin's own edits are never overwritten.
 */
class LocationSeeder extends Seeder
{
    /**
     * division => [bn, districts => [district => [bn, upazilas => [upazila => bn]]]]
     *
     * @var array<string, array{0: string, 1: array<string, array{0: string, 1: array<string, string>}>}>
     */
    protected const TREE = [
        'Barishal' => ['বরিশাল', [
            'Barguna' => ['বরগুনা', []],
            'Barishal' => ['বরিশাল', []],
            'Bhola' => ['ভোলা', []],
            'Jhalokati' => ['ঝালকাঠি', []],
            'Patuakhali' => ['পটুয়াখালী', []],
            'Pirojpur' => ['পিরোজপুর', []],
        ]],
        'Chattogram' => ['চট্টগ্রাম', [
            'Bandarban' => ['বান্দরবান', []],
            'Brahmanbaria' => ['ব্রাহ্মণবাড়িয়া', []],
            'Chandpur' => ['চাঁদপুর', []],
            'Chattogram' => ['চট্টগ্রাম', ['Patiya' => 'পটিয়া', 'Sitakunda' => 'সীতাকুণ্ড']],
            "Cox's Bazar" => ['কক্সবাজার', ['Teknaf' => 'টেকনাফ', 'Ukhia' => 'উখিয়া']],
            'Cumilla' => ['কুমিল্লা', []],
            'Feni' => ['ফেনী', []],
            'Khagrachhari' => ['খাগড়াছড়ি', []],
            'Lakshmipur' => ['লক্ষ্মীপুর', []],
            'Noakhali' => ['নোয়াখালী', []],
            'Rangamati' => ['রাঙ্গামাটি', []],
        ]],
        'Dhaka' => ['ঢাকা', [
            'Dhaka' => ['ঢাকা', ['Savar' => 'সাভার', 'Dhamrai' => 'ধামরাই']],
            'Faridpur' => ['ফরিদপুর', []],
            'Gazipur' => ['গাজীপুর', ['Kaliakair' => 'কালিয়াকৈর', 'Sreepur' => 'শ্রীপুর']],
            'Gopalganj' => ['গোপালগঞ্জ', []],
            'Kishoreganj' => ['কিশোরগঞ্জ', []],
            'Madaripur' => ['মাদারীপুর', []],
            'Manikganj' => ['মানিকগঞ্জ', []],
            'Munshiganj' => ['মুন্সিগঞ্জ', []],
            'Narayanganj' => ['নারায়ণগঞ্জ', []],
            'Narsingdi' => ['নরসিংদী', []],
            'Rajbari' => ['রাজবাড়ী', []],
            'Shariatpur' => ['শরীয়তপুর', []],
            'Tangail' => ['টাঙ্গাইল', []],
        ]],
        'Khulna' => ['খুলনা', [
            'Bagerhat' => ['বাগেরহাট', []],
            'Chuadanga' => ['চুয়াডাঙ্গা', []],
            'Jashore' => ['যশোর', []],
            'Jhenaidah' => ['ঝিনাইদহ', []],
            'Khulna' => ['খুলনা', []],
            'Kushtia' => ['কুষ্টিয়া', []],
            'Magura' => ['মাগুরা', []],
            'Meherpur' => ['মেহেরপুর', []],
            'Narail' => ['নড়াইল', []],
            'Satkhira' => ['সাতক্ষীরা', []],
        ]],
        'Mymensingh' => ['ময়মনসিংহ', [
            'Jamalpur' => ['জামালপুর', []],
            'Mymensingh' => ['ময়মনসিংহ', []],
            'Netrokona' => ['নেত্রকোণা', []],
            'Sherpur' => ['শেরপুর', []],
        ]],
        'Rajshahi' => ['রাজশাহী', [
            'Bogura' => ['বগুড়া', []],
            'Chapai Nawabganj' => ['চাঁপাইনবাবগঞ্জ', []],
            'Joypurhat' => ['জয়পুরহাট', []],
            'Naogaon' => ['নওগাঁ', []],
            'Natore' => ['নাটোর', []],
            'Pabna' => ['পাবনা', []],
            'Rajshahi' => ['রাজশাহী', []],
            'Sirajganj' => ['সিরাজগঞ্জ', []],
        ]],
        'Rangpur' => ['রংপুর', [
            'Dinajpur' => ['দিনাজপুর', []],
            'Gaibandha' => ['গাইবান্ধা', []],
            'Kurigram' => ['কুড়িগ্রাম', []],
            'Lalmonirhat' => ['লালমনিরহাট', []],
            'Nilphamari' => ['নীলফামারী', []],
            'Panchagarh' => ['পঞ্চগড়', []],
            'Rangpur' => ['রংপুর', []],
            'Thakurgaon' => ['ঠাকুরগাঁও', []],
        ]],
        'Sylhet' => ['সিলেট', [
            'Habiganj' => ['হবিগঞ্জ', []],
            'Moulvibazar' => ['মৌলভীবাজার', []],
            'Sunamganj' => ['সুনামগঞ্জ', []],
            'Sylhet' => ['সিলেট', []],
        ]],
    ];

    public function run(): void
    {
        $divisionOrder = 0;

        foreach (self::TREE as $divisionName => [$divisionBn, $districts]) {
            $division = $this->upsert(Str::slug($divisionName.'-division'), [
                'name' => $divisionName,
                'name_bn' => $divisionBn,
                'type' => Location::TYPE_DIVISION,
                'parent_id' => null,
                'sort_order' => $divisionOrder++,
            ]);

            $districtOrder = 0;

            foreach ($districts as $districtName => [$districtBn, $upazilas]) {
                $district = $this->upsert(Str::slug($divisionName.'-'.$districtName.'-district'), [
                    'name' => $districtName,
                    'name_bn' => $districtBn,
                    'type' => Location::TYPE_DISTRICT,
                    'parent_id' => $division->id,
                    'sort_order' => $districtOrder++,
                ]);

                $upazilaOrder = 0;

                foreach ($upazilas as $upazilaName => $upazilaBn) {
                    $this->upsert(Str::slug($districtName.'-'.$upazilaName.'-upazila'), [
                        'name' => $upazilaName,
                        'name_bn' => $upazilaBn,
                        'type' => Location::TYPE_UPAZILA,
                        'parent_id' => $district->id,
                        'sort_order' => $upazilaOrder++,
                    ]);
                }
            }
        }
    }

    /**
     * Create the location if its slug is new; otherwise only fill in a
     * missing Bangla name (one still equal to the English name).
     *
     * @param  array<string, mixed>  $attributes
     */
    protected function upsert(string $slug, array $attributes): Location
    {
        $location = Location::where('slug', $slug)->first();

        if (! $location) {
            return Location::create([...$attributes, 'slug' => $slug, 'status' => Location::STATUS_ACTIVE]);
        }

        if ($location->name_bn === null || $location->name_bn === '' || $location->name_bn === $location->name) {
            $location->update(['name_bn' => $attributes['name_bn']]);
        }

        return $location;
    }
}
