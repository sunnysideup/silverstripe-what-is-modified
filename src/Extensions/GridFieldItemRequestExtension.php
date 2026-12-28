<?php

namespace Sunnysideup\WhatIsModified\Extensions;

use SilverStripe\Core\Extension;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\GridField\GridFieldDetailForm_ItemRequest;
use Sunnysideup\WhatIsModified\Model\DiffButton;

/**
 * @extends Extension<GridFieldDetailForm_ItemRequest>
 */
class GridFieldItemRequestExtension extends Extension
{
    protected function updateFormActions(FieldList $actions): void
    {
        DiffButton::singleton()->addTo($actions, $this->getOwner()->getRecord());
    }
}
