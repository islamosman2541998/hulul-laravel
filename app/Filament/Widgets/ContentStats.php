<?php

namespace App\Filament\Widgets;

use App\Enums\ContentStatus;
use App\Filament\Resources\Posts\PostResource;
use App\Filament\Resources\Projects\ProjectResource;
use App\Filament\Resources\Services\ServiceResource;
use App\Models\Post;
use App\Models\Project;
use App\Models\Service;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/** Site content at a glance; each card only for users who can open that section (content editor, SEO, Super Admin). */
class ContentStats extends StatsOverviewWidget
{
    protected static ?bool $isLazyLoaded = false;

    protected static ?int $sort = 7;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        $user = auth()->user();

        return (bool) $user && collect([Project::class, Post::class, Service::class])->contains(fn (string $model) => $user->can('viewAny', $model));
    }

    public function getHeading(): string
    {
        return __('admin.dashboard.content');
    }

    protected function getStats(): array
    {
        $user = auth()->user();
        $stats = [];

        if ($user->can('viewAny', Project::class)) {
            $stats[] = Stat::make(__('admin.dashboard.works'), Project::query()->where('is_active', true)->published()->count())
                ->description(self::lastUpdate(Project::class))->descriptionIcon(Heroicon::OutlinedBriefcase)
                ->url(ProjectResource::getUrl());
        }
        if ($user->can('viewAny', Post::class)) {
            $drafts = Post::query()->where('status', ContentStatus::Draft)->count();
            $scheduled = Post::query()->where('status', ContentStatus::Scheduled)->where('published_at', '>', now())->count();
            $stats[] = Stat::make(__('admin.dashboard.posts'), Post::query()->where('is_active', true)->published()->count())
                ->description(self::lastUpdate(Post::class))->descriptionIcon(Heroicon::OutlinedNewspaper)
                ->url(PostResource::getUrl());
            $stats[] = Stat::make(__('admin.dashboard.drafts'), $drafts + $scheduled)
                ->description(__('admin.dashboard.drafts_hint', ['drafts' => $drafts, 'scheduled' => $scheduled]))
                ->descriptionIcon(Heroicon::OutlinedClock)->color($drafts + $scheduled ? 'warning' : 'gray')
                ->url(PostResource::getUrl('index', ['filters' => ['status' => ['values' => [ContentStatus::Draft->value, ContentStatus::Scheduled->value]]]]));
        }
        if ($user->can('viewAny', Service::class)) {
            $stats[] = Stat::make(__('admin.dashboard.services'), Service::query()->where('is_active', true)->count())
                ->description(self::lastUpdate(Service::class))->descriptionIcon(Heroicon::OutlinedSquares2x2)
                ->url(ServiceResource::getUrl());
        }

        return $stats;
    }

    /** @param class-string<Model> $model */
    private static function lastUpdate(string $model): ?string
    {
        $updatedAt = $model::query()->max('updated_at');

        return $updatedAt ? __('admin.dashboard.last_update', ['time' => Carbon::parse($updatedAt)->diffForHumans()]) : null;
    }
}
