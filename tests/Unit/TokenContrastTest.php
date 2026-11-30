<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * I6: the colour tokens in resources/css/app.css give text a contrast of at least 4.5:1 (WCAG AA) on every
 * background it is used on, including the light "-soft" tints (12–14% of the colour mixed with white, the
 * same mix as the theme block), and form field borders reach 3:1 (non-text contrast). Fixing a failure means
 * changing the token, not a page. The bright accent is for bars and graphics only; teal text uses accent-ink.
 */
class TokenContrastTest extends TestCase
{
    /** [text token, background token] pairs used by the views and components. */
    private const PAIRS = [
        ['ink', 'card'], ['ink', 'page'], ['muted', 'card'], ['muted', 'page'], ['muted', 'primary-soft'],
        ['primary', 'card'], ['primary', 'page'], ['primary', 'primary-soft'], ['white', 'primary'],
        ['accent-ink', 'card'], ['accent-ink', 'page'], ['white', 'danger'], ['danger', 'card'], ['danger', 'danger-soft'],
        ['success', 'card'], ['success', 'success-soft'], ['warning', 'card'], ['warning', 'warning-soft'], ['warning', 'page'],
    ];

    public function test_the_field_border_reaches_3_to_1_on_white_and_the_page(): void
    {
        $colours = $this->tokens();

        foreach (['card', 'page'] as $background) {
            $ratio = $this->ratio($colours['field'], $colours[$background]);
            $this->assertGreaterThanOrEqual(3.0, round($ratio, 2), "The field border on {$background} is only ".round($ratio, 2).':1');
        }
    }

    public function test_no_view_uses_the_bright_accent_for_text(): void
    {
        $views = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(dirname(__DIR__, 2).'/resources/views', \FilesystemIterator::SKIP_DOTS));

        foreach ($views as $file) {
            $this->assertDoesNotMatchRegularExpression('/\btext-accent(?![-\w])/', file_get_contents($file->getPathname()), $file->getPathname().' uses text-accent; teal text must use text-accent-ink.');
        }
    }

    public function test_text_tokens_reach_4_5_to_1_on_their_backgrounds(): void
    {
        $colours = $this->tokens();

        foreach (self::PAIRS as [$text, $background]) {
            $ratio = $this->ratio($colours[$text], $colours[$background]);
            $this->assertGreaterThanOrEqual(4.5, round($ratio, 2), "text-{$text} on {$background} is only ".round($ratio, 2).':1');
        }
    }

    /** @return array<string, array{int, int, int}> */
    private function tokens(): array
    {
        $css = file_get_contents(dirname(__DIR__, 2).'/resources/css/app.css');
        preg_match_all('/--color-([a-z-]+):\s*#([0-9a-f]{6});/i', $css, $hex, PREG_SET_ORDER);
        preg_match_all('/--color-([a-z]+)-soft:\s*color-mix\(in srgb, var\(--color-\1\) (\d+)%, white\);/', $css, $soft, PREG_SET_ORDER);

        $colours = ['white' => [255, 255, 255]];
        foreach ($hex as [, $name, $value]) {
            $colours[$name] = array_map('hexdec', str_split($value, 2));
        }
        foreach ($soft as [, $name, $percent]) {
            $colours[$name.'-soft'] = array_map(fn (int $c) => $c * $percent / 100 + 255 * (1 - $percent / 100), $colours[$name]);
        }

        $this->assertArrayHasKey('primary-soft', $colours, 'The -soft tints were not found in app.css.');

        return $colours;
    }

    private function ratio(array $a, array $b): float
    {
        [$high, $low] = [max($this->luminance($a), $this->luminance($b)), min($this->luminance($a), $this->luminance($b))];

        return ($high + 0.05) / ($low + 0.05);
    }

    private function luminance(array $rgb): float
    {
        [$r, $g, $b] = array_map(function (float $c) {
            $c /= 255;

            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }, $rgb);

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    }
}
