<?php

namespace UikitThemeBuilder\Command;

use rex_console_command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use UikitThemeBuilder\GoogleFontsManager;

/**
 * Schrift einmalig herunterladen (Fontsource, Rückfall Google Fonts) und lokal ausliefern (assets/addons/uikit_theme_builder/fonts/),
 * wie die Seite „Google Fonts“, aber wiederholbar (z. B. beim Livegang).
 *
 *   php redaxo/bin/console uikit_theme_builder:font-download "Lora" --variants=400,400italic,700,700italic
 *   php redaxo/bin/console uikit_theme_builder:font-download "Lora" --list
 */
final class FontDownloadCommand extends rex_console_command
{
    protected function configure(): void
    {
        $this
            ->setDescription('Downloads a Google Font once and serves it locally (no requests to Google from the website)')
            ->addArgument('family', InputArgument::OPTIONAL, 'Font family as named on Google Fonts, e.g. "Merriweather Sans"')
            ->addOption('variants', null, InputOption::VALUE_REQUIRED, 'Comma separated weights, "italic" suffix for italics, e.g. 300,400,400italic,700', '400')
            ->addOption('subsets', null, InputOption::VALUE_REQUIRED, 'Comma separated subsets (Fontsource only)', implode(',', GoogleFontsManager::DEFAULT_SUBSETS))
            ->addOption('list', null, InputOption::VALUE_NONE, 'List downloaded fonts');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = $this->getStyle($input, $output);
        $manager = new GoogleFontsManager();

        if ($input->getOption('list')) {
            foreach ($manager->getDownloadedFonts() as $family => $info) {
                $io->writeln(sprintf('  %s: %s [%s] %s, %s', $family, implode(', ', (array) ($info['variants'] ?? [])), implode(', ', (array) ($info['subsets'] ?? [])), $info['source'] ?? 'google', $info['downloaded'] ?? '?'));
            }

            return 0;
        }

        $family = trim((string) $input->getArgument('family'));
        if ('' === $family) {
            $io->error('Give a font family or --list.');

            return 1;
        }
        $variants = array_values(array_filter(array_map('trim', explode(',', (string) $input->getOption('variants'))), static fn (string $v): bool => '' !== $v));
        $subsets = array_values(array_filter(array_map('trim', explode(',', (string) $input->getOption('subsets'))), static fn (string $v): bool => '' !== $v));
        $result = $manager->downloadFont($family, $variants, $subsets);
        if (empty($result['success'])) {
            $io->error($family . ': ' . ($result['message'] ?? 'download failed'));

            return 1;
        }
        $io->success((string) ($result['message'] ?? $family));

        return 0;
    }
}
