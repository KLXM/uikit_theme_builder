<?php

namespace UikitThemeBuilder\Command;

use rex_console_command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use UikitThemeBuilder\ThemeImporter;
use UikitThemeBuilder\UikitThemeBuilderManager;

/**
 * Theme aus einer Datei importieren: JSON-Export des Theme Builders oder bestehendes UIkit-LESS-Theme.
 *
 *   php redaxo/bin/console uikit_theme_builder:import custom/mytheme.less --name=mytheme --activate
 */
final class ImportCommand extends rex_console_command
{
    protected function configure(): void
    {
        $this
            ->setDescription('Importiert ein Theme (JSON-Export oder UIkit-LESS-Theme) und kompiliert es')
            ->addArgument('file', InputArgument::REQUIRED, 'Pfad zur .json- oder .less-Datei')
            ->addOption('name', null, InputOption::VALUE_REQUIRED, 'Theme-Name (Standard: Dateiname bzw. Name im Export)')
            ->addOption('replace', null, InputOption::VALUE_NONE, 'Gleichnamiges Theme ersetzen statt umzubenennen')
            ->addOption('activate', null, InputOption::VALUE_NONE, 'Theme danach als aktives Theme setzen');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = $this->getStyle($input, $output);
        $file = (string) $input->getArgument('file');
        if (!is_file($file) || !is_readable($file)) {
            $io->error('Datei nicht gefunden: ' . $file);

            return 1;
        }
        $content = (string) file_get_contents($file);
        $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        $importer = new ThemeImporter();
        $options = ['auto_rename' => !$input->getOption('replace')];

        $result = match ($extension) {
            'less' => $importer->importLessTheme($content, (string) ($input->getOption('name') ?: pathinfo($file, PATHINFO_FILENAME)), $options),
            'json' => $importer->importTheme($content, $options),
            default => null,
        };
        if (null === $result) {
            $io->error('Nur .json- oder .less-Dateien');

            return 1;
        }

        foreach ($result['log'] as $line) {
            $io->writeln('  ' . (is_array($line) ? ($line['message'] ?? json_encode($line)) : $line));
        }
        foreach ($result['warnings'] as $warning) {
            $io->warning(is_array($warning) ? ($warning['message'] ?? json_encode($warning)) : $warning);
        }
        if (!$result['success']) {
            foreach ($result['errors'] as $error) {
                $io->error(is_array($error) ? ($error['message'] ?? json_encode($error)) : $error);
            }

            return 1;
        }

        if ($input->getOption('activate')) {
            UikitThemeBuilderManager::setActiveTheme((string) $result['theme_name']);
            $io->writeln('  Aktives Theme: ' . $result['theme_name']);
        }
        $io->success('Theme "' . $result['theme_name'] . '" importiert');

        return 0;
    }
}
