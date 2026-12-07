<?php

declare(strict_types=1);

namespace Capell\RecordSwitcher\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use Override;

/** A resource that builds its record title in code rather than naming a title attribute. */
final class RecordSwitcherCustomTitleResource extends RecordSwitcherTestRecordResource
{
    protected static ?string $recordTitleAttribute = null;

    #[Override]
    public static function getRecordTitle(?Model $record): ?string
    {
        $code = $record?->getAttribute('code');

        return is_string($code) ? $code : null;
    }
}
