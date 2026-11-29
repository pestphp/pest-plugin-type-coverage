<?php

declare(strict_types=1);

namespace Pest\TypeCoverage\Support;

use PHPUnit\Event\Facade;
use PHPUnit\TextUI\CliArguments\Builder;
use PHPUnit\TextUI\CliArguments\XmlConfigurationFileFinder;
use PHPUnit\TextUI\Configuration\FilterDirectory;
use PHPUnit\TextUI\Configuration\FilterFile;
use PHPUnit\TextUI\XmlConfiguration\DefaultConfiguration;
use PHPUnit\TextUI\XmlConfiguration\Loader;
use Symfony\Component\Finder\Finder;

/**
 * @internal
 */
final class ConfigurationSourceDetector
{
    /**
     * Detects the files of the configuration's "source", honoring its include and exclude sections.
     *
     * @param  array<int, string>  $arguments
     * @return array<int, string>
     */
    public static function detect(array $arguments = []): array
    {
        $cliConfiguration = new Builder(Facade::emitter())->fromParameters($arguments);
        $configurationFile = (new XmlConfigurationFileFinder)->find($cliConfiguration);
        $xmlConfiguration = DefaultConfiguration::create();

        if (is_string($configurationFile)) {
            $xmlConfiguration = new Loader(Facade::emitter())->load($configurationFile);
        }

        $source = $xmlConfiguration->source();

        $includeDirectories = self::directories($source->includeDirectories()->asArray());
        $includeFiles = self::files($source->includeFiles()->asArray());
        $excludeDirectories = self::directories($source->excludeDirectories()->asArray());
        $excludeFiles = self::files($source->excludeFiles()->asArray());

        $files = [];

        if ($includeDirectories !== []) {
            $finder = Finder::create()
                ->in($includeDirectories)
                ->name('*.php')
                ->notName('*.blade.php')
                ->files();

            foreach ($finder as $file) {
                $files[] = (string) $file->getRealPath();
            }
        }

        $files = array_values(array_unique([...$files, ...$includeFiles]));

        return array_values(array_filter($files, static function (string $file) use ($excludeDirectories, $excludeFiles): bool {
            if (in_array($file, $excludeFiles, true)) {
                return false;
            }

            foreach ($excludeDirectories as $directory) {
                if (str_starts_with($file, rtrim($directory, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR)) {
                    return false;
                }
            }

            return true;
        }));
    }

    /**
     * Resolves the real paths of the given directories, skipping the ones that do not exist.
     *
     * @param  array<int, FilterDirectory>  $directories
     * @return array<int, string>
     */
    private static function directories(array $directories): array
    {
        return array_values(array_filter(array_map(
            static fn (FilterDirectory $directory): string|false => realpath($directory->path()),
            $directories,
        )));
    }

    /**
     * Resolves the real paths of the given files, skipping the ones that do not exist.
     *
     * @param  array<int, FilterFile>  $files
     * @return array<int, string>
     */
    private static function files(array $files): array
    {
        return array_values(array_filter(array_map(
            static fn (FilterFile $file): string|false => realpath($file->path()),
            $files,
        )));
    }
}
