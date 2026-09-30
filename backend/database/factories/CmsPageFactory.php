<?php

namespace Database\Factories;

use App\Models\CmsPage;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<CmsPage>
 */
class CmsPageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = ucfirst(fake()->unique()->words(3, true));

        return [
            'title' => $title,
            'title_bn' => $title,
            'slug' => Str::slug($title),
            'body' => fake()->paragraphs(3, true),
            'body_bn' => fake()->paragraphs(3, true),
            'meta_title' => null,
            'meta_description' => null,
            'status' => CmsPage::STATUS_DRAFT,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => CmsPage::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);
    }
}
