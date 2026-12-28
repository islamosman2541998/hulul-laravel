<?php

namespace Tests\Feature;

use App\Filament\Pages\Settings\ManageHome;
use App\Models\User;
use App\Settings\HomeSettings;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** The banner under the about section: an image per language (default) or the video, set from the dashboard. */
class AboutVideoTest extends TestCase
{
    use RefreshDatabase;

    public function test_no_banner_by_default_and_the_image_of_each_language_when_chosen(): void
    {
        $this->get('/ar')->assertOk()->assertDontSee('class="wrap we__wide', false)->assertDontSee('hulul-work-banner', false);

        $home = app(HomeSettings::class);
        $home->about_media = 'image';
        $home->save();

        $this->get('/')->assertOk()
            ->assertSee('assets/img/about/hulul-work-banner-en.webp', false)
            ->assertDontSee('hulul-work-banner-ar.webp', false)
            ->assertDontSee('assets/video/hulul-about.mp4', false);
        $this->get('/ar')->assertOk()
            ->assertSee('assets/img/about/hulul-work-banner-ar.webp', false)
            ->assertDontSee('hulul-work-banner-en.webp', false);
    }

    public function test_images_uploaded_from_the_dashboard_replace_the_defaults(): void
    {
        Storage::fake('public');
        Livewire::actingAs($this->admin())->test(ManageHome::class)
            ->set('data.about_media', 'image')
            ->set('data.about_image_ar', [UploadedFile::fake()->image('ar.webp', 2000, 866)])
            ->set('data.about_image_en__url', 'https://cdn.example.com/en.webp')
            ->call('save')
            ->assertHasNoFormErrors();

        $home = app(HomeSettings::class);
        $this->assertStringStartsWith('settings/about/', $home->about_image_ar);
        $this->get('/ar')->assertOk()->assertSee(Storage::disk('public')->url($home->about_image_ar), false);
        $this->get('/')->assertOk()->assertSee('src="https://cdn.example.com/en.webp"', false);
    }

    public function test_a_video_uploaded_from_the_dashboard_replaces_the_default(): void
    {
        Storage::fake('public');
        $user = $this->admin();

        Livewire::actingAs($user)->test(ManageHome::class)
            ->set('data.about_media', 'video')
            ->set('data.about_video__url', 'https://cdn.example.com/about.mp4')
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('https://cdn.example.com/about.mp4', app(HomeSettings::class)->about_video);
        $this->get('/ar')->assertOk()
            ->assertSee('src="https://cdn.example.com/about.mp4"', false)
            ->assertDontSee('assets/video/hulul-about.mp4', false);

        $file = UploadedFile::fake()->create('about.mp4', 300, 'video/mp4');
        Livewire::actingAs($user)->test(ManageHome::class)
            ->set('data.about_video__url', null)
            ->set('data.about_video', [$file])
            ->call('save')
            ->assertHasNoFormErrors();

        $stored = app(HomeSettings::class)->about_video;
        $this->assertStringStartsWith('settings/about/', $stored);
        Storage::disk('public')->assertExists($stored);
        $this->get('/')->assertOk()->assertSee(Storage::disk('public')->url($stored), false);
    }

    private function admin(): User
    {
        Role::findOrCreate('super_admin', 'web');
        $user = User::factory()->create();
        $user->assignRole('super_admin');
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        return $user;
    }
}
