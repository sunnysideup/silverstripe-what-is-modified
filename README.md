# What is a modified - a Silverstripe module that shows the difference between the Draft (Stage) and the Published (Live) version.

[![Build Status](https://travis-ci.org/sunnysideup/silverstripe-what-is-modified.svg?branch=master)](https://travis-ci.org/sunnysideup/silverstripe-what-is-modified)
[![Scrutinizer Code Quality](https://scrutinizer-ci.com/g/sunnysideup/silverstripe-what-is-modified/badges/quality-score.png?b=master)](https://scrutinizer-ci.com/g/sunnysideup/silverstripe-what-is-modified/?branch=master)
[![codecov.io](https://codecov.io/github/sunnysideup/silverstripe-what-is-modified/coverage.svg?branch=master)](https://codecov.io/github/sunnysideup/silverstripe-what-is-modified?branch=master)

[![Latest Stable Version](https://poser.pugx.org/sunnysideup/what-is-modified/version)](https://packagist.org/packages/sunnysideup/what-is-modified)
[![License](https://poser.pugx.org/sunnysideup/what-is-modified/license)](https://packagist.org/packages/sunnysideup/what-is-modified)
[![Monthly Downloads](https://poser.pugx.org/sunnysideup/what-is-modified/d/monthly)](https://packagist.org/packages/sunnysideup/what-is-modified)

## Requirements

See [composer.json](composer.json) for details.

### Suggested modules

See [composer.json](composer.json) for details.

## Usage

```shell
composer require sunnysideup/what-is-modified
```

Adds a **What is modified?** button next to *Save* and *Publish* in the Silverstripe CMS 6.
It opens a dialog showing what differs between the draft and the live version.

- Works for every record with draft and live stages: pages, records in a `GridField` or `ModelAdmin`, and files.
- Only appears when there is something to publish, on the record itself or on something it `owns`, such as content blocks.
- Only does a quick content check when the form opens, and only if the version numbers differ.
  The differences are worked out when it is clicked.

### Installation

The module isn't on Packagist. Put it in a folder of your project, for example `modules/what-is-modified`,
and add that folder as a repository:

```bash
composer config repositories.what-is-modified path modules/what-is-modified
composer require sunnysideup/what-is-modified:@dev
vendor/bin/sake db:build --flush
```

### What it shows

- Only saved drafts are compared. If the form has unsaved edits, the dialog says so.
- Fields use the labels and order of the edit form.
- Changed fields that aren't in the edit form are listed by name only, as they may be hidden on purpose.
- If a change to formatted content can't be seen, such as a new link target, the HTML source is compared.
- Owned records are marked as modified, new, added here or removed.
- Password and hidden fields are listed by name only.
- People only see records that they can view.

### Configuration

Leave out more fields:

```yaml
Sunnysideup\WhatIsModified\Model\FieldComparison:
  ignored_fields:
    - Sort
```

Silverstripe marks a record as modified when the draft was saved again, even if nothing changed.
This module compares the content too, so such records count as published for people who can view drafts.
To go back to the standard behaviour:

```yaml
Sunnysideup\WhatIsModified\Model\FieldComparison:
  ignore_identical_versions: false
```

Remove the button from one kind of editor, for example files:

```yaml
---
After: '#what-is-modified-assets'
---
SilverStripe\AssetAdmin\Forms\FileFormFactory:
  extensions:
    WhatIsModified: null
```

### Limits

- Relations that aren't in `owns` are not compared, for example a plain `many_many` to tags.
- Blocks edited inline have no button of their own. Their changes are shown on the page.
- Line breaks in plain text fields are not shown.

## Contributing

We welcome any contributions.
See [CONTRIBUTING.md](CONTRIBUTING.md) for more details.

## Paid assistance

You can pay us to create an improved / adapted version of this module for your own projects.
Please contact us if you like to find out more: [www.sunnysideup.co.nz](https://www.sunnysideup.co.nz).

## Author

Sunny Side Up Ltd.

## Looking for Silverstripe Modules?

To find other modules, please visit [ssmods.com](https://ssmods.com/).
