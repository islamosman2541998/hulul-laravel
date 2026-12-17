<?php

namespace Tests\Feature;

use App\Filament\Pages\Settings\ManageHome;
use App\Models\Partner;
use App\Models\User;
use App\Settings\HomeSettings;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Partner logos: the moving strip, or (dashboard switch) a fixed grid of the first N logos. */
class ClientsLayoutTest extends TestCase
{
    use RefreshDatabase;

    private function partners(int $n): void
    {
        Storage::fake('public');
        for ($i = 1; $i <= $n; $i++) {
            $p = Partner::create(['name' => "Logo {$i}", 'sort_order' => $i]);
            $p->addMedia(UploadedFile::fake()->image("{$i}.png"))->toMediaCollection('logo');
        }
    }

    public function test_the_strip_shows_by_default(): void
    {
        $this->partners(3);

        $this->get('/')->assertOk()->assertSee('class="marquee', false)->assertDontSee('data-lgrid', false);
    }

    public function test_the_grid_shows_the_first_logos_only(): void
    {
        $this->partners(6);
        $home = app(HomeSettings::class);
        $home->clients_layout = 'grid';
        $home->clients_grid_count = 4;
        $home->save();

        foreach (['/', '/ar'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertStringContainsString('data-lgrid', $html);
            $this->assertStringNotContainsString('class="marquee', $html);
            $this->assertSame(4, substr_count($html, 'alt="Logo '));
            $this->assertMatchesRegularExpression('/alt="Logo 1".*alt="Logo 2".*alt="Logo 3".*alt="Logo 4"/s', $html);
            $this->assertStringNotContainsString('alt="Logo 5"', $html);
        }
    }

    public function test_the_dashboard_switches_the_layout(): void
    {
        Role::findOrCreate('super_admin', 'web');
        $user = User::factory()->create();
        $user->assignRole('super_admin');
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::actingAs($user)->test(ManageHome::class)
            ->set('data.clients_layout', 'grid')
            ->set('data.clients_grid_count', '40')
            ->call('save')
            ->assertHasNoFormErrors();

        $home = app(HomeSettings::class);
        $this->assertSame('grid', $home->clients_layout);
        $this->assertSame(40, $home->clients_grid_count);
    }
}
