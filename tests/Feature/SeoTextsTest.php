<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Service;
use App\Support\Seo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Titles and descriptions fit what search results show, without cutting words off mid-sentence. */
class SeoTextsTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_long_description_ends_at_a_full_sentence_when_it_can(): void
    {
        $sentence = str_repeat('Words that make one long first sentence ', 2).'end.';
        $text = $sentence.' A second sentence that does not fit in what search results show at all, so it goes.';
        $this->assertSame($sentence, Seo::clip($text));

        $oneSentence = str_repeat('word ', 40);
        $this->assertStringEndsWith('…', Seo::clip($oneSentence));
        $this->assertLessThanOrEqual(161, mb_strlen(Seo::clip($oneSentence)));
        $this->assertSame('Short.', Seo::clip('  Short. '));
    }

    public function test_a_long_title_goes_without_the_site_name(): void
    {
        $this->assertStringEndsWith('Hulul', Seo::template('Our work'));
        $long = 'Meta, Google and YouTube ad campaign · One service offer on every platform';
        $this->assertSame($long, Seo::template($long));
    }

    public function test_a_short_work_summary_is_completed_with_what_it_was_and_for_whom(): void
    {
        $service = Service::query()->create(['slug' => 'social-media', 'name' => ['ar' => 'إدارة السوشيال ميديا', 'en' => 'Social Media Management'], 'is_active' => true]);
        $project = Project::query()->create([
            'slug' => 'acdelco-social-media',
            'title' => ['ar' => 'سوشيال ميديا ACDelco', 'en' => 'ACDelco social media'],
            'summary' => ['ar' => 'ستوريز عروض لقطع غيار وصيانة السيارات', 'en' => 'Offer stories for car parts and maintenance.'],
            'client_name' => ['ar' => 'ACDelco', 'en' => 'ACDelco'],
        ]);
        $project->services()->attach($service);
        $project->load('services');

        app()->setLocale('en');
        $this->assertSame('Offer stories for car parts and maintenance. Hulul\'s Social Media Management project for ACDelco.', Seo::workDescription($project), 'the last sentence goes when it does not fit');

        app()->setLocale('ar');
        $this->assertSame('ستوريز عروض لقطع غيار وصيانة السيارات. مشروع إدارة السوشيال ميديا لصالح ACDelco من تنفيذ حلول. حلول وكالة تسويق وتقنية في مصر والسعودية.', Seo::workDescription($project->refresh()->load('services')));

        $project->update(['summary' => ['en' => str_repeat('A summary long enough to stand alone. ', 3)]]);
        app()->setLocale('en');
        $this->assertSame(trim(str_repeat('A summary long enough to stand alone. ', 3)), Seo::workDescription($project->refresh()->load('services')));
    }
}
