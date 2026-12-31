<x-filament-widgets::widget>
    <div class="trp-quick-grid">
        @foreach ($this->getActions() as $action)
            <a
                href="{{ $action['url'] }}"
                @if ($action['new_tab']) target="_blank" rel="noopener noreferrer" @endif
                class="trp-quick-tile"
            >
                <span class="trp-quick-icon {{ $action['accent'] }}">
                    <x-filament::icon :icon="$action['icon']" class="h-6 w-6" />
                </span>
                <span class="trp-quick-title">{{ $action['label'] }}</span>
                <span class="trp-quick-sub">{{ $action['description'] }}</span>
            </a>
        @endforeach
    </div>
</x-filament-widgets::widget>
