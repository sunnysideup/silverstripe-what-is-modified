<?php

namespace Sunnysideup\WhatIsModified\Tests\StageComparisonTest;

use SilverStripe\Dev\TestOnly;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\PasswordField;
use SilverStripe\ORM\DataObject;
use SilverStripe\Versioned\Versioned;

class TestRecord extends DataObject implements TestOnly
{
    private static string $table_name = 'WhatIsModifiedTest_Record';

    private static array $db = [
        'Title' => 'Varchar',
        'Content' => 'HTMLText',
        'Active' => 'Boolean',
        'Secret' => 'Varchar',
        'Password' => 'Varchar',
    ];

    private static array $has_many = [
        'Children' => TestChild::class,
    ];

    private static array $owns = [
        'Children',
    ];

    private static array $extensions = [
        Versioned::class,
    ];

    public function getCMSFields(): FieldList
    {
        $fields = parent::getCMSFields();
        $fields->removeByName('Secret');
        $fields->replaceField('Password', PasswordField::create('Password'));

        return $fields;
    }

    public function canView($member = null): bool
    {
        return $this->Title !== 'Private';
    }
}
