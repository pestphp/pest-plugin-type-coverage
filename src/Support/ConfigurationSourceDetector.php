<?php

declare(strict_types=1);

namespace Pest\TypeCoverage\Support;

use PHPUnit\Event\Facade;
use PHPUnit\TextUI\CliArguments\Builder;
use PHPUnit\TextUI\CliArguments\XmlConfigurationFileFinder;
use PHPUnit\TextUI\Configuration\SourceMapper;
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
        $cliConfiguration = new Builder(Facade::emitter())->fromParameters($arguments);
        $configurationFile = (new XmlConfigurationFileFinder)->find($cliConfiguration);
        $xmlConfiguration = DefaultConfiguration::create();

        if (is_string($configurationFile)) {
            $xmlConfiguration = new Loader(Facade::emitter())->load($configurationFile);
        }

        $files = array_keys((new SourceMapper)->map($xmlConfiguration->source()));

        return array_values(array_filter(
            $files,
            static fn (string $file): bool => ! str_ends_with($file, '.blade.php'),
        ));
    }
}
