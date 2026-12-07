<?php

declare(strict_types=1);

namespace Capell\RecordSwitcher\Tests\Fixtures;

use Filament\Resources\Pages\EditRecord;

final class RecordSwitcherUntitledEditPage extends EditRecord
{
    protected static string $resource = RecordSwitcherUntitledResource::class;
}
