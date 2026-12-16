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

/** The video under the about section: the default one, or the one uploaded from the dashboard. */
class AboutVideoTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_default_video_shows_until_one_is_uploaded(): void
    {
        foreach (['/', '/ar'] as $url) {
            $this->get($url)->assertOk()
                ->assertSee('assets/video/hulul-about.mp4', false)
                ->assertDontSee('hulul-services-banner.webp', false);
        }
    }

    public function test_a_video_uploaded_from_the_dashboard_replaces_the_default(): void
    {
        Storage::fake('public');
        Role::findOrCreate('super_admin', 'web');
        $user = User::factory()->create();
        $user->assignRole('super_admin');
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::actingAs($user)->test(ManageHome::class)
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
}
