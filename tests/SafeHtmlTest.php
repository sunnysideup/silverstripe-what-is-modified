<?php

namespace Sunnysideup\WhatIsModified\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use SilverStripe\Dev\SapphireTest;
use Sunnysideup\WhatIsModified\Model\SafeHtml;

class SafeHtmlTest extends SapphireTest
{
    protected $usesDatabase = false;

    public static function provideUnsafe(): array
    {
        return [
            'script' => ['<p>Hi</p><script>evil()</script>'],
            'event handler' => ['<img src="x" onerror="evil()">'],
            'script link' => ['<a href="javascript:evil()">Hi</a>'],
            'obscured script link' => ["<a href=\" java\tscript:evil()\">Hi</a>"],
            'nested in unknown tag' => ['<form><p onclick="evil()">Hi</p></form>'],
            'svg' => ['<svg><a onclick="evil()">Hi</a></svg>'],
        ];
    }

    #[DataProvider('provideUnsafe')]
    public function testRemovesScripts(string $html): void
    {
        $this->assertStringNotContainsString('evil', SafeHtml::create()->clean($html));
    }

    public function testKeepsElementsAndTextOnly(): void
    {
        $html = '<p>Hi</p><!-- note --><?note ?>';
        $this->assertSame('<p>Hi</p>', trim(SafeHtml::create()->clean($html)));
    }

    public function testKeepsFormatting(): void
    {
        $html = '<p>A <strong>bold</strong> <ins>word</ins></p>';
        $this->assertSame($html, trim(SafeHtml::create()->clean($html)));
    }
}
