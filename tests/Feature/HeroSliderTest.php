<?php

namespace Tests\Feature;

use App\Filament\Pages\Settings\ManageHero;
use App\Models\User;
use App\Settings\HeroSettings;
use App\Support\HomeImages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** The home hero is a slider managed from the dashboard (one slide looks exactly like the old hero). */
class HeroSliderTest extends TestCase
{
    use RefreshDatabase;

    private function slide(array $over = []): array
    {
        return array_merge([
            'media_type' => 'image', 'image' => null, 'video' => null, 'video_mobile' => null, 'grayscale' => true,
            'eyebrow' => ['ar' => 'عنوان صغير', 'en' => 'Small'], 'line1' => ['ar' => 'السطر الأول', 'en' => 'First line'],
            'line2' => ['ar' => 'الثاني', 'en' => 'second'], 'sub' => ['ar' => '', 'en' => ''], 'body' => ['ar' => 'فقرة', 'en' => 'Text'],
            'primary_text' => ['ar' => 'ابدأ', 'en' => 'Start'], 'primary_url' => 'start-project',
            'secondary_text' => ['ar' => 'البروفايل', 'en' => 'Profile'], 'secondary_url' => null,
        ], $over);
    }

    private function useSlides(array $slides): void
    {
        $settings = app(HeroSettings::class);
        $settings->slides = $slides;
        $settings->interval = 6;
        $settings->save();
    }

    public function test_the_migrated_hero_is_one_slide_without_slider_controls(): void
    {
        $settings = app(HeroSettings::class);
        $this->assertCount(1, $settings->slides);
        $this->assertSame('video', $settings->slides[0]['media_type']);

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('<h1 class="hero__h" id="hero-h">', $html);
        $this->assertStringContainsString('data-hero-video', $html);
        $this->assertStringNotContainsString('data-hero-slider', $html);
        $this->assertStringNotContainsString('class="hero__nav"', $html);
    }

    public function test_a_local_image_gets_a_smaller_copy_without_replacing_the_upload(): void
    {
        $disk = Storage::fake('public');
        $path = 'settings/hero/slide.png';
        $original = file_get_contents(public_path('assets/img/about/hulul-studio.png'));
        $disk->put($path, $original);
        $this->useSlides([$this->slide(['media_type' => 'image', 'image' => $path])]);
        $this->assertSame($disk->url($path), HomeImages::heroUrl($path));

        $this->artisan('front:hero-images')->assertSuccessful();
        $copy = $path.'.'.filemtime($disk->path($path)).'.webp';
        $this->assertSame($original, $disk->get($path));
        $this->assertSame('image/webp', getimagesize($disk->path($copy))['mime']);
        $this->assertLessThan(strlen($original), $disk->size($copy));
        $this->assertSame(0, HomeImages::prepareHero());
        $this->get('/')->assertOk()
            ->assertSee('as="image" href="'.$disk->url($copy).'"', false)
            ->assertSee('src="'.$disk->url($copy).'"', false);
    }

    public function test_a_video_slide_shows_no_picture_before_the_video(): void
    {
        $this->useSlides([$this->slide(['media_type' => 'video', 'video' => 'https://example.com/a.mp4', 'poster' => 'https://example.com/old-poster.jpg'])]);

        $page = $this->get('/')->assertOk()->getContent();
        $html = substr($page, strpos($page, '<section class="hero'), 4000);
        $this->assertStringContainsString('data-src-desktop="https://example.com/a.mp4"', $html);
        $this->assertStringNotContainsString('old-poster.jpg', $html, 'a poster left in old settings is not used');
        $this->assertStringNotContainsString('poster=', $html);
        $this->assertStringNotContainsString('rel="preload" as="image"', $page);
    }

    public function test_several_slides_render_as_a_slider(): void
    {
        $this->useSlides([
            $this->slide(['media_type' => 'video', 'video' => 'https://example.com/a.mp4']),
            $this->slide(['image' => 'settings/hero/b.jpg', 'grayscale' => false, 'line1' => ['ar' => 'شريحة ثانية', 'en' => 'Second slide'], 'secondary_url' => 'about']),
        ]);

        $html = $this->get('/ar')->assertOk()->getContent();
        $this->assertStringContainsString('data-hero-slider', $html);
        $this->assertStringContainsString('--hero-interval: 6s', $html);
        $this->assertSame(1, substr_count($html, '<h1'), 'only the first slide is the page heading');
        $this->assertStringContainsString('<h2 class="hero__h"><span>شريحة ثانية</span>', $html);
        $this->assertStringContainsString('hero__slide--color', $html);
        $this->assertStringContainsString('/storage/settings/hero/b.jpg', $html);
        $this->assertSame(2, substr_count($html, 'data-slide-to='));
        $this->assertStringContainsString('aria-hidden="true" inert', $html);
        $this->assertMatchesRegularExpression('#href="[^"]*/about"\s*>البروفايل#', $html, 'an inner second link opens in the same tab');
    }

    public function test_slides_are_saved_from_the_dashboard(): void
    {
        Storage::fake('public');
        Role::findOrCreate('super_admin', 'web');
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        $page = Livewire::actingAs($admin)->test(ManageHero::class);
        $slides = $page->get('data.slides');
        $first = array_key_first($slides);

        $page->set('data.slides', [
            $first => $slides[$first],
            'new-image' => array_merge($this->slide(), ['image' => [], 'image__url' => null]),
            'new-video' => array_merge($this->slide(['media_type' => 'video', 'line1' => ['ar' => 'فيديو', 'en' => 'Video']]), [
                'video__url' => 'https://example.com/clip.mp4', 'video_mobile__url' => null,
                // a poster from before the field was removed: must not be kept
                'poster' => 'settings/hero/old-poster.jpg',
                // left over from when this slide was an image: must not be kept
                'image__url' => 'https://example.com/old.jpg',
            ]),
        ])->set('data.slides.new-image.image', [UploadedFile::fake()->image('slide.jpg', 1920, 1080)])
            ->set('data.interval', 9)->call('save')->assertHasNoFormErrors();

        $saved = app(HeroSettings::class)->refresh();
        $this->assertSame(9, $saved->interval);
        $this->assertCount(3, $saved->slides);
        $this->assertSame('https://videos.pexels.com/video-files/9808528/9808528-hd_1366_720_25fps.mp4', $saved->slides[0]['video'], 'outside links survive a save');
        $this->assertStringStartsWith('settings/hero/', $saved->slides[1]['image']);
        Storage::disk('public')->assertExists($saved->slides[1]['image']);
        $this->assertSame('https://example.com/clip.mp4', $saved->slides[2]['video']);
        $this->assertNull($saved->slides[2]['image']);
        $this->assertArrayNotHasKey('video__url', $saved->slides[2]);
        $this->assertArrayNotHasKey('poster', $saved->slides[2]);
    }

    public function test_at_least_one_slide_is_required(): void
    {
        Role::findOrCreate('super_admin', 'web');
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        Livewire::actingAs($admin)->test(ManageHero::class)
            ->set('data.slides', [])->call('save')->assertHasFormErrors(['slides']);
    }
}
