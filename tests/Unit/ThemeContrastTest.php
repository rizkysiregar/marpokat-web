<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * MARPOKAT-THEME.md says the contrast of the pairs was never measured. This measures it (WCAG 2.x), from the tokens in
 * the theme file itself, so that a change of a colour cannot quietly break reading.
 */
class ThemeContrastTest extends TestCase
{
    private static string $css;

    public static function setUpBeforeClass(): void
    {
        self::$css = (string) file_get_contents(dirname(__DIR__, 2).'/resources/css/marpokat-theme.css');
    }

    /** @return array<string, string> token => #rrggbb */
    private static function tokens(string $block): array
    {
        preg_match_all('/--mp-([a-z0-9-]+):\s*(#[0-9a-fA-F]{6})/', $block, $m, PREG_SET_ORDER);

        return array_column(array_map(fn ($x) => [$x[1], strtolower($x[2])], $m), 1, 0);
    }

    /** @return array<string, string> */
    private static function mode(string $mode): array
    {
        $pattern = $mode === 'light' ? '/^:root\s*\{(.*?)^\}/ms' : '/^:root\[data-theme="dark"\]\s*\{(.*?)^\}/ms';
        $this_ = preg_match($pattern, self::$css, $block);
        self::assertSame(1, $this_, "the $mode block of the theme was not found");

        return self::tokens($block[1]);
    }

    private static function luminance(string $hex): float
    {
        [$r, $g, $b] = array_map(fn ($c) => hexdec($c) / 255, str_split(ltrim($hex, '#'), 2));
        $f = fn ($c) => $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;

        return 0.2126 * $f($r) + 0.7152 * $f($g) + 0.0722 * $f($b);
    }

    private static function ratio(string $a, string $b): float
    {
        $la = self::luminance($a);
        $lb = self::luminance($b);

        return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
    }

    /** @return array<string, array{string, string, string, float}> */
    public static function pairs(): array
    {
        // [text, background, why, minimum]. 4.5 is WCAG AA for text; 3 is AA for interface parts such as a focus ring.
        $text = [
            ['ink', 'bg', 'body text on the page'], ['ink', 'surface', 'body text on cards'], ['ink', 'surface-2', 'text on sunken areas'],
            ['ink-soft', 'bg', 'supporting text on the page'], ['ink-soft', 'surface', 'supporting text on cards'], ['ink-soft', 'surface-2', 'supporting text on sunken areas'],
            ['on-primary', 'primary', 'primary button'], ['on-primary', 'primary-hover', 'primary button, hovered'],
            ['on-flesh', 'flesh', 'soft button, chip, badge, summary'], ['on-skin', 'skin', 'top bar and code blocks'],
            ['ink-soft', 'flesh', 'supporting text on flesh'],
            ['primary', 'surface', 'links on cards'], ['primary', 'bg', 'links on the page'],
            ['success', 'surface', 'success text'], ['warn', 'surface', 'warning text'], ['danger', 'surface', 'error text on cards'], ['danger', 'bg', 'error text on the page'],
            ['surface', 'pit', 'pit badge'], ['surface', 'danger', 'danger button and badge'],
        ];
        $rows = [];
        foreach (['light', 'dark'] as $mode) {
            foreach ($text as [$fg, $bg, $why]) {
                $rows["$mode: $fg on $bg ($why)"] = [$mode, $fg, $bg, 4.5];
            }
            foreach ([['focus', 'bg'], ['focus', 'surface']] as [$fg, $bg]) {
                $rows["$mode: $fg ring on $bg"] = [$mode, $fg, $bg, 3.0];
            }
            foreach (range(1, 5) as $n) {
                $rows["$mode: avatar tone $n"] = [$mode, "av-$n-ink", "av-$n", 4.5];
            }
        }

        return $rows;
    }

    #[DataProvider('pairs')]
    public function test_the_pair_is_readable(string $mode, string $fg, string $bg, float $minimum): void
    {
        $t = self::mode($mode);
        $this->assertArrayHasKey($fg, $t);
        $this->assertArrayHasKey($bg, $t);
        $ratio = self::ratio($t[$fg], $t[$bg]);

        $this->assertGreaterThanOrEqual($minimum, $ratio, sprintf('%s on %s in %s mode is %.2f:1, needs %.1f:1', $fg, $bg, $mode, $ratio, $minimum));
    }

    public function test_the_system_dark_mode_and_the_chosen_dark_mode_are_the_same_colours(): void
    {
        // the theme repeats its dark colours: once for the system setting, once for data-theme="dark". They must not drift.
        preg_match('/@media \(prefers-color-scheme: dark\) \{\s*:root:not\(\[data-theme="light"\]\) \{(.*?)\n  \}\n\}/s', self::$css, $media);
        $this->assertNotEmpty($media, 'the system dark block was not found');
        $system = self::tokens($media[1]);
        $chosen = self::mode('dark');

        unset($system['shadow'], $chosen['shadow']);
        ksort($system);
        ksort($chosen);
        $this->assertSame($chosen, $system);
    }

    public function test_every_light_token_has_a_dark_one(): void
    {
        $light = array_keys(self::mode('light'));
        $dark = array_keys(self::mode('dark'));

        $this->assertSame([], array_values(array_diff($light, $dark)), 'light tokens without a dark value');
    }
}
