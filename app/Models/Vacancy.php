<?php

namespace App\Models;

use App\Models\Concerns\HasResponsiveImages;
use App\Models\Concerns\IsContent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\HasMedia;

/** An open position on /jobs (the queue already uses the "jobs" table, hence "vacancy"). */
class Vacancy extends Model implements HasMedia
{
    use HasResponsiveImages, IsContent;

    /** Type of contract => schema.org JobPosting employmentType. */
    public const EMPLOYMENT_TYPES = [
        'full_time' => 'FULL_TIME',
        'part_time' => 'PART_TIME',
        'contract' => 'CONTRACTOR',
        'freelance' => 'CONTRACTOR',
        'internship' => 'INTERN',
    ];

    public const WORK_MODES = ['onsite', 'hybrid', 'remote'];

    public const COUNTRIES = ['EG', 'SA'];

    protected $guarded = ['id'];

    public array $translatable = [
        'title', 'summary', 'description', 'responsibilities', 'requirements', 'benefits', 'department', 'location', 'salary',
        'seo_title', 'seo_description', 'og_title', 'og_description',
    ];

    protected array $requiredTranslations = ['title'];

    protected function casts(): array
    {
        return ['closes_at' => 'date', 'experience_years' => 'integer', 'noindex' => 'boolean'];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('og')->singleFile();
    }

    public function applications(): HasMany
    {
        return $this->hasMany(JobApplication::class);
    }

    /** Still taking applications: no closing date, or it is today or later. */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->where(fn (Builder $q) => $q->whereNull('closes_at')->orWhereDate('closes_at', '>=', today()));
    }

    public function isOpen(): bool
    {
        return ! $this->closes_at || $this->closes_at->endOfDay()->isFuture();
    }

    /** "Cairo, Egypt" in the current language (Arabic comma in Arabic). */
    public function place(): ?string
    {
        $parts = array_filter([(string) $this->location, $this->country ? __('jobs.countries.'.$this->country) : null]);

        return $parts ? implode(app()->getLocale() === 'ar' ? '، ' : ', ', $parts) : null;
    }

    /** "3 years or more", with the Arabic number forms (2: dual, 3-10: plural, 11+: singular). */
    public function experienceLabel(): ?string
    {
        $n = (int) $this->experience_years;

        return match (true) {
            $n < 1 => null,
            $n === 1 => __('jobs.front.exp_1'),
            $n === 2 => __('jobs.front.exp_2'),
            $n <= 10 => __('jobs.front.exp_few', ['n' => $n]),
            default => __('jobs.front.exp_many', ['n' => $n]),
        };
    }

    /** A list field (one item per line) in the current language. */
    public function lines(string $field): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/u', (string) $this->{$field}))));
    }
}
