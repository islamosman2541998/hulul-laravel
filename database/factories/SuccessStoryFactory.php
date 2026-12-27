<?php

namespace Database\Factories;

use App\Models\SuccessStory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SuccessStory>
 */
class SuccessStoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $number = fake()->numberBetween(2, 30);

        return [
            'slug' => fake()->unique()->slug(3),
            'category' => 'business',
            'title' => ['ar' => 'نمو '.$number.' مرات', 'en' => fake()->sentence(5)],
            'sector' => ['ar' => 'قطاع طبي', 'en' => 'Medical'],
            'period' => ['ar' => 'شراكة منذ 2020', 'en' => 'Partner since 2020'],
            'stat' => ['ar' => $number.'x', 'en' => $number.'x'],
            'stat_label' => ['ar' => 'نمو في المبيعات', 'en' => 'growth in sales'],
            'challenge' => ['ar' => 'حضور ضعيف.', 'en' => 'A weak presence.'],
            'solution' => ['ar' => 'خطة تسويق كاملة.', 'en' => 'A full marketing plan.'],
            'result' => ['ar' => 'مبيعات أكثر.', 'en' => 'More sales.'],
            'metrics' => [
                'ar' => [['value' => '30', 'label' => 'في البداية'], ['value' => '150+', 'label' => 'بعد الحملة']],
                'en' => [['value' => '30', 'label' => 'at the start'], ['value' => '150+', 'label' => 'after the campaign']],
            ],
            'status' => 'published',
            'published_at' => now()->subDay(),
            'is_active' => true,
            'sort_order' => 0,
        ];
    }

    public function category(string $category): static
    {
        return $this->state(fn () => ['category' => $category]);
    }

    /** Filled in Arabic only: hidden on the English page. */
    public function arabicOnly(): static
    {
        return $this->state(fn () => ['title' => ['ar' => 'قصة بالعربي فقط']]);
    }
}
