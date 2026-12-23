<?php

namespace Tests\Feature;

use App\Filament\Pages\Settings\ManageGeneral;
use App\Filament\Pages\Settings\ManageHero;
use App\Models\User;
use App\Settings\GeneralSettings;
use App\Settings\HeroSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** The hero "Case study" button sits next to the company profile, with the consultation button under both. */
class HeroCaseStudyButtonTest extends TestCase
{
    use RefreshDatabase;

    /** @param  array<string, mixed>  $over */
    private function updateSlide(array $over): void
    {
        $settings = app(HeroSettings::class);
        $settings->slides = [array_merge($settings->slides[0], $over)];
        $settings->save();
    }

    private function admin(): User
    {
        Role::findOrCreate('super_admin', 'web');
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        return $admin;
    }

    public function test_existing_slides_get_the_button_and_it_opens_the_work_page_without_a_pdf(): void
    {
        $this->assertSame(['ar' => 'دراسة حالة', 'en' => 'Case study'], app(HeroSettings::class)->slides[0]['case_text']);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('#<div class="hero__links">\s*<a class="tlink tlink--light"[^>]*data-track-profile[^>]*>Company profile</a>\s*<a class="tlink tlink--light" href="[^"]*/work"\s*>Case study</a>\s*</div>\s*<a class="pill"[^>]*>Free consultation</a>#', $html);
        $this->assertStringContainsString('دراسة حالة', $this->get('/ar')->getContent());
    }

    public function test_an_uploaded_case_study_pdf_opens_in_a_new_tab(): void
    {
        $general = app(GeneralSettings::class);
        $general->case_study = 'files/case-study.pdf';
        $general->save();

        $url = preg_quote(Storage::disk('public')->url('files/case-study.pdf'), '#');
        $this->assertMatchesRegularExpression('#href="'.$url.'"\s+target="_blank" rel="noopener"\s+data-track-case-study\s*>Case study</a>#', $this->get('/')->assertOk()->getContent());
    }

    public function test_a_slide_can_link_the_button_elsewhere_or_hide_it(): void
    {
        $this->updateSlide(['case_url' => 'https://example.com/cases']);
        $this->assertMatchesRegularExpression('#href="https://example\.com/cases"\s+target="_blank" rel="noopener"\s*>Case study</a>#', $this->get('/')->getContent());

        $this->updateSlide(['case_text' => ['ar' => '', 'en' => '']]);
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringNotContainsString('Case study', $html);
        $this->assertStringContainsString('Company profile', $html);
    }

    public function test_the_button_text_and_link_are_saved_from_the_dashboard(): void
    {
        $page = Livewire::actingAs($this->admin())->test(ManageHero::class);
        $first = array_key_first($page->get('data.slides'));

        $page->set("data.slides.{$first}.case_text.en", 'Our cases')
            ->set("data.slides.{$first}.case_url", 'work')
            ->call('save')->assertHasNoFormErrors();

        $slide = app(HeroSettings::class)->refresh()->slides[0];
        $this->assertSame('Our cases', $slide['case_text']['en']);
        $this->assertSame('work', $slide['case_url']);
    }

    public function test_the_case_study_pdf_is_uploaded_in_the_site_details(): void
    {
        Storage::fake('public');

        Livewire::actingAs($this->admin())->test(ManageGeneral::class)
            ->set('data.case_study', [UploadedFile::fake()->create('case-study.pdf', 200, 'application/pdf')])
            ->call('save')->assertHasNoFormErrors();

        $path = app(GeneralSettings::class)->refresh()->case_study;
        $this->assertSame('files/case-study.pdf', $path);
        Storage::disk('public')->assertExists($path);
    }
}
