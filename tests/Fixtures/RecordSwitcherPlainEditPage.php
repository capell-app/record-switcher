<?php

declare(strict_types=1);

namespace Capell\RecordSwitcher\Tests\Fixtures;

use Filament\Resources\Pages\EditRecord;

/**
 * An application's own edit page: a plain Filament page with no Record Switcher or Capell heading code.
 */
final class RecordSwitcherPlainEditPage extends EditRecord
{
    protected static string $resource = RecordSwitcherTestRecordResource::class;
}
