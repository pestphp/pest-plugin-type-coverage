<?php

use Pest\TypeCoverage\Support\FileCache;

beforeEach(fn () => (new FileCache)->flush());

afterEach(fn () => (new FileCache)->flush());

it('keeps the cache contents in memory after the first read', function () {
    $file = realpath(__DIR__.'/../Fixtures/All.php');

    (new FileCache)->persist($file, [$file, [], []]);

    $cache = new FileCache;
    $cache->has($file);

    unlink(__DIR__.'/../../.temp/v3.php');

    expect($cache->has($file))->toBeTrue()
        ->and($cache->get($file))->toBe([$file, [], []]);
});

it('forgets entries after a flush', function () {
    $file = realpath(__DIR__.'/../Fixtures/All.php');

    (new FileCache)->persist($file, [$file, [], []]);

    $cache = new FileCache;
    $cache->has($file);

    $cache->flush();

    expect($cache->has($file))->toBeFalse();
});

it('reads entries persisted after the first read', function () {
    $file = realpath(__DIR__.'/../Fixtures/All.php');

    $cache = new FileCache;
    $cache->has($file);

    $cache->persist($file, [$file, [], []]);

    expect($cache->has($file))->toBeTrue()
        ->and($cache->get($file))->toBe([$file, [], []]);
});

it('persists several files with a single write', function () {
    $first = realpath(__DIR__.'/../Fixtures/All.php');
    $second = realpath(__DIR__.'/../Fixtures/ReturnType.php');

    (new FileCache)->persistMany([
        $first => [$first, [], []],
        $second => [$second, [], []],
    ]);

    $cache = new FileCache;

    expect($cache->has($first))->toBeTrue()
        ->and($cache->get($first))->toBe([$first, [], []])
        ->and($cache->has($second))->toBeTrue()
        ->and($cache->get($second))->toBe([$second, [], []]);
});

it('keeps its file in the given directory', function () {
    $directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.uniqid('type-coverage', true);
    $file = realpath(__DIR__.'/../Fixtures/All.php');

    try {
        (new FileCache)->in($directory)->persist($file, [$file, [], []]);

        expect($directory.'/type-coverage/v3.php')->toBeFile()
            ->and((new FileCache)->in($directory)->has($file))->toBeTrue()
            ->and((new FileCache)->has($file))->toBeFalse();
    } finally {
        (new FileCache)->in($directory)->flush();
        unlink($directory.'/type-coverage/v3.php.lock');
        rmdir($directory.'/type-coverage');
        rmdir($directory);
    }
});

it('keeps the entries already in the cache file when persisting several files', function () {
    $first = realpath(__DIR__.'/../Fixtures/All.php');
    $second = realpath(__DIR__.'/../Fixtures/ReturnType.php');

    (new FileCache)->persist($first, [$first, [], []]);

    (new FileCache)->persistMany([$second => [$second, [], []]]);

    $cache = new FileCache;

    expect($cache->has($first))->toBeTrue()
        ->and($cache->has($second))->toBeTrue();
});

it('keeps files with the same contents apart', function () {
    $directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.uniqid('type-coverage', true);
    mkdir($directory);
    $first = $directory.DIRECTORY_SEPARATOR.'First.php';
    $second = $directory.DIRECTORY_SEPARATOR.'Second.php';
    file_put_contents($first, '<?php');
    file_put_contents($second, '<?php');

    try {
        (new FileCache)->persistMany([
            $first => [$first, [], []],
            $second => [$second, [], []],
        ]);

        expect((new FileCache)->get($first))->toBe([$first, [], []])
            ->and((new FileCache)->get($second))->toBe([$second, [], []]);
    } finally {
        unlink($first);
        unlink($second);
        rmdir($directory);
    }
});

it('forgets the entries written with other versions', function () {
    $first = realpath(__DIR__.'/../Fixtures/All.php');
    $second = realpath(__DIR__.'/../Fixtures/ReturnType.php');
    $path = __DIR__.'/../../.temp/v3.php';

    (new FileCache)->persist($first, [$first, [], []]);

    $contents = include $path;
    $contents['fingerprint'] = 'another version';
    file_put_contents($path, '<?php return '.var_export($contents, true).';');

    expect((new FileCache)->has($first))->toBeFalse();

    (new FileCache)->persist($second, [$second, [], []]);

    expect((new FileCache)->has($first))->toBeFalse()
        ->and((new FileCache)->has($second))->toBeTrue();
});

it('ignores a cache file written without versions', function () {
    $file = realpath(__DIR__.'/../Fixtures/All.php');
    $path = __DIR__.'/../../.temp/v3.php';

    (new FileCache)->persist($file, [$file, [], []]);

    file_put_contents($path, '<?php return '.var_export([md5_file($file) => [$file, [], []]], true).';');

    expect((new FileCache)->has($file))->toBeFalse();
});
