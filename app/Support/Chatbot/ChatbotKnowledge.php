<?php

namespace App\Support\Chatbot;

use App\Models\Branch;
use App\Models\Faq;
use App\Models\Post;
use App\Models\Project;
use App\Models\Service;
use App\Models\SuccessStory;
use App\Models\Vacancy;
use App\Settings\ChatbotSettings;
use App\Settings\GeneralSettings;
use App\Support\Content;
use App\Support\Front;
use Illuminate\Support\Str;

/**
 * What the assistant knows, as plain text in the page language: the content the site shows right now
 * (so dashboard edits reach it at once) plus the extra information the team writes in the chatbot settings.
 * Built in a fixed order, so the text stays identical between messages and the provider can cache it.
 */
class ChatbotKnowledge
{
    public static function build(): string
    {
        $locale = app()->getLocale();
        $general = app(GeneralSettings::class);

        $sections = [
            self::section('About Hulul', array_filter([
                'Name: '.($general->site_name[$locale] ?? ''),
                filled($general->tagline[$locale] ?? null) ? 'Tagline: '.$general->tagline[$locale] : null,
                ...self::aboutLines(),
                'Email: '.$general->email,
                'Main phone: '.$general->phone,
                'Contact page: '.Front::url('contact'),
                'Start a project page: '.Front::url('start-project'),
            ])),
            self::section('Offices', Content::branches()->map(fn (Branch $branch) => '- '.implode(' | ', array_filter([
                $branch->name,
                self::plain($branch->address),
                $branch->phones ? 'Phones: '.implode(', ', $branch->phones) : null,
                $branch->whatsapp ? 'WhatsApp: +'.preg_replace('/\D/', '', $branch->whatsapp) : null,
                $branch->email ? 'Email: '.$branch->email : null,
                filled($branch->opening_hours) ? 'Hours: '.self::plain($branch->opening_hours) : null,
            ])))->all()),
            self::section('Services', self::serviceLines()),
            self::section('Selected work', Content::projects()->map(fn (Project $project) => '- '.implode(' | ', array_filter([
                $project->title,
                filled($project->client_name) ? 'Client: '.$project->client_name : null,
                $project->year ? 'Year: '.$project->year : null,
                $project->services->isNotEmpty() ? 'Services: '.$project->services->map(fn (Service $service) => $service->name)->join(', ') : null,
                self::plain($project->summary, 300),
                Front::url('work/'.$project->slug),
            ])))->all()),
            self::section('Client success stories ('.Front::url('success-stories').')', Content::successStories()->map(fn (SuccessStory $story) => '- '.implode(' | ', array_filter([
                $story->title,
                filled($story->sector) ? 'Sector: '.$story->sector : null,
                filled($story->challenge) ? 'Challenge: '.self::plain($story->challenge, 300) : null,
                filled($story->solution) ? 'Solution: '.self::plain($story->solution, 300) : null,
                filled($story->result) ? 'Result: '.self::plain($story->result, 300) : null,
                collect($story->metrics ?? [])->map(fn ($metric) => trim(($metric['value'] ?? '').' '.($metric['label'] ?? '')))->filter()->join('; ') ?: null,
            ])))->all()),
            self::section('Frequently asked questions', Content::faqs(home: false)->map(fn (Faq $faq) => 'Q: '.self::plain($faq->question)."\nA: ".self::plain($faq->answer))->all()),
            self::section('Open jobs ('.Front::url('jobs').')', Content::vacancies()->map(fn (Vacancy $vacancy) => '- '.implode(' | ', array_filter([
                $vacancy->title,
                filled($vacancy->department) ? self::plain($vacancy->department) : null,
                filled($vacancy->location) ? self::plain($vacancy->location) : null,
                self::plain($vacancy->summary, 200),
                Front::url('jobs/'.$vacancy->slug),
            ])))->all()),
            self::section('Latest blog articles', Content::posts()->take(20)->map(fn (Post $post) => '- '.$post->title.' — '.Front::url('blog/'.$post->slug)
                .(filled($post->excerpt) ? ': '.self::plain($post->excerpt, 200) : ''))->all()),
            self::section('Extra information from the Hulul team', array_filter([trim(app(ChatbotSettings::class)->knowledge)])),
        ];

        return implode("\n\n", array_filter($sections));
    }

    /** @return list<string> */
    private static function aboutLines(): array
    {
        $about = Content::page('about');
        if (! $about) {
            return [];
        }

        return collect(['lead', 'p1', 'p2', 'mission_text', 'vision_text'])
            ->map(fn (string $key) => self::plain($about->section($key)))
            ->filter()->values()->all();
    }

    /** @param  list<string>  $lines */
    /**
     * The services, counted and named up front so the assistant never has to count them itself, then each in detail.
     *
     * @return list<string>
     */
    private static function serviceLines(): array
    {
        $services = Content::services();
        if ($services->isEmpty()) {
            return [];
        }

        return [
            'Hulul offers exactly '.$services->count().' services:',
            ...$services->values()->map(fn (Service $service, int $i) => ($i + 1).'. '.$service->name)->all(),
            ...$services->map(fn (Service $service) => implode("\n", array_filter([
                '## '.$service->name.' — '.Front::url('services/'.$service->slug),
                self::plain($service->short),
                $service->items ? 'Includes: '.implode('; ', array_map(self::plain(...), $service->items)) : null,
                self::plain($service->body, 1500),
            ])))->all(),
        ];
    }

    private static function section(string $title, array $lines): ?string
    {
        return $lines ? '# '.$title."\n".implode("\n", $lines) : null;
    }

    /** Text without HTML, on one line, cut at $limit characters. */
    private static function plain(mixed $value, ?int $limit = null): string
    {
        if (is_array($value)) {
            $value = implode(' ', array_map(fn ($item) => is_array($item) ? implode(' ', array_filter($item, 'is_string')) : (string) $item, $value));
        }
        $text = Str::squish(html_entity_decode(strip_tags(str_replace(['</p>', '<br>', '</li>', '</h2>', '</h3>'], ' ', (string) $value))));

        return $limit ? Str::limit($text, $limit) : $text;
    }
}
