<x-filament-widgets::widget class="hl-quick">
    <div class="hl-quick__bar">
        <span class="hl-quick__title">{{ __('admin.dashboard.quick') }}</span>
        <div class="hl-quick__list">
            @foreach ($shortcuts as $shortcut)
                <a href="{{ $shortcut['url'] }}" class="hl-quick__item">
                    <x-filament::icon :icon="$shortcut['icon']" class="hl-quick__icon" />
                    <span>{{ $shortcut['label'] }}</span>
                </a>
            @endforeach
        </div>
    </div>
</x-filament-widgets::widget>
