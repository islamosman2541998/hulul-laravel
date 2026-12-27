<?php

namespace App\Models;

use App\Models\Concerns\IsContent;
use Database\Factories\SuccessStoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A client success story on /success-stories (designer brief 2027, section 07), one page of the client's
 * success stories PDF each. Shown in its tab by category; "partnership" stories close the page.
 */
class SuccessStory extends Model
{
    /** @use HasFactory<SuccessStoryFactory> */
    use HasFactory, IsContent;

    /** Tabs of the page, in order; "partnership" stories are shown at the end of the page instead. */
    public const CATEGORIES = ['business', 'social', 'ads', 'partnership'];

    protected $guarded = ['id'];

    public array $translatable = ['title', 'sector', 'period', 'badge', 'stat', 'stat_label', 'challenge', 'solution', 'result', 'metrics', 'note'];

    protected array $requiredTranslations = ['title'];

    /** @return list<array{value: string, label: string}> */
    public function metricList(): array
    {
        return collect($this->metrics ?? [])
            ->filter(fn ($m) => is_array($m) && filled($m['value'] ?? null))
            ->map(fn (array $m) => ['value' => (string) $m['value'], 'label' => (string) ($m['label'] ?? '')])
            ->values()->all();
    }

    /** True when the story has more than its card: the popup opens only then. */
    public function hasDetails(): bool
    {
        return filled($this->challenge) || filled($this->solution) || filled($this->result) || $this->metricList();
    }
}
