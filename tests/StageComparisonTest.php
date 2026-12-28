<?php

namespace Sunnysideup\WhatIsModified\Tests;

use SilverStripe\Dev\SapphireTest;
use SilverStripe\Versioned\Versioned;
use Sunnysideup\WhatIsModified\Model\DiffButton;
use Sunnysideup\WhatIsModified\Model\StageComparison;
use Sunnysideup\WhatIsModified\Tests\StageComparisonTest\TestChild;
use Sunnysideup\WhatIsModified\Tests\StageComparisonTest\TestRecord;

class StageComparisonTest extends SapphireTest
{
    protected $usesDatabase = true;

    protected static $extra_dataobjects = [
        TestRecord::class,
        TestChild::class,
    ];

    private TestRecord $record;

    private TestChild $child;

    protected function setUp(): void
    {
        parent::setUp();
        Versioned::set_stage(Versioned::DRAFT);
        $this->logInWithPermission('ADMIN');

        $this->record = TestRecord::create([
            'Title' => 'Old title',
            'Content' => '<p>See <a href="/old">this</a></p>',
            'Active' => true,
            'Secret' => 'old-secret',
        ]);
        $this->record->write();
        $this->child = TestChild::create(['Title' => 'Old child', 'ParentID' => $this->record->ID]);
        $this->child->write();
        $this->record->publishRecursive();
    }

    public function testButtonIsOnlyNeededWhenPublishedAndModified(): void
    {
        $button = DiffButton::create();
        $this->assertFalse($button->isNeededFor($this->record));

        $this->record->Title = 'New title';
        $this->record->write();
        $this->assertTrue($button->isNeededFor($this->record));

        $draftOnly = TestRecord::create(['Title' => 'Draft only']);
        $draftOnly->write();
        $this->assertFalse($button->isNeededFor($draftOnly));
    }

    public function testButtonIsNeededWhenOnlyAnOwnedRecordIsModified(): void
    {
        $this->child->Title = 'New child';
        $this->child->write();

        $this->assertTrue(DiffButton::create()->isNeededFor($this->record));
    }

    public function testChangedFields(): void
    {
        $this->record->Title = 'New title';
        $this->record->Active = false;
        $this->record->write();

        $items = StageComparison::create($this->record)->getItems();
        $this->assertCount(1, $items);

        $fields = $items->first()->Fields;
        $this->assertSame(['Title', 'Active'], $fields->column('Name'));
        $this->assertStringContainsString('<del>Old</del>', (string) $fields->find('Name', 'Title')->Diff);
        $this->assertSame('<del>Yes</del> <ins>No</ins>', (string) $fields->find('Name', 'Active')->Diff);
    }

    public function testValuesOfFieldsOutsideTheFormAreNotShown(): void
    {
        $this->record->Secret = 'new-secret';
        $this->record->write();

        $html = StageComparison::create($this->record)->forTemplate();
        $this->assertStringContainsString('Also changed, but not in the edit form: Secret', $html);
        $this->assertStringNotContainsString('old-secret', $html);
        $this->assertStringNotContainsString('new-secret', $html);
    }

    public function testOwnedRecords(): void
    {
        $removed = TestChild::create(['Title' => 'Removed child', 'ParentID' => $this->record->ID]);
        $removed->write();
        $removed->publishSingle();
        $removed->deleteFromStage(Versioned::DRAFT);
        $this->child->Title = 'New child';
        $this->child->write();
        TestChild::create(['Title' => 'Extra child', 'ParentID' => $this->record->ID])->write();

        $this->assertEqualsCanonicalizing(
            ['New child' => 'modified', 'Extra child' => 'new', 'Removed child' => 'removed'],
            StageComparison::create($this->record)->getItems()->map('Title', 'Status')->toArray()
        );
    }

    public function testChangedLinkTargetShowsTheSource(): void
    {
        $this->record->Content = '<p>See <a href="/new">this</a></p>';
        $this->record->write();

        $diff = (string) StageComparison::create($this->record)->getItems()->first()->Fields->first()->Diff;
        $this->assertStringContainsString('<ins>&lt;a href="/new"&gt;</ins>', $diff);
    }

    public function testSavedAgainWithoutChanges(): void
    {
        $this->record->Title = 'Something else';
        $this->record->write();
        $this->record->Title = 'Old title';
        $this->record->write();

        $this->assertCount(0, StageComparison::create($this->record)->getItems());
        $this->assertFalse(DiffButton::create()->isNeededFor($this->record));
        $this->assertFalse($this->record->isModifiedOnDraft());
        $this->assertArrayNotHasKey('modified', $this->record->getStatusFlags(false));
    }

    public function testDraftAccessWithIdenticalContent(): void
    {
        $this->record->Title = 'Something else';
        $this->record->write();
        $this->record->Title = 'Old title';
        $this->record->write();

        $this->logOut();
        $this->assertTrue($this->record->stagesDiffer());
        $this->assertFalse($this->record->canViewVersioned());
    }

    public function testEmptyValues(): void
    {
        $this->record->Secret = '';
        $this->record->write();
        $this->record->publishSingle();

        $this->record->Secret = null;
        $this->record->write();
        $this->assertFalse($this->record->isModifiedOnDraft());

        $this->record->Secret = '0';
        $this->record->write();
        $this->assertTrue($this->record->isModifiedOnDraft());
    }

    public function testPasswordFieldsAreListedByNameOnly(): void
    {
        $this->record->Password = 'new-password';
        $this->record->write();

        $html = StageComparison::create($this->record)->forTemplate();
        $this->assertStringContainsString('Password', $html);
        $this->assertStringNotContainsString('new-password', $html);
    }

    public function testRecordsThatCannotBeViewedAreLeftOut(): void
    {
        $this->record->Title = 'Private';
        $this->record->write();

        $this->assertCount(0, StageComparison::create($this->record)->getItems());
    }
}
