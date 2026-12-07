<?php

declare(strict_types=1);

namespace Capell\RecordSwitcher\Filament;

use Capell\Admin\Contracts\Extenders\EditRecordAfterHeadingExtender;
use Capell\RecordSwitcher\Livewire\RecordSwitcher;
use Filament\Resources\Pages\EditRecord;
use Filament\Resources\Resource;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
use Override;
use ReflectionMethod;

/**
 * Puts the Switch record menu on edit pages. Capell's own edit pages show it inside their title; every other edit
 * page in the panel, including an application's own resources, shows it directly under the title.
 */
final class RecordSwitcherHeadingExtender implements EditRecordAfterHeadingExtender
{
    #[Override]
    public function supports(EditRecord $page): bool
    {
        $resourceClass = $page::getResource();

        // A nested resource's records belong to one parent record, and their edit links need it, so the switcher
        // would list other parents' records and could not link to them.
        if ($resourceClass::getParentResourceRegistration() !== null) {
            return false;
        }

        if (method_exists($resourceClass, 'recordSwitcherEnabled')) {
            return (bool) $resourceClass::recordSwitcherEnabled();
        }

        // Without a record title every option would read the same model label.
        return $resourceClass::hasRecordTitle() || $this->buildsRecordTitle($resourceClass);
    }

    #[Override]
    public function heading(EditRecord $page, string|Htmlable $default): Htmlable
    {
        $label = $page->getRecordTitle();

        return $this->switcher($page, $label instanceof Htmlable ? $label->toHtml() : $label);
    }

    #[Override]
    public function afterHeading(EditRecord $page): Htmlable
    {
        // The page already shows its own title, so the switcher adds only the menu.
        return $this->switcher($page, '');
    }

    #[Override]
    public function saved(EditRecord $page): void
    {
        $label = $page->getRecordTitle();

        $page->dispatch('record-switcher:refresh', label: $label instanceof Htmlable ? $label->toHtml() : $label);
    }

    /** @param class-string $resourceClass */
    private function buildsRecordTitle(string $resourceClass): bool
    {
        return new ReflectionMethod($resourceClass, 'getRecordTitle')->getDeclaringClass()->getName() !== Resource::class;
    }

    private function switcher(EditRecord $page, string $label): Htmlable
    {
        $record = $page->getRecord();

        return new HtmlString(Blade::render(
            <<<'BLADE'
            @livewire($componentClass, [
                'pageClass' => $pageClass,
                'resourceClass' => $resourceClass,
                'recordKey' => $recordKey,
                'label' => $label,
            ], key($componentKey))
            BLADE,
            [
                'componentClass' => RecordSwitcher::class,
                'componentKey' => sprintf('record-switcher-%s-%s', str_replace('\\', '-', $page::class), $record->getRouteKey()),
                'label' => $label,
                'pageClass' => $page::class,
                'recordKey' => (string) $record->getRouteKey(),
                'resourceClass' => $page::getResource(),
            ],
        ));
    }
}
