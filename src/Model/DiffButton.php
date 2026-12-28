<?php

namespace Sunnysideup\WhatIsModified\Model;

use SilverStripe\Core\Injector\Injectable;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\LiteralField;
use SilverStripe\Model\ModelData;
use SilverStripe\ORM\DataObject;
use SilverStripe\Versioned\Versioned;
use SilverStripe\View\HTML;
use Sunnysideup\WhatIsModified\Admin\WhatIsModifiedController;

/**
 * Adds the "What is modified?" button to a set of form actions.
 *
 * The button only carries a URL. Nothing is compared until it is clicked.
 */
class DiffButton
{
    use Injectable;

    public const string FIELD_NAME = 'WhatIsModified';

    public function addTo(FieldList $actions, ?ModelData $record): void
    {
        if (!$record instanceof DataObject
            || $actions->fieldByName(self::FIELD_NAME)
            || !$this->isNeededFor($record)
        ) {
            return;
        }

        $button = LiteralField::create(self::FIELD_NAME, $this->getMarkup($record));

        foreach (['MajorActions', 'Actions'] as $sibling) {
            if ($actions->fieldByName($sibling)) {
                $actions->insertAfter($sibling, $button);
                return;
            }
        }

        $actions->push($button);
    }

    /**
     * True for a record with draft and live stages that is on both, where the record
     * or something it owns has content that is not live yet. Saving a draft again without
     * a real change gives it a new version number, but doesn't count.
     */
    public function isNeededFor(DataObject $record): bool
    {
        return self::isStaged($record)
            && $record->isInDB()
            && $record->isPublished()
            && $record->isOnDraft()
            // Quick check on version numbers, before looking at the content
            && $record->stagesDifferRecursive()
            && StageComparison::create($record)->hasDifferences();
    }

    public static function isStaged(DataObject $record): bool
    {
        return $record->hasExtension(Versioned::class) && $record->hasStages();
    }

    private function getMarkup(DataObject $record): string
    {
        $label = _t(self::class . '.LABEL', 'What is modified?');

        return HTML::createTag('button', [
            'type' => 'button',
            'class' => 'btn btn-secondary font-icon-edit-list what-is-modified-button',
            'aria-haspopup' => 'dialog',
            'title' => _t(self::class . '.DESCRIPTION', 'Show the differences between draft and live'),
            'data-what-is-modified' => WhatIsModifiedController::singleton()->getDiffLink($record),
            'data-close' => _t(self::class . '.CLOSE', 'Close'),
            'data-loading' => _t(self::class . '.LOADING', 'Comparing draft and live…'),
            'data-error' => _t(self::class . '.ERROR', 'The differences could not be loaded. Please try again.'),
            'data-unsaved' => _t(
                self::class . '.UNSAVED',
                'You have unsaved edits. Save the draft first to see them here.'
            ),
        ], htmlspecialchars($label));
    }
}
