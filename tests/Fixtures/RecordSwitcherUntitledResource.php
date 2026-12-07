<?php

declare(strict_types=1);

namespace Capell\RecordSwitcher\Tests\Fixtures;

/** A resource with no record title, so Filament would label every record with the model name. */
final class RecordSwitcherUntitledResource extends RecordSwitcherTestRecordResource
{
    protected static ?string $recordTitleAttribute = null;
}
