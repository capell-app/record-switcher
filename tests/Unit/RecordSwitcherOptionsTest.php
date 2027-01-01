<?php

declare(strict_types=1);

use Capell\Admin\Filament\Resources\Pages\PageResource;
use Capell\Core\Models\Blueprint;
use Capell\Core\Models\Page;
use Capell\Core\Models\PageUrl;
use Capell\Core\Models\Site;
use Capell\Core\Support\Creator\PageCreator;
use Capell\RecordSwitcher\Actions\BuildRecordSwitcherOptionsAction;
use Capell\RecordSwitcher\Actions\RecordRecordSwitcherVisitAction;
use Capell\RecordSwitcher\Actions\ToggleRecordSwitcherPinAction;
use Capell\RecordSwitcher\Data\RecordSwitcherOptionData;
use Capell\RecordSwitcher\Filament\RecordSwitcherHeadingExtender;
use Capell\RecordSwitcher\Livewire\RecordSwitcher;
use Capell\RecordSwitcher\Models\RecordSwitcherEntry;
use Capell\RecordSwitcher\Tests\Fixtures\RecordSwitcherDisabledEditPage;
use Capell\RecordSwitcher\Tests\Fixtures\RecordSwitcherDisabledResource;
use Capell\RecordSwitcher\Tests\Fixtures\RecordSwitcherEmptySearchResource;
use Capell\RecordSwitcher\Tests\Fixtures\RecordSwitcherFixtures;
use Capell\RecordSwitcher\Tests\Fixtures\RecordSwitcherScopedPageResource;
use Capell\RecordSwitcher\Tests\Fixtures\RecordSwitcherScopedResource;
use Capell\RecordSwitcher\Tests\Fixtures\RecordSwitcherTestRecord;
use Capell\RecordSwitcher\Tests\Fixtures\RecordSwitcherTestRecordResource;
use Capell\RecordSwitcher\Tests\Fixtures\RecordSwitcherUnavailableResource;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->actingAs(RecordSwitcherFixtures::admin());
});

it('returns page names separately from typed option context', function (): void {
    $pageType = Blueprint::factory()->page()->default()->create();
    $currentPage = Page::factory()->type($pageType)->create(['name' => 'Home']);
    Page::factory()->type($pageType)->create(['name' => 'Pricing']);

    $options = BuildRecordSwitcherOptionsAction::run(
        resourceClass: PageResource::class,
        recordKey: (string) $currentPage->getRouteKey(),
    );

    expect($options)->toHaveCount(1)
        ->and($options[0]['label'])->toBe('Pricing');
});

it('searches generic resource options with declared searchable attributes', function (): void {
    RecordSwitcherFixtures::createRecordsTable();

    $currentRecord = RecordSwitcherTestRecord::query()->create(['name' => 'Current', 'code' => 'current']);
    RecordSwitcherTestRecord::query()->create(['name' => 'Launch Plan', 'code' => 'editorial']);
    RecordSwitcherTestRecord::query()->create(['name' => 'Archive', 'code' => 'old']);

    $options = BuildRecordSwitcherOptionsAction::run(
        resourceClass: RecordSwitcherTestRecordResource::class,
        recordKey: RecordSwitcherFixtures::routeKey($currentRecord),
        search: 'launch',
    );

    expect($options)->toHaveCount(1)
        ->and($options[0]['label'])->toBe('Launch Plan')
        ->and($options[0]['value'])->toBe('/record-switcher-test-records/2/edit');
});

it('keeps empty searchable attributes from breaking generic option loading', function (): void {
    RecordSwitcherFixtures::createRecordsTable();

    $currentRecord = RecordSwitcherTestRecord::query()->create(['name' => 'Current', 'code' => 'current']);
    RecordSwitcherTestRecord::query()->create(['name' => 'Beta', 'code' => 'beta']);
    RecordSwitcherTestRecord::query()->create(['name' => 'Alpha', 'code' => 'alpha']);

    $options = BuildRecordSwitcherOptionsAction::run(
        resourceClass: RecordSwitcherEmptySearchResource::class,
        recordKey: RecordSwitcherFixtures::routeKey($currentRecord),
        limitResults: 1,
        search: 'anything',
    );

    expect($options)->toHaveCount(1)
        ->and($options[0]['label'])->toBe('Beta');
});

it('prioritizes recently updated generic records before older records', function (): void {
    RecordSwitcherFixtures::createRecordsTable();

    $currentRecord = RecordSwitcherTestRecord::query()->create(['name' => 'Current', 'code' => 'current']);
    RecordSwitcherTestRecord::query()->create([
        'name' => 'Older',
        'code' => 'older',
        'updated_at' => now()->subDays(2),
    ]);
    RecordSwitcherTestRecord::query()->create([
        'name' => 'Recent',
        'code' => 'recent',
        'updated_at' => now()->subMinute(),
    ]);

    $options = BuildRecordSwitcherOptionsAction::run(
        resourceClass: RecordSwitcherTestRecordResource::class,
        recordKey: RecordSwitcherFixtures::routeKey($currentRecord),
    );

    expect($options)->toHaveCount(2)
        ->and($options[0]['label'])->toBe('Recent')
        ->and($options[1]['label'])->toBe('Older');
});

it('prioritizes page siblings before same-site and other-site pages', function (): void {
    $pageType = Blueprint::factory()->page()->default()->create();
    $primarySite = Site::factory()->withTranslations(siteDomainData: [
        'domain' => 'primary-switcher.example.test',
        'scheme' => 'https',
        'path' => null,
    ])->create(['name' => 'Primary site']);
    $secondarySite = Site::factory()->withTranslations(siteDomainData: [
        'domain' => 'secondary-switcher.example.test',
        'scheme' => 'https',
        'path' => null,
    ])->create(['name' => 'Secondary site']);
    $parentPage = Page::factory()->site($primarySite)->type($pageType)->create(['name' => 'Section']);
    $currentPage = Page::factory()->site($primarySite)->type($pageType)->parent($parentPage)->create(['name' => 'Current']);
    Page::factory()->site($secondarySite)->type($pageType)->create(['name' => 'Aardvark other site']);
    Page::factory()->site($primarySite)->type($pageType)->parent($parentPage)->create(['name' => 'Beta sibling']);
    Page::factory()->site($primarySite)->type($pageType)->create(['name' => 'Zulu same site']);
    Page::query()->fixTree();

    $options = BuildRecordSwitcherOptionsAction::run(
        resourceClass: PageResource::class,
        recordKey: (string) $currentPage->getRouteKey(),
    );

    expect($options)->toHaveCount(4)
        ->and($options[0]['label'])->toContain('Beta sibling')
        ->and($options[1]['label'])->toContain('Section')
        ->and($options[2]['label'])->toContain('Zulu same site')
        ->and($options[3]['label'])->toContain('Aardvark other site');
});

it('keeps page option rendering inside the manifest admin query budget', function (): void {
    $pageType = Blueprint::factory()->page()->default()->create();
    $site = Site::factory()->withTranslations(siteDomainData: [
        'domain' => 'example.test',
        'scheme' => 'https',
        'path' => '',
    ])->create(['name' => 'Primary site']);
    $currentPage = Page::factory()->site($site)->type($pageType)->create(['name' => 'Current']);
    $parentPage = Page::factory()->site($site)->type($pageType)->create(['name' => 'Section']);
    Page::factory()->site($site)->type($pageType)->parent($parentPage)->create(['name' => 'Pricing']);
    Page::query()->fixTree();

    DB::flushQueryLog();
    DB::enableQueryLog();

    $options = BuildRecordSwitcherOptionsAction::run(
        resourceClass: PageResource::class,
        recordKey: (string) $currentPage->getRouteKey(),
        search: 'pricing',
    );
    $queryCount = count(DB::getQueryLog());

    DB::disableQueryLog();

    expect($options)->toHaveCount(1)
        ->and($options[0]['ancestors'])->toContain('Section')
        ->and($queryCount)->toBeLessThanOrEqual(RecordSwitcherFixtures::adminQueryBudget());
});

it('does not offer trashed page destinations', function (): void {
    $pageType = Blueprint::factory()->page()->default()->create();
    $site = Site::factory()->withTranslations()->create();
    $currentPage = Page::factory()->site($site)->type($pageType)->create(['name' => 'Current']);
    $trashedPage = Page::factory()->site($site)->type($pageType)->create(['name' => 'Archived']);
    $trashedPage->delete();

    $options = BuildRecordSwitcherOptionsAction::run(
        resourceClass: PageResource::class,
        recordKey: (string) $currentPage->getRouteKey(),
    );

    expect($options)->toBe([]);
});

it('lets resources opt out of heading replacement', function (): void {
    expect((new RecordSwitcherHeadingExtender)->supports(new RecordSwitcherDisabledEditPage))->toBeFalse();
});

it('keeps other-site root pages behind every current-site page', function (): void {
    $type = Blueprint::factory()->page()->default()->create();
    $site = Site::factory()->withTranslations()->create();
    $otherSite = Site::factory()->withTranslations()->create();
    $current = Page::factory()->site($site)->type($type)->create(['name' => 'Current']);
    $parent = Page::factory()->site($site)->type($type)->create(['name' => 'Section']);
    Page::factory()->site($site)->type($type)->parent($parent)->create(['name' => 'Child']);
    Page::factory()->site($otherSite)->type($type)->create(['name' => 'Aardvark']);

    $options = BuildRecordSwitcherOptionsAction::run(PageResource::class, (string) $current->getRouteKey());

    expect(array_column($options, 'label'))->toBe(['Section', 'Child', 'Aardvark'])
        ->and(array_column($options, 'group'))->toBe(['Related', 'This site', 'Other sites']);
});

it('matches ancestor names while keeping context out of the label', function (): void {
    $type = Blueprint::factory()->page()->default()->create();
    $current = Page::factory()->type($type)->create(['name' => 'Current']);
    $parent = Page::factory()->type($type)->create(['name' => 'Support']);
    Page::factory()->type($type)->parent($parent)->create(['name' => 'Contact']);
    Page::query()->fixTree();

    $options = BuildRecordSwitcherOptionsAction::run(PageResource::class, (string) $current->getRouteKey(), search: 'support contact');

    expect($options)->toHaveCount(1)
        ->and($options[0]['label'])->toBe('Contact')
        ->and($options[0]['ancestors'])->toBe(['Support']);
});

it('matches literal public paths and words across typed context', function (): void {
    $option = new RecordSwitcherOptionData(
        value: '/admin/pages/2/edit',
        label: 'Contact',
        site: 'Primary',
        ancestors: ['Support'],
        path: 'https://example.test/help/contact-us',
    );

    expect($option->matches('SUPPORT /help/'))->toBeTrue()
        ->and($option->matches('%'))->toBeFalse()
        ->and($option->matches('<script>'))->toBeFalse()
        ->and($option->matches('missing'))->toBeFalse()
        ->and($option->toArray()['ancestors'])->toBe(['Support']);
});

it('returns nothing for guests or missing current pages', function (): void {
    $type = Blueprint::factory()->page()->default()->create();
    $current = Page::factory()->type($type)->create();
    Page::factory()->type($type)->create();
    auth()->logout();

    expect(BuildRecordSwitcherOptionsAction::run(PageResource::class, (string) $current->getRouteKey()))->toBe([]);
    $this->actingAs(RecordSwitcherFixtures::admin());
    expect(BuildRecordSwitcherOptionsAction::run(PageResource::class, 'missing'))->toBe([]);
});

it('hides the control when there are no alternatives and honours resource opt-out on requests', function (): void {
    RecordSwitcherFixtures::createRecordsTable();
    $current = RecordSwitcherTestRecord::query()->create(['name' => 'Current', 'code' => 'current']);
    $component = Livewire::test(RecordSwitcher::class, [
        'resourceClass' => RecordSwitcherTestRecordResource::class,
        'pageClass' => RecordSwitcherDisabledEditPage::class,
        'recordKey' => RecordSwitcherFixtures::routeKey($current),
        'label' => 'Current',
    ]);
    $component->assertSee('Current')->assertDontSee('Go to another')
        ->dispatch('record-switcher:refresh', label: '<b>Updated title</b>')
        ->assertSee('Updated title')->assertDontSee('<b>Updated title</b>', escape: false);
    RecordSwitcherTestRecord::query()->create(['name' => 'Alternative', 'code' => 'other']);
    $component->call('$refresh')->assertSee('Go to another');

    expect(BuildRecordSwitcherOptionsAction::run(RecordSwitcherDisabledResource::class, RecordSwitcherFixtures::routeKey($current)))->toBe([]);
});

it('rejects deleted destinations when selection is revalidated', function (): void {
    RecordSwitcherFixtures::createRecordsTable();
    $current = RecordSwitcherTestRecord::query()->create(['name' => 'Current', 'code' => 'current']);
    $other = RecordSwitcherTestRecord::query()->create(['name' => 'Other', 'code' => 'other']);
    $component = new RecordSwitcher;
    $component->resourceClass = RecordSwitcherTestRecordResource::class;
    $component->recordKey = RecordSwitcherFixtures::routeKey($current);

    expect($component->getEditUrl(RecordSwitcherFixtures::routeKey($other)))->toBe('/record-switcher-test-records/2/edit');
    $other->delete();
    expect($component->getEditUrl(RecordSwitcherFixtures::routeKey($other)))->toBeNull();
});

it('applies resource scoping and policies before limiting results and revalidating URLs', function (): void {
    RecordSwitcherFixtures::createRecordsTable();
    $current = RecordSwitcherTestRecord::query()->create(['name' => 'Current', 'code' => 'current']);
    RecordSwitcherTestRecord::query()->create(['name' => 'Outside', 'code' => 'outside-tenant']);
    $denied = RecordSwitcherTestRecord::query()->create(['name' => 'Denied', 'code' => 'denied']);
    $allowed = RecordSwitcherTestRecord::query()->create(['name' => 'Allowed', 'code' => 'allowed']);
    $resource = RecordSwitcherScopedResource::class;
    $options = BuildRecordSwitcherOptionsAction::run($resource, RecordSwitcherFixtures::routeKey($current), limitResults: 1);

    expect(array_column($options, 'label'))->toBe(['Allowed'])
        ->and(BuildRecordSwitcherOptionsAction::run($resource, RecordSwitcherFixtures::routeKey($current), search: 'outside'))->toBe([])
        ->and(BuildRecordSwitcherOptionsAction::run($resource, RecordSwitcherFixtures::routeKey($current), targetKey: RecordSwitcherFixtures::routeKey($denied)))->toBe([]);
    $allowed->update(['code' => 'denied']);
    expect(BuildRecordSwitcherOptionsAction::run($resource, RecordSwitcherFixtures::routeKey($current), targetKey: RecordSwitcherFixtures::routeKey($allowed)))->toBe([]);
});

it('fails closed for resources without edit routes', function (): void {
    RecordSwitcherFixtures::createRecordsTable();
    $current = RecordSwitcherTestRecord::query()->create(['name' => 'Current', 'code' => 'current']);
    RecordSwitcherTestRecord::query()->create(['name' => 'Other', 'code' => 'other']);
    expect(BuildRecordSwitcherOptionsAction::run(RecordSwitcherUnavailableResource::class, RecordSwitcherFixtures::routeKey($current)))->toBe([]);
});

it('caps the result limit and locks resource context against browser changes', function (): void {
    RecordSwitcherFixtures::createRecordsTable();
    $current = RecordSwitcherTestRecord::query()->create(['name' => 'Current', 'code' => 'current']);
    foreach (range(1, 55) as $index) {
        RecordSwitcherTestRecord::query()->create(['name' => 'Record ' . $index, 'code' => 'record']);
    }

    expect(BuildRecordSwitcherOptionsAction::run(RecordSwitcherTestRecordResource::class, RecordSwitcherFixtures::routeKey($current), limitResults: 10000))->toHaveCount(50);
    Livewire::test(RecordSwitcher::class, [
        'resourceClass' => RecordSwitcherTestRecordResource::class,
        'pageClass' => RecordSwitcherDisabledEditPage::class,
        'recordKey' => RecordSwitcherFixtures::routeKey($current),
        'label' => 'Current',
    ])->set('resourceClass', RecordSwitcherDisabledResource::class);
})->throws(CannotUpdateLockedPropertyException::class);

it('does not expose or search inaccessible Page or ancestor context', function (): void {
    $type = Blueprint::factory()->page()->default()->create();
    $site = Site::factory()->withTranslations()->create(['name' => 'Main']);
    $hiddenSite = Site::factory()->withTranslations()->create(['name' => 'Hidden site']);
    $current = Page::factory()->site($site)->type($type)->create(['name' => 'Current']);
    $secret = Page::factory()->site($site)->type($type)->create(['name' => 'Secret']);
    Page::factory()->site($site)->type($type)->parent($secret)->create(['name' => 'Visible child']);
    Page::factory()->site($hiddenSite)->type($type)->create(['name' => 'Hidden page']);
    Page::query()->fixTree();
    $resource = RecordSwitcherScopedPageResource::class;

    $options = BuildRecordSwitcherOptionsAction::run($resource, (string) $current->getRouteKey());
    expect(array_column($options, 'label'))->toBe(['Visible child'])
        ->and($options[0]['ancestors'])->toBe([])
        ->and(BuildRecordSwitcherOptionsAction::run($resource, (string) $current->getRouteKey(), search: 'secret'))->toBe([])
        ->and(BuildRecordSwitcherOptionsAction::run($resource, (string) $current->getRouteKey(), search: 'hidden'))->toBe([]);
});

it('finds a Page by its public path without matching its name', function (): void {
    $type = Blueprint::factory()->page()->default()->create();
    $site = Site::factory()->withTranslations(siteDomainData: ['domain' => 'switcher.test', 'scheme' => 'https', 'path' => null])->create();
    $current = Page::factory()->site($site)->type($type)->create(['name' => 'Current']);
    $target = Page::factory()->site($site)->type($type)->create(['name' => 'Contact']);
    PageUrl::factory()->page($target)->site($site)->create(['url' => '/help/get-in-touch']);

    $options = BuildRecordSwitcherOptionsAction::run(PageResource::class, (string) $current->getRouteKey(), search: '/help/get-in-touch');
    expect($options)->toHaveCount(1)
        ->and($options[0]['label'])->toBe('Contact')
        ->and($options[0]['path'])->toBe('https://switcher.test/help/get-in-touch');
});

/** Bug caught: on a site with many pages, typing the exact name of a late page said there was no such page. */
it('finds a page by its name or address however many pages come before it', function (): void {
    $type = Blueprint::factory()->page()->default()->create();
    $site = Site::factory()->withTranslations(siteDomainData: ['domain' => 'switcher.test', 'scheme' => 'https', 'path' => null])->create();
    $current = Page::factory()->site($site)->type($type)->create(['name' => 'Current']);
    $target = Page::factory()->site($site)->type($type)->create(['name' => 'Zebra crossing']);
    PageUrl::factory()->page($target)->site($site)->create(['url' => '/roads/striped']);
    $filler = Arr::except($current->fresh()?->getAttributes() ?? [], ['id']);
    $rows = array_map(static fn (int $number): array => [...$filler, 'uuid' => (string) Str::uuid(), 'name' => 'Article ' . $number], range(1, 520));

    foreach (array_chunk($rows, 40) as $chunk) {
        DB::table($current->getTable())->insert($chunk);
    }

    $byName = BuildRecordSwitcherOptionsAction::run(PageResource::class, (string) $current->getRouteKey(), search: 'zebra');
    $byAddress = BuildRecordSwitcherOptionsAction::run(PageResource::class, (string) $current->getRouteKey(), search: '/roads/striped');

    expect(array_column($byName, 'label'))->toBe(['Zebra crossing'])
        ->and(array_column($byAddress, 'label'))->toBe(['Zebra crossing']);
});

it('includes an explicitly created system page among the site record options', function (): void {
    $current = Page::factory()->withTranslations()->create(['name' => 'Current']);
    $systemPage = resolve(PageCreator::class)->createErrorPage($current->site);

    $options = BuildRecordSwitcherOptionsAction::run(PageResource::class, (string) $current->getRouteKey());

    expect($options)->toHaveCount(1)
        ->and($options[0]['label'])->toBe($systemPage->name);
});

it('lists pinned then recently opened records first and drops ones the user can no longer edit', function (): void {
    // Bug caught: switching records always starts from the same alphabetical list, so the few records an editor
    // keeps returning to are never one click away, and a stored entry could surface a record the policy now denies.
    RecordSwitcherFixtures::createRecordsTable();

    $current = RecordSwitcherTestRecord::query()->create(['name' => 'Current', 'code' => 'current']);
    $alpha = RecordSwitcherTestRecord::query()->create(['name' => 'Alpha', 'code' => 'alpha']);
    $bravo = RecordSwitcherTestRecord::query()->create(['name' => 'Bravo', 'code' => 'bravo']);
    $charlie = RecordSwitcherTestRecord::query()->create(['name' => 'Charlie', 'code' => 'charlie']);
    $user = auth()->user();

    RecordRecordSwitcherVisitAction::run(RecordSwitcherTestRecordResource::class, RecordSwitcherFixtures::routeKey($bravo), $user);
    RecordRecordSwitcherVisitAction::run(RecordSwitcherTestRecordResource::class, RecordSwitcherFixtures::routeKey($charlie), $user);
    expect(ToggleRecordSwitcherPinAction::run(RecordSwitcherTestRecordResource::class, RecordSwitcherFixtures::routeKey($alpha), $user))->toBeTrue();

    $options = BuildRecordSwitcherOptionsAction::run(RecordSwitcherTestRecordResource::class, RecordSwitcherFixtures::routeKey($current));

    expect(array_column($options, 'label'))->toBe(['Alpha', 'Charlie', 'Bravo'])
        ->and(array_column($options, 'group'))->toBe(['Pinned', 'Recent', 'Recent']);

    // A stored entry for a record that no longer exists must not break or leak into the list.
    $bravo->delete();

    expect(array_column(BuildRecordSwitcherOptionsAction::run(RecordSwitcherTestRecordResource::class, RecordSwitcherFixtures::routeKey($current)), 'label'))
        ->toBe(['Alpha', 'Charlie']);

    // Searching ignores the shortcuts and uses the normal results.
    expect(array_column(BuildRecordSwitcherOptionsAction::run(RecordSwitcherTestRecordResource::class, RecordSwitcherFixtures::routeKey($current), search: 'char'), 'group'))->toBe([]);
});

it('keeps only the latest recent records per resource and unpins on a second toggle', function (): void {
    // Bug caught: the recents table growing without bound, and a pin that cannot be removed.
    $user = auth()->user();

    foreach (range(1, RecordRecordSwitcherVisitAction::KEEP + 3) as $key) {
        RecordRecordSwitcherVisitAction::run(RecordSwitcherTestRecordResource::class, (string) $key, $user);
    }

    expect(RecordSwitcherEntry::query()->count())->toBe(RecordRecordSwitcherVisitAction::KEEP);

    expect(ToggleRecordSwitcherPinAction::run(RecordSwitcherTestRecordResource::class, '999', $user))->toBeTrue()
        ->and(ToggleRecordSwitcherPinAction::run(RecordSwitcherTestRecordResource::class, '999', $user))->toBeFalse()
        ->and(RecordSwitcherEntry::query()->where('record_key', '999')->exists())->toBeFalse();
});
