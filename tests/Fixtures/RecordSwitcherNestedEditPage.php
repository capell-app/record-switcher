<?php

declare(strict_types=1);

namespace Capell\RecordSwitcher\Tests\Fixtures;

use Filament\Resources\Pages\EditRecord;

final class RecordSwitcherNestedEditPage extends EditRecord
{
    protected static string $resource = RecordSwitcherNestedResource::class;
}
