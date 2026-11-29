<?php

use Pest\TypeCoverage\Support\FileResolver;

beforeEach(function () {
    $this->fixtures = (string) realpath(__DIR__.'/../PathFixtures');
});

test('it resolves nothing when no paths are given', function () {
    expect(FileResolver::resolve([]))->toBe([]);
});

test('it resolves a single PHP file', function () {
    expect(FileResolver::resolve([$this->fixtures.'/SimpleClass.php']))
        ->toBe([$this->fixtures.'/SimpleClass.php']);
});

test('it resolves relative paths', function () {
    $relative = str_replace(getcwd().DIRECTORY_SEPARATOR, '', $this->fixtures.'/SimpleClass.php');

    expect(FileResolver::resolve([$relative]))->toBe([$this->fixtures.'/SimpleClass.php']);
});

test('it ignores non-PHP files and Blade templates', function () {
    expect(FileResolver::resolve([
        $this->fixtures.'/SimpleClass.php',
        $this->fixtures.'/readme.txt',
        $this->fixtures.'/view.blade.php',
    ]))->toBe([$this->fixtures.'/SimpleClass.php']);
});

test('it resolves directories recursively', function () {
    expect(FileResolver::resolve([$this->fixtures]))->toEqualCanonicalizing([
        $this->fixtures.'/MissingTypes.php',
        $this->fixtures.'/SimpleClass.php',
        $this->fixtures.'/SubDir/NestedClass.php',
    ]);
});

test('it resolves a mix of files and directories', function () {
    expect(FileResolver::resolve([$this->fixtures.'/SimpleClass.php', $this->fixtures.'/SubDir']))->toBe([
        $this->fixtures.'/SimpleClass.php',
        $this->fixtures.'/SubDir/NestedClass.php',
    ]);
});

test('it skips missing paths', function () {
    expect(FileResolver::resolve([
        $this->fixtures.'/SimpleClass.php',
        $this->fixtures.'/NonExistent.php',
        $this->fixtures.'/NonExistentDir',
    ]))->toBe([$this->fixtures.'/SimpleClass.php']);
});

test('it removes duplicates', function () {
    expect(FileResolver::resolve([
        $this->fixtures.'/SimpleClass.php',
        $this->fixtures.'/SimpleClass.php',
        $this->fixtures,
    ]))->toHaveCount(3)->toBeList();
});

test('it resolves nothing for a directory without PHP files', function () {
    expect(FileResolver::resolve([$this->fixtures.'/EmptyDir']))->toBe([]);
});
