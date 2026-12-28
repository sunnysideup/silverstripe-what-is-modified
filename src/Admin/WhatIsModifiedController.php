<?php

namespace Sunnysideup\WhatIsModified\Admin;

use SilverStripe\Admin\AdminController;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\ORM\DataObject;
use SilverStripe\Versioned\Versioned;
use Sunnysideup\WhatIsModified\Model\DiffButton;
use Sunnysideup\WhatIsModified\Model\StageComparison;

/**
 * Returns the differences for one record as an HTML fragment.
 */
class WhatIsModifiedController extends AdminController
{
    private static ?string $url_segment = 'what-is-modified';

    // Anyone who can use the CMS. Access to the record itself is checked in diff().
    private static string|array $required_permission_codes = 'CMS_ACCESS';

    private static array $allowed_actions = [
        'diff',
    ];

    public function getDiffLink(DataObject $record): string
    {
        return $this->Link('diff/' . str_replace('\\', '-', $record->baseClass()) . '/' . $record->ID);
    }

    public function diff(HTTPRequest $request): HTTPResponse
    {
        $class = str_replace('-', '\\', (string) $request->param('ID'));
        $id = (int) $request->param('OtherID');

        if (!$id
            || !is_subclass_of($class, DataObject::class)
            || !DiffButton::isStaged(DataObject::singleton($class))
        ) {
            $this->httpError(404);
        }

        $draft = Versioned::get_by_stage($class, Versioned::DRAFT)->byID($id);
        $live = Versioned::get_by_stage($class, Versioned::LIVE)->byID($id);

        if (!$draft || !$live) {
            $this->httpError(404);
        }
        if (!$draft->canView()) {
            $this->httpError(403);
        }

        $html = StageComparison::create($draft)->forTemplate();

        return $this->getResponse()
            ->addHeader('Content-Type', 'text/html; charset=utf-8')
            ->setBody($html);
    }
}
