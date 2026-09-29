<?php

namespace Database\Factories;

use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Location>
 */
class LocationFactory extends Factory
{
    /**
     * Defaults to a division (the only type with no required parent).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = ucfirst(fake()->unique()->word());

        return [
            'name' => $name,
            'name_bn' => $name,
            'slug' => Str::slug($name),
            'type' => Location::TYPE_DIVISION,
            'parent_id' => null,
            'status' => Location::STATUS_ACTIVE,
            'sort_order' => 0,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['status' => Location::STATUS_INACTIVE]);
    }

    public function district(Location $division): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => Location::TYPE_DISTRICT,
            'parent_id' => $division->id,
        ]);
    }

    public function upazila(Location $district): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => Location::TYPE_UPAZILA,
            'parent_id' => $district->id,
        ]);
    }
}
