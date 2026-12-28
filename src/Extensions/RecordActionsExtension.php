<?php

namespace Sunnysideup\WhatIsModified\Extensions;

use SilverStripe\Core\Extension;
use SilverStripe\Forms\FieldList;
use SilverStripe\ORM\DataObject;
use SilverStripe\Security\Permission;
use SilverStripe\Versioned\Versioned;
use Sunnysideup\WhatIsModified\Model\DiffButton;
use Sunnysideup\WhatIsModified\Model\FieldComparison;

/**
 * @extends Extension<DataObject>
 */
class RecordActionsExtension extends Extension
{
    protected function updateCMSActions(FieldList $actions): void
    {
        DiffButton::singleton()->addTo($actions, $this->getOwner());
    }

    /**
     * The CMS compares version numbers, so saving a draft again marks it as modified
     * even if nothing changed. This compares the content too, which keeps the "Modified"
     * labels, the publish button and this module in agreement.
     */
    protected function updateStagesDiffer(bool &$stagesDiffer): void
    {
        if (!$stagesDiffer || !FieldComparison::config()->get('ignore_identical_versions')) {
            return;
        }

        $record = $this->getOwner();
        // Versioned also uses this for view permissions, so only change the result
        // for people who can view drafts
        if (!Permission::check($record->config()->get('non_live_permissions'))) {
            return;
        }

        $id = $record->ID ?: $record->OldID;
        $draft = Versioned::get_by_stage($record->baseClass(), Versioned::DRAFT)->byID($id);
        $live = Versioned::get_by_stage($record->baseClass(), Versioned::LIVE)->byID($id);
        if ($draft && $live) {
            $stagesDiffer = FieldComparison::create($draft, $live)->hasChanges(true);
        }
    }
}
