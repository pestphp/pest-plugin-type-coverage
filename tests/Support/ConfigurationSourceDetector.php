<?php

use Pest\TypeCoverage\Support\ConfigurationSourceDetector;

it('detects the source files of the application', function () {
    $sources = ConfigurationSourceDetector::detect();

    expect($sources)->toContain(
        realpath(__DIR__.'/../../src/Plugin.php'),
        realpath(__DIR__.'/../../src/Support/ConfigurationSourceDetector.php'),
        realpath(__DIR__.'/../../tests/Fixtures/All.php'),
    )->each->toBeFile();
});

it('supports --configuration=<file> and includes single files', function () {
    $config = realpath(__DIR__.'/../Fixtures/phpunit.include.file.xml');

    expect(ConfigurationSourceDetector::detect(['--configuration='.$config]))
        ->toBe([realpath(__DIR__.'/../Fixtures/All.php')]);
});

it('supports --configuration <file> and excludes files', function () {
    $config = realpath(__DIR__.'/../Fixtures/phpunit.exclude.file.xml');
    $sources = ConfigurationSourceDetector::detect(['--configuration', $config]);

    expect($sources)
        ->toContain(realpath(__DIR__.'/../Fixtures/All.php'))
        ->not->toContain(realpath(__DIR__.'/../Fixtures/Parameters.php'));
});

it('supports -c <file>', function () {
    $config = realpath(__DIR__.'/../Fixtures/phpunit.include.file.xml');

    expect(ConfigurationSourceDetector::detect(['-c', $config]))
        ->toBe([realpath(__DIR__.'/../Fixtures/All.php')]);
});

it('excludes directories, even over included files', function () {
    $config = realpath(__DIR__.'/../Fixtures/phpunit.exclude.directory.xml');
    $sources = ConfigurationSourceDetector::detect(['--configuration='.$config]);

    expect($sources)
        ->toContain(realpath(__DIR__.'/../../src/Plugin.php'))
        ->not->toContain(
            realpath(__DIR__.'/../../src/Support/ConfigurationSourceDetector.php'),
            realpath(__DIR__.'/../../src/Support/FileCache.php'),
        );
});

it('applies the prefix and suffix of included directories', function () {
    $config = realpath(__DIR__.'/../Fixtures/phpunit.include.prefix.xml');

    expect(ConfigurationSourceDetector::detect(['--configuration='.$config]))
        ->toBe([realpath(__DIR__.'/../Fixtures/Parameters.php')]);
});

it('skips blade templates', function () {
    $directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.uniqid('type-coverage', true);
    mkdir($directory);
    $directory = realpath($directory);
    $view = $directory.DIRECTORY_SEPARATOR.'view.blade.php';
    $service = $directory.DIRECTORY_SEPARATOR.'Service.php';
    $config = $directory.DIRECTORY_SEPARATOR.'phpunit.xml';
    $directoryXml = htmlspecialchars($directory, ENT_XML1);

    file_put_contents($view, '<div>{{ $name }}</div>');
    file_put_contents($service, '<?php');
    file_put_contents($config, <<<XML
        <?xml version="1.0" encoding="UTF-8"?>
        <phpunit>
            <source>
                <include>
                    <directory suffix=".php">{$directoryXml}</directory>
                </include>
            </source>
        </phpunit>
        XML);

    try {
        expect(ConfigurationSourceDetector::detect(['--configuration', $config]))->toBe([$service]);
    } finally {
        unlink($view);
        unlink($service);
        unlink($config);
        rmdir($directory);
    }
});

it('gets the cache directory of the configuration, relative to its file', function () {
    expect(ConfigurationSourceDetector::cacheDirectory())
        ->toBe(realpath(__DIR__.'/../..').DIRECTORY_SEPARATOR.'.phpunit.cache');
});

it('gets no cache directory when the configuration has none', function () {
    $config = realpath(__DIR__.'/../Fixtures/phpunit.include.file.xml');

    expect(ConfigurationSourceDetector::cacheDirectory(['--configuration', $config]))->toBeNull();
});
