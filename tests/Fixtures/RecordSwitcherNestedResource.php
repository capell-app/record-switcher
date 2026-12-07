<?php

declare(strict_types=1);

namespace Capell\RecordSwitcher\Tests\Fixtures;

/** A resource nested inside another, whose edit URL needs the parent record. */
final class RecordSwitcherNestedResource extends RecordSwitcherTestRecordResource
{
    protected static ?string $parentResource = RecordSwitcherTestRecordResource::class;
}
