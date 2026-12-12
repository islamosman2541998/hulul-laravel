<?php

namespace App\Models;

use App\Models\Concerns\HasResponsiveImages;
use App\Models\Concerns\IsContent;
use App\Support\Front;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * A work (spec 4). Two separate things:
 *  - the card cover, always 3:4, drawn by cover_mode (4.3);
 *  - media_items, an ordered list of any number of images, videos, embeds, PDFs and website shots (4.4).
 *
 * media_items is stored in the dashboard builder format: [['type' => 'image', 'data' => ['uid' => ..., 'alt' => [ar, en], ...]], ...].
 * The files of an item live in the "media" collection with custom properties item = uid and field = file|poster|cover|mobile.
 */
class Project extends Model implements HasMedia
{
    use HasResponsiveImages, IsContent;

    public const TYPES = ['website', 'app', 'video', 'design', 'branding', 'campaign'];

    public const COVER_MODES = ['website', 'video_crop', 'video_blur', 'image', 'brand_logo'];

    public const ITEM_TYPES = ['image', 'video', 'embed', 'pdf', 'website'];

    /** files each item type needs to be shown */
    private const ITEM_REQUIRED = ['image' => 'file', 'video' => 'file', 'pdf' => 'file', 'website' => 'file', 'embed' => null];

    protected $guarded = ['id'];

    public array $translatable = ['title', 'client_name', 'summary', 'seo_title', 'seo_description', 'og_title', 'og_description'];

    protected array $requiredTranslations = ['title'];

    protected function casts(): array
    {
        return ['media_items' => 'array', 'extra_blocks' => 'array', 'needs_review' => 'boolean', 'year' => 'integer', 'cover_focus' => 'integer'];
    }

    public function registerMediaCollections(): void
    {
        foreach (['cover_image', 'cover_video', 'cover_poster', 'cover_screenshot', 'client_logo', 'og'] as $c) {
            $this->addMediaCollection($c)->singleFile();
        }
        $this->addMediaCollection('media');
        $this->addMediaCollection('blocks');
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class);
    }

    /** Default cover per type, used when none was chosen. */
    public static function defaultCoverMode(?string $type): string
    {
        return match ($type) {
            'website' => 'website',
            'video' => 'video_crop',
            default => 'image',
        };
    }

    public function coverMode(): string
    {
        $mode = $this->cover_mode ?: self::defaultCoverMode($this->type);

        // a mode without its file falls back to what is there
        return match (true) {
            $mode === 'website' && self::mediaAvailable($this->getFirstMedia('cover_screenshot')) => 'website',
            in_array($mode, ['video_crop', 'video_blur'], true) && self::mediaAvailable($this->getFirstMedia('cover_video')) => $mode,
            $mode === 'brand_logo' && self::mediaAvailable($this->getFirstMedia('client_logo')) => 'brand_logo',
            self::mediaAvailable($this->getFirstMedia('cover_image')) => 'image',
            self::mediaAvailable($this->getFirstMedia('cover_screenshot')) => 'website',
            self::mediaAvailable($this->getFirstMedia('cover_video')) => 'video_crop',
            default => 'image',
        };
    }

    /** The image the card shows: the cover image, or the first image of the media list (spec 4.3). */
    public function coverImage(): ?Media
    {
        $cover = $this->getFirstMedia('cover_image');

        return self::mediaAvailable($cover) ? $cover : ($this->mediaItems()->firstWhere('type', 'image')['files']['file'] ?? null);
    }

    public function hasCover(): bool
    {
        return self::mediaAvailable($this->coverImage()) || self::mediaAvailable($this->getFirstMedia('cover_video'))
            || self::mediaAvailable($this->getFirstMedia('cover_screenshot')) || self::mediaAvailable($this->getFirstMedia('client_logo'));
    }

    /** Small picture for the dashboard and share previews. */
    public function thumbUrl(): ?string
    {
        $m = collect(['cover_image', 'cover_poster', 'cover_screenshot', 'client_logo'])
            ->map(fn (string $collection) => $this->getFirstMedia($collection))
            ->first(fn (?Media $media) => self::mediaAvailable($media)) ?? $this->coverImage();

        return $m ? Front::mediaSet($m, 400)['src'] : null;
    }

    /**
     * The media list ready to show: [['uid', 'type', 'data', 'files' => [field => Media]], ...].
     * Items missing their main file are left out.
     */
    public function mediaItems(): Collection
    {
        $files = $this->getMedia('media')->groupBy(fn (Media $m) => $m->getCustomProperty('item'));

        return collect($this->media_items ?? [])
            ->map(function (array $block) use ($files) {
                $data = $block['data'] ?? [];
                $uid = $data['uid'] ?? null;

                return [
                    'uid' => $uid,
                    'type' => $block['type'] ?? 'image',
                    'data' => $data,
                    'files' => ($files[$uid] ?? collect())->keyBy(fn (Media $m) => $m->getCustomProperty('field', 'file'))->all(),
                ];
            })
            ->filter(function (array $item) {
                $need = array_key_exists($item['type'], self::ITEM_REQUIRED) ? self::ITEM_REQUIRED[$item['type']] : 'file';

                return $need ? self::mediaAvailable($item['files'][$need] ?? null) : filled($item['data']['url'] ?? null);
            })
            ->values();
    }

    private static function mediaAvailable(?Media $media): bool
    {
        return $media !== null && ($media->disk !== 'public' || is_file($media->getPath()));
    }

    /** Content icons on the card: ['image' => 5, 'video' => 2, 'pdf' => 1, 'website' => 1], counted from the media list. */
    public function mediaCounts(): array
    {
        return $this->mediaItems()
            ->countBy(fn ($i) => $i['type'] === 'embed' ? 'video' : $i['type'])
            ->sortKeys()
            ->all();
    }

    public function domain(): ?string
    {
        $host = $this->website_url ? parse_url($this->website_url, PHP_URL_HOST) : null;

        return $host ? preg_replace('/^www\./', '', $host) : null;
    }

    /** The other language's value when this one is empty (texts inside the media list). */
    public static function txt(mixed $value, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        if (! is_array($value)) {
            return (string) $value;
        }

        return (string) (($value[$locale] ?? null) ?: '');
    }

    /** YouTube / Vimeo id from a link. */
    public static function embed(string $url): ?array
    {
        if (preg_match('~(?:youtu\.be/|youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/))([\w-]{11})~', $url, $m)) {
            return ['provider' => 'youtube', 'id' => $m[1], 'src' => 'https://www.youtube-nocookie.com/embed/'.$m[1].'?autoplay=1&rel=0', 'thumb' => 'https://i.ytimg.com/vi/'.$m[1].'/hqdefault.jpg'];
        }
        if (preg_match('~vimeo\.com/(?:video/)?(\d+)~', $url, $m)) {
            return ['provider' => 'vimeo', 'id' => $m[1], 'src' => 'https://player.vimeo.com/video/'.$m[1].'?autoplay=1&dnt=1', 'thumb' => null];
        }

        return null;
    }
}
