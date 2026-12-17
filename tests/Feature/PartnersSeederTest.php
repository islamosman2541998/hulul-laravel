<?php

namespace Tests\Feature;

use App\Models\Partner;
use App\Settings\HomeSettings;
use Database\Seeders\PartnersSeeder;
use Database\Seeders\RemoveBrokenPartnersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** The partner logos are replaced by the bundled set: old ones gone, new ones white and in number order. */
class PartnersSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_replaces_the_partners_with_the_bundled_logos(): void
    {
        Storage::fake('public');
        $old = Partner::create(['name' => 'Old partner', 'keep_color' => true, 'sort_order' => 1]);
        $old->addMedia(UploadedFile::fake()->image('old.png'))->toMediaCollection('logo');
        $trashed = Partner::create(['name' => 'Trashed partner', 'sort_order' => 2]);
        $trashed->delete();
        $home = app(HomeSettings::class);
        $home->clients_second_row = false;
        $home->save();

        $this->seed(PartnersSeeder::class);

        $files = glob(database_path('data/partners/*.webp'));
        $names = array_map(fn ($f) => basename($f, '.webp'), $files);
        usort($names, 'strnatcmp');

        $this->assertSame(0, Partner::withTrashed()->whereIn('name', ['Old partner', 'Trashed partner'])->count());
        $partners = Partner::query()->ordered()->get();
        $this->assertCount(count($names), $partners);
        $this->assertSame(array_map(fn ($n) => "Partner {$n}", $names), $partners->pluck('name')->all());
        $this->assertSame(['Partner 1', 'Partner 1-1', 'Partner 1-2', 'Partner 1-4'], $partners->take(4)->pluck('name')->all());
        $this->assertCount(84, $partners);
        $this->assertTrue($partners->every(fn (Partner $p) => ! $p->keep_color && $p->is_active && $p->getFirstMedia('logo')));
        $this->assertSame(['1', '2'], $partners->pluck('marquee_row')->unique()->sort()->values()->all());
        $this->assertTrue(app(HomeSettings::class)->clients_second_row);

        // the home page shows both rows, the logos white (no "is-color"), the first logo first
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringNotContainsString('<li class="is-color"', $html);
        $this->assertSame(2, substr_count($html, 'class="marquee'.'"') + substr_count($html, 'class="marquee marquee--rev"'));
    }

    public function test_the_broken_logos_are_removed_from_an_existing_set(): void
    {
        Storage::fake('public');
        $keep = Partner::create(['name' => 'Partner 2', 'sort_order' => 1]);
        $keep->addMedia(UploadedFile::fake()->image('2.webp'))->toMediaCollection('logo');
        foreach (RemoveBrokenPartnersSeeder::FILES as $i => $file) {
            // renamed in the dashboard: still found by its logo file
            $p = Partner::create(['name' => "Renamed {$i}", 'url' => 'https://example.com', 'sort_order' => $i + 2]);
            $p->addMedia(UploadedFile::fake()->image($file))->toMediaCollection('logo');
        }

        $this->seed(RemoveBrokenPartnersSeeder::class);
        $this->seed(RemoveBrokenPartnersSeeder::class);

        $this->assertSame(['Partner 2'], Partner::withTrashed()->pluck('name')->all());
        $this->assertNotNull($keep->fresh()->getFirstMedia('logo'));
    }
}
