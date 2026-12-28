<?php

namespace Sunnysideup\WhatIsModified\Extensions;

use SilverStripe\Core\Extension;
use SilverStripe\Forms\FieldList;
use SilverStripe\ORM\DataObject;
use Sunnysideup\WhatIsModified\Model\DiffButton;

/**
 * @extends Extension<DataObject>
 */
class RecordActionsExtension extends Extension
{
    protected function updateCMSActions(FieldList $actions): void
    {
        DiffButton::singleton()->addTo($actions, $this->getOwner());
    }
}
