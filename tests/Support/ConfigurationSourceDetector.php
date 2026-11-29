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
