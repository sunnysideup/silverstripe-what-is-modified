<?php

namespace Sunnysideup\WhatIsModified\Tests\StageComparisonTest;

use SilverStripe\Dev\TestOnly;
use SilverStripe\ORM\DataObject;
use SilverStripe\Versioned\Versioned;

class TestChild extends DataObject implements TestOnly
{
    private static string $table_name = 'WhatIsModifiedTest_Child';

    private static array $db = [
        'Title' => 'Varchar',
    ];

    private static array $has_one = [
        'Parent' => TestRecord::class,
    ];

    private static array $extensions = [
        Versioned::class,
    ];

    public function canView($member = null): bool
    {
        return true;
    }
}
