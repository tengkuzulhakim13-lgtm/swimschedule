<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Design rule: colours come from the Tailwind tokens in resources/css/app.css,
 * never from hex values written in Blade views.
 */
class NoHardCodedColoursTest extends TestCase
{
    /** Scaffold page that will be replaced; it ships with Laravel's own colours. */
    private const IGNORED = ['welcome.blade.php'];

    public function test_blade_views_contain_no_hex_colours(): void
    {
        $views = dirname(__DIR__, 2).'/resources/views';
        $offenders = [];

        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($views));
        foreach ($files as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php') || in_array($file->getFilename(), self::IGNORED, true)) {
                continue;
            }

            if (preg_match('/#[0-9a-fA-F]{3}(?:[0-9a-fA-F]{3})?\b/', file_get_contents($file->getPathname()))) {
                $offenders[] = substr($file->getPathname(), strlen($views) + 1);
            }
        }

        $this->assertSame([], $offenders, 'Use design-token classes instead of hex colours in: '.implode(', ', $offenders));
    }
}
