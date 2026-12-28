<?php

namespace Sunnysideup\WhatIsModified\Model;

use SilverStripe\Assets\Image;
use SilverStripe\Core\Config\Configurable;
use SilverStripe\Core\Convert;
use SilverStripe\Core\Injector\Injectable;
use SilverStripe\Forms\FormField;
use SilverStripe\Forms\SelectField;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\ORM\DataObject;
use SilverStripe\ORM\FieldType\DBBoolean;
use SilverStripe\ORM\FieldType\DBCurrency;
use SilverStripe\ORM\FieldType\DBDate;
use SilverStripe\ORM\FieldType\DBField;
use SilverStripe\ORM\FieldType\DBHTMLText;
use SilverStripe\ORM\FieldType\DBHTMLVarchar;
use SilverStripe\ORM\FieldType\DBTime;
use SilverStripe\Versioned\Versioned;
use SilverStripe\View\Parsers\HtmlDiff;
use SilverStripe\View\Parsers\ShortcodeParser;

/**
 * Compares the fields of one record on draft and live.
 */
class FieldComparison
{
    use Configurable;
    use Injectable;

    /**
     * Fields that are never shown. Can be extended in YAML.
     */
    private static array $ignored_fields = [
        'ID',
        'RecordID',
        'Version',
        'Created',
        'LastEdited',
    ];

    /**
     * @var array<string, FormField>|null
     */
    private ?array $formFields = null;

    public function __construct(
        private readonly DataObject $draft,
        private readonly ?DataObject $live = null
    ) {
    }

    /**
     * Changed fields, labelled and ordered as they are in the edit form.
     *
     * @return ArrayList<ArrayData>
     */
    public function getFields(): ArrayList
    {
        $changed = $this->getChangedFieldNames();
        if (!$changed) {
            return ArrayList::create();
        }

        $formFields = $this->getFormFields();
        $entries = [];

        foreach ($changed as $name) {
            $relation = $this->getHasOneName($name);
            $formField = $formFields[$name] ?? $formFields[$relation] ?? null;
            if ($formField) {
                $entries[$formField->getName()] = ArrayData::create([
                    'Name' => $name,
                    'Title' => $this->getLabel($name, $relation, $formField),
                    'Diff' => DBField::create_field('HTMLFragment', $this->getDiff($name, $relation, $formField)),
                ]);
            }
        }

        $ordered = array_map(
            fn (FormField $field) => $entries[$field->getName()] ?? null,
            array_values($formFields)
        );

        return ArrayList::create(array_values(array_filter($ordered)));
    }

    /**
     * Labels of changed fields that aren't in the edit form. Their values are not shown,
     * as they may have been left out of the form on purpose.
     */
    public function getHiddenFieldLabels(): string
    {
        // Everything has changed in a new record, so this would only be noise
        if (!$this->live) {
            return '';
        }

        $formFields = $this->getFormFields();
        $labels = [];
        foreach ($this->getChangedFieldNames() as $name) {
            $relation = $this->getHasOneName($name);
            if (!isset($formFields[$name]) && !isset($formFields[$relation])) {
                $labels[] = $this->getLabel($name, $relation, null);
            }
        }

        return implode(', ', $labels);
    }

    /**
     * @return string[]
     */
    private function getChangedFieldNames(): array
    {
        $draft = $this->draft->toMap();
        $live = $this->live?->toMap() ?? [];
        $ignored = static::config()->get('ignored_fields');
        $changed = [];

        foreach (array_keys($draft + $live) as $name) {
            // The second check leaves out composite and calculated values
            if (in_array($name, $ignored, true) || !$this->getDBField($name)) {
                continue;
            }
            // NULL, '' and 0 all count as empty
            $from = $live[$name] ?? null ?: '';
            $to = $draft[$name] ?? null ?: '';
            if ((string) $from !== (string) $to) {
                $changed[] = $name;
            }
        }

        return $changed;
    }

    /**
     * @return array<string, FormField>
     */
    private function getFormFields(): array
    {
        if ($this->formFields !== null) {
            return $this->formFields;
        }

        $fields = $this->draft->getCMSFields()->dataFields();
        if ($this->draft->hasMethod('getSettingsFields')) {
            $fields += $this->draft->getSettingsFields()->dataFields();
        }

        return $this->formFields = $fields;
    }

    private function getHasOneName(string $fieldName): string
    {
        $relation = str_ends_with($fieldName, 'ID') ? substr($fieldName, 0, -2) : '';

        return $relation && array_key_exists($relation, $this->draft->hasOne()) ? $relation : '';
    }

    private function getDBField(string $name): ?DBField
    {
        $field = $this->draft->dbObject($name) ?? $this->live?->dbObject($name);

        return $field instanceof DBField ? $field : null;
    }

    private function getLabel(string $name, string $relation, ?FormField $formField): string
    {
        $title = $formField ? trim(strip_tags((string) $formField->Title())) : '';

        return $title ?: $this->draft->fieldLabel($relation ?: $name);
    }

    private function getDiff(string $name, string $relation, FormField $formField): string
    {
        $dbField = $this->getDBField($name);

        if ($relation) {
            return $this->replaced(
                $this->live ? $this->describeRelation($this->live, $relation, Versioned::LIVE) : '',
                $this->describeRelation($this->draft, $relation, Versioned::DRAFT)
            );
        }

        $from = (string) $this->live?->getField($name);
        $to = (string) $this->draft->getField($name);

        if ($dbField instanceof DBHTMLText || $dbField instanceof DBHTMLVarchar) {
            return $this->getHtmlDiff($from, $to);
        }

        if ($formField instanceof SelectField || $dbField instanceof DBBoolean || $this->hasNiceFormat($dbField)) {
            return $this->replaced(
                $this->live ? Convert::raw2xml($this->describeValue($name, $from, $formField)) : '',
                Convert::raw2xml($this->describeValue($name, $to, $formField))
            );
        }

        return HtmlDiff::compareHtml($from, $to, true);
    }

    /**
     * Shows formatted content with the changes marked. When the change can't be seen
     * that way, such as a different link target or CSS class, it shows the source instead.
     */
    private function getHtmlDiff(string $from, string $to): string
    {
        $parser = ShortcodeParser::get_active();
        $html = HtmlDiff::compareHtml($parser->parse($from), $parser->parse($to));
        $html = SafeHtml::create()->clean($html);

        if ($this->hasVisibleChange($html)) {
            return $html;
        }

        return '<code>' . HtmlDiff::compareHtml($from, $to, true) . '</code>';
    }

    private function hasVisibleChange(string $html): bool
    {
        $content = [];
        foreach (['del', 'ins'] as $tag) {
            preg_match_all("#<$tag>(.*?)</$tag>#s", $html, $matches);
            $text = strip_tags(implode(' ', $matches[1]), '<img>');
            $content[$tag] = trim(preg_replace('/\s+/', ' ', $text));
        }

        return $content['del'] !== $content['ins'];
    }

    private function hasNiceFormat(?DBField $field): bool
    {
        return $field instanceof DBDate || $field instanceof DBTime || $field instanceof DBCurrency;
    }

    private function describeValue(string $name, string $value, FormField $formField): string
    {
        $dbField = $this->getDBField($name);

        if ($formField instanceof SelectField) {
            $option = $formField->getSource()[$value] ?? null;
            if (is_scalar($option) && (string) $option !== '') {
                return (string) $option;
            }
        }
        if ($dbField instanceof DBBoolean) {
            return $value
                ? _t(self::class . '.YES', 'Yes')
                : _t(self::class . '.NO', 'No');
        }
        if ($value !== '' && $this->hasNiceFormat($dbField)) {
            return (string) DBField::create_field($dbField::class, $value)->Nice();
        }

        return $value;
    }

    private function describeRelation(DataObject $record, string $relation, string $stage): string
    {
        return Versioned::withVersionedMode(function () use ($record, $relation, $stage): string {
            Versioned::set_stage($stage);

            $id = (int) $record->getField($relation . 'ID');
            $related = $id ? $record->getComponent($relation) : null;
            if (!$related?->isInDB()) {
                return $id ? '#' . $id : '';
            }
            if (!$related->canView()) {
                return '#' . $id;
            }

            $html = Convert::raw2xml($related->getTitle() ?: '#' . $id);
            if ($related instanceof Image && ($thumbnail = $related->FitMax(240, 160))) {
                $html = $thumbnail->forTemplate() . ' ' . $html;
            }

            return $html;
        });
    }

    /**
     * For values that are replaced as a whole. Expects safe HTML.
     */
    private function replaced(string $from, string $to): string
    {
        return ($from === '' ? '' : "<del>$from</del> ") . ($to === '' ? '' : "<ins>$to</ins>");
    }
}
