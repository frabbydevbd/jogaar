<?php

namespace Tests\Feature\ReferenceData;

use App\Models\Category;
use App\Models\Industry;
use App\Models\Location;
use Database\Seeders\CategorySeeder;
use Database\Seeders\IndustrySeeder;
use Database\Seeders\LocationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReferenceDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_divisions_and_districts_are_seeded_with_bangla_names(): void
    {
        $this->seed(LocationSeeder::class);

        $this->assertSame(8, Location::where('type', Location::TYPE_DIVISION)->count());
        $this->assertSame(64, Location::where('type', Location::TYPE_DISTRICT)->count());
        $this->assertSame(0, Location::whereColumn('name_bn', 'name')->count());

        $sylhet = Location::where('slug', 'sylhet-sylhet-district')->firstOrFail();
        $this->assertSame('সিলেট', $sylhet->name_bn);
        $this->assertSame('sylhet-division', $sylhet->parent->slug);
    }

    public function test_existing_slugs_are_kept_so_old_links_still_work(): void
    {
        $this->seed(LocationSeeder::class);

        foreach (['dhaka-division', 'dhaka-dhaka-district', 'dhaka-savar-upazila', 'chattogram-coxs-bazar-district', 'coxs-bazar-teknaf-upazila'] as $slug) {
            $this->assertNotNull(Location::where('slug', $slug)->first(), $slug);
        }
    }

    public function test_reseeding_is_idempotent_and_never_overwrites_an_admin_translation(): void
    {
        $this->seed([LocationSeeder::class, CategorySeeder::class, IndustrySeeder::class]);

        $before = [Location::count(), Category::count(), Industry::count()];

        Location::where('slug', 'dhaka-division')->update(['name_bn' => 'ঢাকা বিভাগ']);
        // A row left untranslated by an older seed gets its Bangla name filled in.
        Category::where('slug', 'healthcare')->update(['name_bn' => 'Healthcare']);

        $this->seed([LocationSeeder::class, CategorySeeder::class, IndustrySeeder::class]);

        $this->assertSame($before, [Location::count(), Category::count(), Industry::count()]);
        $this->assertSame('ঢাকা বিভাগ', Location::where('slug', 'dhaka-division')->value('name_bn'));
        $this->assertSame('স্বাস্থ্যসেবা', Category::where('slug', 'healthcare')->value('name_bn'));
        $this->assertSame('কৃষি', Industry::where('slug', 'agriculture')->value('name_bn'));
    }
}
