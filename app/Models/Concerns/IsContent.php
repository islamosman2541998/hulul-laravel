<?php

namespace App\Models\Concerns;

use App\Enums\ContentStatus;
use App\Models\Category;
use App\Models\Post;
use App\Models\Project;
use App\Models\Redirect;
use App\Models\Service;
use App\Models\Vacancy;
use App\Support\Front;
use App\Support\IndexNow;
use App\Support\Sitemap;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Schema;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Translatable\HasTranslations;

/**
 * Shared behaviour of every content model (spec 3):
 * translations, soft deletes, sort order, draft/publish, edit history,
 * and the missing-translation rule (3.1): an item is shown in a language
 * only when all its required fields are filled in that language.
 *
 * Models set: $translatable (all translated fields) and $requiredTranslations.
 */
trait IsContent
{
    use HasTranslations, SoftDeletes;
    use LogsActivity {
        logChanges as protected baseLogChanges;
    }

    /** Store both languages of translated fields in the history, not only the current one. */
    public static function logChanges(Model $model): array
    {
        $changes = static::baseLogChanges($model);
        foreach ($model->getTranslatableAttributes() as $attribute) {
            if (array_key_exists($attribute, $changes)) {
                $changes[$attribute] = $model->getTranslations($attribute);
            }
        }

        return $changes;
    }

    /** Path prefix of the item's public page, or null (pages, FAQs, partners...). */
    public static function publicPrefix(): ?string
    {
        return match (static::class) {
            Service::class => 'services/',
            Project::class => 'work/',
            Post::class => 'blog/',
            Category::class => 'blog/category/',
            Vacancy::class => 'jobs/',
            default => null,
        };
    }

    /**
     * SEO on save (spec 6.3, 6.5): clear the sitemaps, add a 301 when a slug changes
     * (both languages; older redirects to the old link are pointed to the new one), tell IndexNow.
     */
    public static function bootIsContent(): void
    {
        static::updated(function ($model) {
            $prefix = static::publicPrefix();
            if (! $prefix || ! $model->wasChanged('slug') || blank($old = $model->getOriginal('slug'))) {
                return;
            }
            foreach (Front::LOCALES as $l) {
                $lp = $l === Front::DEFAULT_LOCALE ? '' : $l.'/';
                $from = $lp.$prefix.$old;
                $to = $lp.$prefix.$model->slug;
                Redirect::query()->where('from_path', $to)->delete();
                Redirect::query()->where('to_path', $from)->update(['to_path' => $to]);
                Redirect::query()->updateOrCreate(['from_path' => $from], ['to_path' => $to, 'status' => 301, 'is_active' => true, 'note' => 'auto: slug changed']);
            }
        });

        foreach (['saved', 'deleted', 'restored'] as $event) {
            static::$event(function ($model) {
                Sitemap::flush();
                $prefix = static::publicPrefix();
                if ($prefix && $model->exists && ! $model->trashed()) {
                    IndexNow::submit(collect(Front::LOCALES)->filter(fn ($l) => $model->isTranslatedIn($l))->map(fn ($l) => Front::url($prefix.$model->slug, $l))->values()->all());
                }
            });
        }
    }

    public function initializeIsContent(): void
    {
        $this->mergeCasts([
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ]);
        if ($this->hasColumn('is_featured')) {
            $this->mergeCasts(['is_featured' => 'boolean']);
        }
        if ($this->hasColumn('status')) {
            $this->mergeCasts(['status' => ContentStatus::class, 'published_at' => 'datetime']);
        }
    }

    private static array $columnCache = [];

    public function hasColumn(string $column): bool
    {
        $table = $this->getTable();

        return in_array($column, self::$columnCache[$table] ??= Schema::getColumnListing($table), true);
    }

    /** @return list<string> */
    public function requiredTranslations(): array
    {
        return $this->requiredTranslations ?? [];
    }

    /** Languages where at least one required field is empty. */
    public function missingLocales(): array
    {
        return array_values(array_filter(Front::LOCALES, fn ($locale) => ! $this->isTranslatedIn($locale)));
    }

    public function isTranslatedIn(string $locale): bool
    {
        foreach ($this->requiredTranslations() as $field) {
            $value = $this->getTranslation($field, $locale, false);
            if ($value === null || $value === '' || $value === []) {
                return false;
            }
        }

        return true;
    }

    public function scopeTranslatedIn(Builder $query, ?string $locale = null): Builder
    {
        $locale ??= Front::locale();
        foreach ($this->requiredTranslations() as $field) {
            $query->whereNotNull("{$field}->{$locale}")->where("{$field}->{$locale}", '!=', '');
        }

        return $query;
    }

    public function scopeMissingTranslation(Builder $query, ?string $locale = null): Builder
    {
        $locales = $locale ? [$locale] : Front::LOCALES;

        return $query->where(function (Builder $q) use ($locales) {
            foreach ($locales as $l) {
                foreach ($this->requiredTranslations() as $field) {
                    $q->orWhereNull("{$field}->{$l}")->orWhere("{$field}->{$l}", '');
                }
            }
        });
    }

    public function scopePublished(Builder $query): Builder
    {
        if (! $this->hasColumn('status')) {
            return $query;
        }

        return $query->where(fn (Builder $q) => $q
            ->where(fn (Builder $q) => $q->where('status', ContentStatus::Published)->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now())))
            ->orWhere(fn (Builder $q) => $q->where('status', ContentStatus::Scheduled)->where('published_at', '<=', now())));
    }

    /** What the public site may show in a language: active, published, translated. */
    public function scopeVisible(Builder $query, ?string $locale = null): Builder
    {
        return $query->where($this->qualifyColumn('is_active'), true)->published()->translatedIn($locale);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy($this->qualifyColumn('sort_order'))->orderBy($this->qualifyColumn('id'));
    }

    public function isPublic(?string $locale = null): bool
    {
        return static::query()->whereKey($this->getKey())->visible($locale)->exists();
    }

    /**
     * Edit history (spec 7.10): every save stores who, when, and the full state (so any version can be restored).
     * The last 30 versions per item are kept (AppServiceProvider).
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('content')
            ->logAll()
            ->logExcept(['created_at', 'updated_at']);
    }
}
