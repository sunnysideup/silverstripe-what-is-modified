<?php

namespace Sunnysideup\WhatIsModified\Model;

use Generator;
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
     * Whether there is anything to show. Doesn't build any edit forms.
     */
    public function hasDifferences(): bool
    {
        return $this->getDifferences()->valid();
    }

    /**
     * One entry per record that differs, the main record first.
     *
     * @return ArrayList<ArrayData>
     */
    public function getItems(): ArrayList
    {
        $items = ArrayList::create();
        foreach ($this->getDifferences() as [$status, $record, $comparison]) {
            $items->push($this->makeItem($record, $status, $comparison));
        }

        return $items;
    }

    /**
     * @return Generator<array{string, DataObject, ?FieldComparison}>
     */
    private function getDifferences(): Generator
    {
        $draftRecords = $this->collect(Versioned::DRAFT);
        $liveRecords = $this->collect(Versioned::LIVE);
        // Swapping a has_one, such as an image, already shows as a changed field
        $draftHasOnes = $this->getHasOneKeys($draftRecords);
        $liveHasOnes = $this->getHasOneKeys($liveRecords);
        $swappedIn = array_diff_key($draftHasOnes, $liveHasOnes);
        $swappedOut = array_diff_key($liveHasOnes, $draftHasOnes);

        foreach ($draftRecords as $key => $draft) {
            $live = $liveRecords[$key] ?? null;
            if (!$this->canView($draft, Versioned::DRAFT) || ($live && !$this->canView($live, Versioned::LIVE))) {
                continue;
            }

            if ($live) {
                $comparison = FieldComparison::create($draft, $live);
                if ($live->Version !== $draft->Version && $comparison->hasChanges()) {
                    yield ['modified', $draft, $comparison];
                }
            } elseif (!$draft->isPublished()) {
                yield ['new', $draft, FieldComparison::create($draft)];
            } elseif (!isset($swappedIn[$key])) {
                yield ['linked', $draft, null];
            }
        }

        foreach (array_diff_key($liveRecords, $draftRecords, $swappedOut) as $live) {
            if ($this->canView($live, Versioned::LIVE)) {
                yield ['removed', $live, null];
            }
        }
    }

    private function canView(DataObject $record, string $stage): bool
    {
        return Versioned::withVersionedMode(function () use ($record, $stage): bool {
            Versioned::set_stage($stage);

            return (bool) $record->canView();
        });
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
     * Keys of records that a has_one points to.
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
