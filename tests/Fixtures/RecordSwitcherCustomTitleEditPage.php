<?php

declare(strict_types=1);

namespace Capell\RecordSwitcher\Tests\Fixtures;

use Filament\Resources\Pages\EditRecord;

final class RecordSwitcherCustomTitleEditPage extends EditRecord
{
    protected static string $resource = RecordSwitcherCustomTitleResource::class;
}
