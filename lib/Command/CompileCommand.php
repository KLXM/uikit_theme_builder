<?php

namespace UikitThemeBuilder\Command;

use rex_console_command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use UikitThemeBuilder\UikitThemeBuilderManager;

/**
 * Gespeicherte Themes neu kompilieren, z. B. nach einem Update des AddOns oder von UIkit oder nach einem Deploy
 * der Theme-Datei (data/addons/uikit_theme_builder/themes/saved/<name>.json).
 *
 *   php redaxo/bin/console uikit_theme_builder:compile redd
 *   php redaxo/bin/console uikit_theme_builder:compile --all
 */
final class CompileCommand extends rex_console_command
{
    protected function configure(): void
    {
        $this
            ->setDescription('Compiles saved themes to CSS (themes/compiled/<name>.css and .min.css)')
            ->addArgument('theme', InputArgument::IS_ARRAY | InputArgument::OPTIONAL, 'Theme name(s)')
            ->addOption('all', null, InputOption::VALUE_NONE, 'Compile all saved themes');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = $this->getStyle($input, $output);
        $manager = new UikitThemeBuilderManager();
        $names = (array) $input->getArgument('theme');
        if ($input->getOption('all')) {
            $names = array_map(static fn ($t): string => (string) (is_array($t) ? ($t['name'] ?? $t['key'] ?? '') : $t), $manager->listThemes());
            $names = array_values(array_filter($names, static fn (string $n): bool => '' !== $n));
        }
        if ([] === $names) {
            $io->error('Give a theme name or --all.');

            return 1;
        }

        $failed = 0;
        foreach ($names as $name) {
            $theme = $manager->loadTheme($name);
            if (!is_array($theme) || !isset($theme['data']) || !is_array($theme['data'])) {
                $io->error('Theme not found: ' . $name);
                ++$failed;
                continue;
            }
            $result = $manager->compileTheme($name, $theme['data']);
            if (empty($result['success'])) {
                $io->error($name . ': ' . ($result['error'] ?? $result['message'] ?? 'compilation failed'));
                ++$failed;
                continue;
            }
            $info = $result['compilation_info'] ?? [];
            $io->writeln(sprintf('  %s: %s KB in %.1f s', $name, number_format(((int) ($info['size'] ?? 0)) / 1024, 0), (float) ($info['compilation_time'] ?? 0)));
        }
        if ($failed > 0) {
            return 1;
        }
        $io->success(count($names) . ' theme(s) compiled');

        return 0;
    }
}
