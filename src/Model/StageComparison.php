<?php

namespace Sunnysideup\WhatIsModified\Model;

use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\Model\ModelData;
use SilverStripe\ORM\DataObject;
use SilverStripe\Versioned\RecursivePublishable;
use SilverStripe\Versioned\Versioned;

/**
 * Compares the draft and live versions of a record and of everything it owns
 * (for example its content blocks), following the same "owns" relations as publishing.
 */
class StageComparison extends ModelData
{
    public function __construct(private readonly DataObject $record)
    {
        parent::__construct();
    }

    public function getTitle(): string
    {
        return (string) $this->record->getTitle();
    }

    /**
     * One entry per record that differs, the main record first.
     *
     * @return ArrayList<ArrayData>
     */
    public function getItems(): ArrayList
    {
        $draftRecords = $this->collect(Versioned::DRAFT);
        $liveRecords = $this->collect(Versioned::LIVE);
        $shownAsField = $this->getHasOneKeys([...array_values($draftRecords), ...array_values($liveRecords)]);
        $items = ArrayList::create();

        foreach ($draftRecords as $key => $draft) {
            $live = $liveRecords[$key] ?? null;
            $status = match (true) {
                $live && $live->Version !== $draft->Version => 'modified',
                $live !== null => null,
                $draft->isPublished() => 'linked',
                default => 'new',
            };
            if ($status === null
                || ($status === 'linked' && isset($shownAsField[$key]))
                || !$draft->canView()
            ) {
                continue;
            }

            $comparison = $status === 'linked' ? null : FieldComparison::create($draft, $live);
            $item = $this->makeItem($draft, $status, $comparison);
            // Leave out records that were saved again without a real change
            if ($status !== 'modified' || $item->Fields->exists() || $item->HiddenFields) {
                $items->push($item);
            }
        }

        foreach (array_diff_key($liveRecords, $draftRecords, $shownAsField) as $live) {
            if ($live->canView()) {
                $items->push($this->makeItem($live, 'removed'));
            }
        }

        return $items;
    }

    public function forTemplate(): string
    {
        return (string) $this->renderWith(self::class);
    }

    private function makeItem(DataObject $record, string $status, ?FieldComparison $comparison = null): ArrayData
    {
        $labels = [
            'modified' => _t(self::class . '.MODIFIED', 'Modified'),
            'new' => _t(self::class . '.NEW', 'New'),
            'linked' => _t(self::class . '.LINKED', 'Added here'),
            'removed' => _t(self::class . '.REMOVED', 'Removed'),
        ];

        return ArrayData::create([
            'Title' => $record->getTitle() ?: '#' . $record->ID,
            'Type' => $record->i18n_singular_name(),
            'Status' => $status,
            'StatusLabel' => $labels[$status],
            'IsMain' => $record->ID === $this->record->ID && $record->baseClass() === $this->record->baseClass(),
            'Fields' => $comparison?->getFields() ?? ArrayList::create(),
            'HiddenFields' => $comparison?->getHiddenFieldLabels() ?? '',
        ]);
    }

    /**
     * Keys of records that a has_one points to. Swapping one of those, such as an image,
     * already shows as a changed field.
     *
     * @param DataObject[] $records
     * @return array<string, true>
     */
    private function getHasOneKeys(array $records): array
    {
        $keys = [];
        foreach ($records as $record) {
            foreach ($record->hasOne() as $relation => $class) {
                $id = (int) $record->getField($relation . 'ID');
                if ($id && $class !== DataObject::class) {
                    $keys[DataObject::getSchema()->baseDataClass($class) . '-' . $id] = true;
                }
            }
        }

        return $keys;
    }

    /**
     * The record and all staged records it owns, as they are on one stage.
     *
     * @return array<string, DataObject>
     */
    private function collect(string $stage): array
    {
        return Versioned::withVersionedMode(function () use ($stage): array {
            Versioned::set_stage($stage);

            $start = DataObject::get($this->record->baseClass())->byID($this->record->ID);
            $queue = $start ? [$start] : [];
            $seen = [];
            $found = [];

            while ($record = array_shift($queue)) {
                $key = $record->baseClass() . '-' . $record->ID;
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;

                if (DiffButton::isStaged($record)) {
                    $found[$key] = $record;
                }
                // Records without stages can still own records that have them
                if ($record->hasExtension(RecursivePublishable::class)) {
                    array_push($queue, ...array_values($record->findOwned(false)->toArray()));
                }
            }

            return $found;
        });
    }
}
