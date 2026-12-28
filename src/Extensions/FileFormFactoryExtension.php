<?php

namespace Sunnysideup\WhatIsModified\Extensions;

use SilverStripe\AssetAdmin\Forms\FileFormFactory;
use SilverStripe\Control\RequestHandler;
use SilverStripe\Core\Extension;
use SilverStripe\Forms\FieldList;
use Sunnysideup\WhatIsModified\Model\DiffButton;

/**
 * @extends Extension<FileFormFactory>
 */
class FileFormFactoryExtension extends Extension
{
    protected function updateFormActions(
        FieldList $actions,
        ?RequestHandler $controller,
        string $formName,
        array $context = []
    ): void {
        // Only the main file editor, not the "insert file" and "insert link" dialogs
        if ((($context['Type'] ?? '') ?: FileFormFactory::TYPE_ADMIN) === FileFormFactory::TYPE_ADMIN) {
            DiffButton::singleton()->addTo($actions, $context['Record'] ?? null);
        }
    }
}
