<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Posts\PostResource;
use App\Filament\Resources\Projects\ProjectResource;
use App\Filament\Resources\Services\ServiceResource;
use App\Filament\Resources\SuccessStories\SuccessStoryResource;
use App\Filament\Resources\Testimonials\TestimonialResource;
use App\Filament\Resources\Users\UserResource;
use App\Filament\Resources\Vacancies\VacancyResource;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\Widget;

/** "Add" shortcuts at the top of the dashboard: only for what the user is allowed to create. */
class QuickActions extends Widget
{
    protected string $view = 'filament.widgets.quick-actions';

    protected static ?bool $isLazyLoaded = false;

    protected static ?int $sort = 0;

    protected int|string|array $columnSpan = 'full';

    /** @var array<class-string<resource>, Heroicon> */
    private const SHORTCUTS = [
        PostResource::class => Heroicon::OutlinedPencilSquare,
        ProjectResource::class => Heroicon::OutlinedBriefcase,
        ServiceResource::class => Heroicon::OutlinedSquares2x2,
        SuccessStoryResource::class => Heroicon::OutlinedTrophy,
        TestimonialResource::class => Heroicon::OutlinedChatBubbleBottomCenterText,
        VacancyResource::class => Heroicon::OutlinedUserPlus,
        UserResource::class => Heroicon::OutlinedUsers,
    ];

    public static function canView(): bool
    {
        return static::shortcuts() !== [];
    }

    /** @return list<array{label: string, url: string, icon: Heroicon}> */
    public static function shortcuts(): array
    {
        $shortcuts = [];
        foreach (self::SHORTCUTS as $resource => $icon) {
            if ($resource::hasPage('create') && $resource::canCreate()) {
                $shortcuts[] = [
                    'label' => __('admin.dashboard.new', ['label' => $resource::getModelLabel()]),
                    'url' => $resource::getUrl('create'),
                    'icon' => $icon,
                ];
            }
        }

        return $shortcuts;
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        return ['shortcuts' => static::shortcuts()];
    }
}
