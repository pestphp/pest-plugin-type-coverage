<?php

declare(strict_types=1);

namespace Pest\TypeCoverage\Support;

use PHPUnit\Event\Facade;
use PHPUnit\TextUI\CliArguments\Builder;
use PHPUnit\TextUI\CliArguments\XmlConfigurationFileFinder;
use PHPUnit\TextUI\Configuration\SourceMapper;
use PHPUnit\TextUI\XmlConfiguration\Configuration;
use PHPUnit\TextUI\XmlConfiguration\DefaultConfiguration;
use PHPUnit\TextUI\XmlConfiguration\Loader;

/**
 * @internal
 */
final class ConfigurationSourceDetector
{
    /**
     * Detects the files of the configuration's "source", as PHPUnit maps them, except Blade templates.
     *
     * @param  array<int, string>  $arguments
     * @return array<int, string>
     */
    public static function detect(array $arguments = []): array
    {
        $files = array_keys((new SourceMapper)->map(self::configuration($arguments)->source()));

        return array_values(array_filter(
            $files,
            static fn (string $file): bool => ! str_ends_with($file, '.blade.php'),
        ));
    }

    /**
     * Gets the configuration's "cacheDirectory", if it has one.
     *
     * @param  array<int, string>  $arguments
     */
    public static function cacheDirectory(array $arguments = []): ?string
    {
        $phpunit = self::configuration($arguments)->phpunit();

        return $phpunit->hasCacheDirectory() ? $phpunit->cacheDirectory() : null;
    }

    /**
     * Loads the configuration PHPUnit would use for the given arguments.
     *
     * @param  array<int, string>  $arguments
     */
    private static function configuration(array $arguments): Configuration
    {
        $cliConfiguration = new Builder(Facade::emitter())->fromParameters($arguments);
        $configurationFile = (new XmlConfigurationFileFinder)->find($cliConfiguration);

        if (! is_string($configurationFile)) {
            return DefaultConfiguration::create();
        }

        return new Loader(Facade::emitter())->load($configurationFile);
    }
}
