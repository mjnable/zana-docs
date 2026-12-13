<?php

declare(strict_types=1);

namespace Zana\Docs\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Keeps the documentation honest: every embedded code block matches its
 * example source (see Examples; fix drift with bin/sync-examples.php), every
 * example is shown somewhere, and every examples/guides script prints its
 * .out file.
 */
final class DocsTest extends TestCase
{
    public function testEveryEmbeddedExampleMatchesItsSource(): void
    {
        $checked = 0;
        $problems = [];
        foreach (Examples::pages() as $page) {
            foreach (Examples::embedded($page) as $block) {
                $checked++;
                $source = Examples::source($block['reference']);
                $problems[] = match (true) {
                    $block['code'] === null => "{$page}:{$block['line']}: no code block follows the marker.",
                    $source === null => "{$page}:{$block['line']}: {$block['reference']} does not exist.",
                    $source !== $block['code'] => "{$page}:{$block['line']}: the block differs from {$block['reference']} (run bin/sync-examples.php).",
                    default => null,
                };
            }
        }

        $problems = array_values(array_filter($problems));
        $this->assertSame([], $problems, implode("\n", $problems));
        $this->assertGreaterThan(40, $checked, 'the pages embed tested examples');
    }

    public function testLlmsTxtListsEveryPageAndIsCurrent(): void
    {
        $listed = array_merge(...array_values(Llms::pages()));
        $pages = array_values(array_filter(Examples::pages(), static fn (string $page): bool => basename($page) !== 'README.md'));
        sort($listed);
        sort($pages);

        $this->assertSame($pages, $listed, 'every page is in llms.txt');
        $this->assertSame(Llms::index(), str_replace("\r\n", "\n", (string) file_get_contents(Examples::ROOT . '/llms.txt')), 'llms.txt is out of date (run php bin/llms.php)');
    }

    public function testTheUiStandardIsCompleteAndListedForAgents(): void
    {
        // FE-88: one standard, the sections its scope promises, in the index agents read.
        $standard = str_replace("\r\n", "\n", (string) file_get_contents(Examples::ROOT . '/standards/ui-ux.md'));
        $sections = ['Purpose and scope', 'Design references', 'Principles', 'Application shell and navigation', 'Typography and hierarchy', 'Colour and design tokens', 'Spacing and layout', 'Components', 'Forms and validation', 'Tables, filters and records', 'Dashboards and charts', 'Dialogs and contextual actions', 'Loading, empty, success and error states', 'Responsive design', 'Accessibility', 'Implementation rules', 'Workflow and checklist for agents'];
        preg_match_all('/^## (\d+)\. (.+)$/m', $standard, $headings);
        $this->assertSame(array_map('strval', range(1, count($sections))), $headings[1], 'numbered in order');
        $this->assertSame($sections, $headings[2]);
        foreach ($sections as $i => $section) {
            $anchor = ($i + 1) . '-' . trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($section)), '-');
            $this->assertStringContainsString("](#{$anchor})", $standard, "the contents link {$section}");
        }
        $this->assertStringContainsString('WCAG 2.2 level AA is required', $standard);
        $this->assertStringContainsString('**patterns', $standard, 'the references are patterns, never copied');
        $this->assertStringContainsString("### Decoration\n", $standard, 'no decoration without meaning');
        $this->assertStringContainsString('No decoration without meaning', $standard, 'and it is on the checklist');
        $this->assertStringContainsString("**Choosing the theme** (2.43)", $standard, 'a dark theme comes with a switch');
        $this->assertStringContainsString('A dark theme comes with the theme switch', $standard, 'and it is on the checklist');

        $this->assertContains('standards/ui-ux.md', Llms::pages()['Standards']);
        $version = Llms::version();
        $this->assertStringContainsString("[Zana UI/UX standard](https://raw.githubusercontent.com/mjnable/zana-docs/{$version}/standards/ui-ux.md)", (string) file_get_contents(Examples::ROOT . '/llms.txt'));
        foreach (['README.md', 'ai-agents.md', 'cookbook/back-office.md', 'guides/maker.md'] as $page) {
            $this->assertMatchesRegularExpression('#\]\((\.\./)?standards/ui-ux\.md[)\#]#', (string) file_get_contents(Examples::ROOT . "/{$page}"), "{$page} links the standard");
        }

        // The tokens the standard names are the ones make:crud and the web skeleton ship.
        $tokens = (string) file_get_contents(Examples::ROOT . '/vendor/mj-zana/maker/stubs/assets-tokens.stub');
        preg_match_all('/`(--[a-z0-9-]+)`/', $standard, $named);
        foreach (array_unique($named[1]) as $token) {
            if (!str_contains($token, '…') && !in_array($token, ['--color-chart-1', '--color-chart-2', '--space-16'], true)) {   // examples of new names
                $this->assertStringContainsString("{$token}:", $tokens, "{$token} is a shipped token");
            }
        }
    }

    public function testTheGeneratedAgentInstructionsPointToTheStandardOfThisVersion(): void
    {
        // FE-88: what make:agents writes for this version, in every application, is the example's AGENTS.md.
        $version = Llms::version();
        $base = str_replace('\\', '/', sys_get_temp_dir()) . '/zana-docs-agents-' . bin2hex(random_bytes(4));
        mkdir($base);
        try {
            $files = (new \Zana\Maker\Generator($base))->planAgents($version);
        } finally {
            rmdir($base);
        }
        $agents = $files[0]->contents;

        $this->assertStringContainsString("\n## User interface\n", $agents);
        $this->assertStringContainsString("https://raw.githubusercontent.com/mjnable/zana-docs/{$version}/standards/ui-ux.md", $agents);
        $this->assertSame($agents, str_replace("\r\n", "\n", (string) file_get_contents(Examples::ROOT . '/' . WalkthroughTest::EXAMPLE . '/AGENTS.md')), 'the example is what make:agents writes');
        $this->assertSame("@AGENTS.md\n", $files[1]->contents, 'CLAUDE.md imports it, with no rule of its own');
    }

    public function testTheBannerNamesTheVersionThesePagesDocument(): void
    {
        $readme = (string) file_get_contents(Examples::ROOT . '/README.md');
        $version = Llms::version();

        $this->assertMatchesRegularExpression('/^> \*\*These pages document Zana ' . preg_quote($version, '/') . '[.,]/m', $readme, 'update the banner at the top of README.md');
    }

    public function testEveryExampleIsShownSomewhere(): void
    {
        $shown = [];
        foreach (Examples::pages() as $page) {
            foreach (Examples::embedded($page) as $block) {
                $shown[explode('#', $block['reference'])[0]] = true;
            }
        }

        // The walkthrough's application is checked file by file against the commands of its page instead (WalkthroughTest).
        $unshown = array_filter(Examples::sources(), static fn (string $source): bool => !isset($shown[$source]) && !str_starts_with($source, WalkthroughTest::EXAMPLE . '/'));
        $this->assertSame([], array_values($unshown), 'examples that no page shows');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function scripts(): iterable
    {
        foreach (glob(Examples::ROOT . '/examples/guides/*.php') ?: [] as $script) {
            yield basename($script) => [$script];
        }
    }

    #[DataProvider('scripts')]
    public function testTheExampleRunsAndPrintsWhatTheGuideShows(string $script): void
    {
        $expected = substr($script, 0, -4) . '.out';
        $this->assertFileExists($expected, 'every script has its expected output next to it');

        exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($script) . ' 2>&1', $output, $status);
        $actual = implode("\n", $output);

        $this->assertSame(0, $status, $actual);
        $this->assertSame(rtrim(str_replace("\r\n", "\n", (string) file_get_contents($expected))), rtrim($actual));
    }
}
