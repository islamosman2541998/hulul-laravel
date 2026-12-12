<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\User;
use App\Settings\ScriptsSettings;
use App\Settings\TrackingSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MarketingTrackingTest extends TestCase
{
    use RefreshDatabase;

    public function test_tracking_and_custom_scripts_wait_for_cookie_consent(): void
    {
        $tracking = app(TrackingSettings::class);
        $tracking->platforms = array_replace($tracking->platforms, ['ga4' => ['enabled' => true, 'id' => 'G-TEST123']]);
        $tracking->save();

        $scripts = app(ScriptsSettings::class);
        $scripts->slots = array_replace($scripts->slots, ['head_end' => ['enabled' => true, 'code' => '<script>window.marketingTest=1</script>']]);
        $scripts->save();

        $this->get('/')->assertOk()
            ->assertSee('data-consent-banner', escape: false)
            ->assertDontSee('gtag/js?id=G-TEST123', escape: false)
            ->assertDontSee('window.marketingTest=1', escape: false);

        $accepted = $this->withHeader('Cookie', 'hulul_tracking_consent=accepted')
            ->get('/')->assertOk()
            ->assertSee('gtag/js?id=G-TEST123', escape: false)
            ->assertSee('window.marketingTest=1', escape: false);
        $this->assertSame(1, substr_count($accepted->getContent(), 'gtag/js?id=G-TEST123'));
    }

    public function test_page_scripts_only_render_on_their_page_and_never_in_dashboard(): void
    {
        $tracking = app(TrackingSettings::class);
        $tracking->cookie_banner_enabled = false;
        $tracking->platforms = array_replace($tracking->platforms, ['ga4' => ['enabled' => true, 'id' => 'G-TEST123']]);
        $tracking->save();

        $page = Page::query()->create([
            'key' => 'contact',
            'title' => ['ar' => 'تواصل', 'en' => 'Contact'],
            'marketing_head_script' => '<script>window.contactPageOnly=1</script>',
        ]);

        $this->get('/contact')->assertOk()->assertSee('window.contactPageOnly=1', escape: false);
        $this->get('/')->assertOk()->assertDontSee('window.contactPageOnly=1', escape: false);

        Role::findOrCreate('super_admin', 'web');
        $user = User::factory()->create();
        $user->assignRole('super_admin');
        $this->actingAs($user)->get('/admin')->assertOk()
            ->assertDontSee('window.contactPageOnly=1', escape: false)
            ->assertDontSee('G-TEST123', escape: false);
        $this->get('/admin/manage-tracking')->assertOk();
        $this->get('/admin/manage-scripts')->assertOk();
        $this->get('/admin/pages/'.$page->id.'/edit')->assertOk();

        Role::findOrCreate('editor', 'web');
        $editor = User::factory()->create();
        $editor->assignRole('editor');
        $this->actingAs($editor)->get('/admin/manage-tracking')->assertForbidden();
        $this->get('/admin/manage-scripts')->assertForbidden();
    }
}
