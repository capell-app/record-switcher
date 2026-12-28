<?php

declare(strict_types=1);

use Capell\RecordSwitcher\Filament\RecordSwitcherHeadingExtender;
use Capell\RecordSwitcher\Livewire\RecordSwitcher;
use Capell\RecordSwitcher\Tests\Fixtures\RecordSwitcherCustomTitleEditPage;
use Capell\RecordSwitcher\Tests\Fixtures\RecordSwitcherFixtures;
use Capell\RecordSwitcher\Tests\Fixtures\RecordSwitcherNestedEditPage;
use Capell\RecordSwitcher\Tests\Fixtures\RecordSwitcherPlainEditPage;
use Capell\RecordSwitcher\Tests\Fixtures\RecordSwitcherTestRecord;
use Capell\RecordSwitcher\Tests\Fixtures\RecordSwitcherTestRecordResource;
use Capell\RecordSwitcher\Tests\Fixtures\RecordSwitcherUntitledEditPage;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->actingAs(RecordSwitcherFixtures::admin());

    // Capell adds the switcher through the admin panel, as it does when the panel serves a request.
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Filament::bootCurrentPanel();
    Filament::setServingStatus();
    RecordSwitcherFixtures::createRecordsTable();
});

it('puts a small arrow to other records beside the title of an edit page that has no switcher code', function (): void {
    $current = RecordSwitcherTestRecord::query()->create(['name' => 'Gel plates', 'code' => 'gel']);
    RecordSwitcherTestRecord::query()->create(['name' => 'Carbon plates', 'code' => 'carbon']);

    $html = Livewire::test(RecordSwitcherPlainEditPage::class, ['record' => RecordSwitcherFixtures::routeKey($current)])
        ->assertSuccessful()
        ->assertSeeHtmlInOrder(['fi-header-heading', 'Gel plates', '</h1>', 'Go to another record switcher test record'])
        ->html();

    // The page shows its own title, so the switcher does not repeat it.
    expect(substr_count($html, '<span>Gel plates</span>'))->toBe(0);
});

it('takes people from that edit page to the record they pick', function (): void {
    $current = RecordSwitcherTestRecord::query()->create(['name' => 'Gel plates', 'code' => 'gel']);
    $other = RecordSwitcherTestRecord::query()->create(['name' => 'Carbon plates', 'code' => 'carbon']);

    Livewire::test(RecordSwitcher::class, [
        'resourceClass' => RecordSwitcherTestRecordResource::class,
        'pageClass' => RecordSwitcherPlainEditPage::class,
        'recordKey' => RecordSwitcherFixtures::routeKey($current),
        'label' => '',
    ])
        ->call('getOptions')
        ->assertReturned(fn (array $options): bool => array_column($options, 'label') === ['Carbon plates'])
        ->call('getEditUrl', RecordSwitcherFixtures::routeKey($other))
        ->assertReturned(RecordSwitcherTestRecordResource::getUrl('edit', ['record' => $other]));
});

it('leaves the menu off edit pages whose records it cannot list or link to', function (): void {
    $current = RecordSwitcherTestRecord::query()->create(['name' => 'Gel plates', 'code' => 'gel']);
    RecordSwitcherTestRecord::query()->create(['name' => 'Carbon plates', 'code' => 'carbon']);

    // Without a record title every option would read the same model label.
    Livewire::test(RecordSwitcherUntitledEditPage::class, ['record' => RecordSwitcherFixtures::routeKey($current)])
        ->assertSuccessful()
        ->assertDontSee('Go to another');

    // A nested resource's edit link needs its parent record.
    expect((new RecordSwitcherHeadingExtender)->supports(new RecordSwitcherNestedEditPage))->toBeFalse()
        // A resource that builds its title in code still gets the menu.
        ->and((new RecordSwitcherHeadingExtender)->supports(new RecordSwitcherCustomTitleEditPage))->toBeTrue()
        ->and((new RecordSwitcherHeadingExtender)->supports(new RecordSwitcherPlainEditPage))->toBeTrue();
});
