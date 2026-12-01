<?php

namespace Tests\Views;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

#[CoversNothing]
class StylesheetTest extends TestCase
{
    #[Test]
    public function it_gives_every_outline_none_rule_a_visible_focus_visible_counterpart(): void
    {
        $blocks = $this->ruleBlocks();
        $outlineNoneSelectors = [];

        foreach ($blocks as [$selectors, $declarations]) {
            if (preg_match('/(^|;)\s*outline\s*:\s*none\b/i', $declarations) === 1) {
                array_push($outlineNoneSelectors, ...$selectors);
            }
        }

        $this->assertNotEmpty($outlineNoneSelectors);

        foreach ($outlineNoneSelectors as $selector) {
            $focusVisibleSelector = preg_replace('/:focus(-within)?\b/', '', $selector).':focus-visible';

            $this->assertTrue(
                $this->hasVisibleFocusRule($blocks, $focusVisibleSelector),
                "{$selector} sets outline: none without a {$focusVisibleSelector} rule that sets an outline or box-shadow.",
            );
        }
    }

    #[Test]
    public function it_balances_headings_and_prettifies_paragraphs(): void
    {
        $css = $this->stylesheet();

        $this->assertMatchesRegularExpression('/text-wrap\s*:\s*balance\b/', $css);
        $this->assertMatchesRegularExpression('/text-wrap\s*:\s*pretty\b/', $css);
    }

    #[Test]
    public function it_no_longer_fades_muted_text_to_a_low_contrast_grey(): void
    {
        foreach ($this->ruleBlocks() as [$selectors, $declarations]) {
            $fadesMutedText = preg_match('/color\s*:\s*var\(--color-muted\)/', $declarations) === 1
                && preg_match('/(^|;)\s*opacity\s*:\s*0?\.7\b/', $declarations) === 1;

            $this->assertFalse($fadesMutedText, implode(', ', $selectors).' still renders muted text at 0.7 opacity (#959199).');
        }

        $this->assertStringNotContainsStringIgnoringCase('#959199', $this->stylesheet());
    }

    /**
     * @param  list<array{list<string>, string}>  $blocks
     */
    private function hasVisibleFocusRule(array $blocks, string $focusVisibleSelector): bool
    {
        foreach ($blocks as [$selectors, $declarations]) {
            if (! in_array($focusVisibleSelector, $selectors, true)) {
                continue;
            }

            if (preg_match('/(^|;)\s*(outline|box-shadow)\s*:\s*(?!none\b)[^;]+/i', $declarations) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<array{list<string>, string}>
     */
    private function ruleBlocks(): array
    {
        preg_match_all('/([^{}]+)\{([^{}]*)\}/', $this->stylesheet(), $matches, PREG_SET_ORDER);

        return array_map(fn (array $match): array => [
            array_map(fn (string $selector): string => preg_replace('/\s+/', ' ', trim($selector)), explode(',', $match[1])),
            trim($match[2]),
        ], $matches);
    }

    private function stylesheet(): string
    {
        $css = file_get_contents(public_path('styles.css'));

        return preg_replace('#/\*.*?\*/#s', '', $css);
    }
}
