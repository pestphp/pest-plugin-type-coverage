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
use SebastianBergmann\FileIterator\Facade as FileIteratorFacade;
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
        $excludedFiles = self::files($source->excludeFiles()->asArray());

        foreach (self::aggregate($source->excludeDirectories()->asArray()) as $path => ['prefixes' => $prefixes, 'suffixes' => $suffixes]) {
            $excludedFiles = [
                ...$excludedFiles,
                ...(new FileIteratorFacade)->getFilesAsArray($path, $suffixes, $prefixes),
            ];
        }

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

        return array_values(array_diff($files, $excludedFiles));
    }

    /**
     * Groups the prefixes and suffixes of the given directories by path, like PHPUnit's source mapper.
     *
     * @param  array<int, FilterDirectory>  $directories
     * @return array<string, array{prefixes: list<string>, suffixes: list<string>}>
     */
    private static function aggregate(array $directories): array
    {
        $aggregated = [];

        foreach ($directories as $directory) {
            $aggregated[$directory->path()] ??= ['prefixes' => [], 'suffixes' => []];

            if ($directory->prefix() !== '') {
                $aggregated[$directory->path()]['prefixes'][] = $directory->prefix();
            }

            if ($directory->suffix() !== '') {
                $aggregated[$directory->path()]['suffixes'][] = $directory->suffix();
            }
        }

        return $aggregated;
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
