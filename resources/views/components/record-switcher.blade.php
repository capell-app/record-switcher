@php
    $recordSwitcherAssets = 'Filament\\Support\\Facades\\FilamentAsset';

    $recordSwitcherStyleHref = $recordSwitcherAssets::getStyleHref(
        'record-switcher',
        package: 'capell-record-switcher',
    );
    $recordSwitcherScriptSrc = $recordSwitcherAssets::getAlpineComponentSrc(
        'record-switcher',
        'capell-record-switcher',
    );
@endphp

{{-- The name, then a small arrow. The rule is here because the package's own styles load after the page is drawn. --}}
<div
    style="display: flex; align-items: center; min-width: 0"
    data-record-switcher
>
    @if (filled($label))
        <span
            style="display: -webkit-box; min-width: 0; overflow: hidden; -webkit-box-orient: vertical; -webkit-line-clamp: 2; line-clamp: 2"
            title="{{ $label }}"
            >{{ $label }}</span
        >
    @endif
    @if ($hasAlternatives)
        <div
            x-ignore
            x-load-css="[@js($recordSwitcherStyleHref)]"
            x-load
            x-load-src="{{ $recordSwitcherScriptSrc }}"
            x-data="selectChangerComponent({
                getResultsUsing: async (search) => await $wire.getOptions(search),
                hasDynamicSearchResults: true,
                label: @js($switchLabel),
                errorMessage: @js(__('capell-record-switcher::switcher.error')),
                unavailableMessage: @js(__('capell-record-switcher::switcher.unavailable')),
                loadingMessage:
                    '{{ __('filament-forms::components.select.loading_message') }}',
                noSearchResultsMessage:
                    '{{ __('filament-forms::components.select.no_search_results_message') }}',
                optionsLimit: @js($limit_results),
                pinLabel: @js(__('capell-record-switcher::switcher.pin_record')),
                unpinLabel: @js(__('capell-record-switcher::switcher.unpin_record')),
                pinnedMessage: @js(__('capell-record-switcher::switcher.pinned_status')),
                unpinnedMessage: @js(__('capell-record-switcher::switcher.unpinned_status')),
                togglePin: async (key) => await $wire.togglePin(key),
                searchPrompt:
                    '{{ __('filament-forms::components.select.search_prompt') }}',
                searchingMessage:
                    '{{ __('filament-forms::components.select.searching_message') }}',
                state: '',
                updateSelected: async (key) => await $wire.getEditUrl(key),
            })"
            wire:ignore
            x-on:keydown.esc="select.dropdown.isActive && $event.stopPropagation()"
            class="filament-record-switcher"
        >
            @if (! empty($icon))
                <x-dynamic-component
                    :component="$icon"
                    :x-tooltip.raw="$icon_name ?? ''"
                    class="inline-block h-6 w-6 stroke-current text-gray-500 dark:text-gray-300"
                />
            @endif

            <select
                x-ref="input"
                aria-label="{{ $switchLabel }}"
                style="width: 1.75rem; appearance: none; border: 0; background: none; color: transparent"
            >
                <option value="">{{ $switchLabel }}</option>
            </select>
        </div>

    @endif
</div>
