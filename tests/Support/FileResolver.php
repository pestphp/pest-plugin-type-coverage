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

test('it skips empty paths instead of resolving the working directory', function () {
    expect(FileResolver::resolve(['', '  ']))->toBe([])
        ->and(FileResolver::resolve(['', $this->fixtures.'/SimpleClass.php']))->toBe([$this->fixtures.'/SimpleClass.php']);
});

test('it filters a symbolic link by its own name, like the directory scan', function () {
    $directory = sys_get_temp_dir().'/type-coverage-'.uniqid();
    mkdir($directory);
    symlink($this->fixtures.'/view.blade.php', $directory.'/View.php');
    symlink($this->fixtures.'/SimpleClass.php', $directory.'/simple.blade.php');

    try {
        expect(FileResolver::resolve([$directory.'/View.php']))->toBe([$this->fixtures.'/view.blade.php'])
            ->and(FileResolver::resolve([$directory.'/simple.blade.php']))->toBe([])
            ->and(FileResolver::resolve([$directory]))->toBe([$this->fixtures.'/view.blade.php']);
    } finally {
        unlink($directory.'/View.php');
        unlink($directory.'/simple.blade.php');
        rmdir($directory);
    }
});

test('it resolves an existing directory whose name is only spaces', function () {
    $workingDirectory = (string) getcwd();
    $directory = sys_get_temp_dir().'/type-coverage-'.uniqid();
    mkdir($directory.'/ ', 0777, true);
    file_put_contents($directory.'/ /Spaced.php', "<?php\n");
    $expected = (string) realpath($directory.'/ /Spaced.php');

    chdir($directory);

    try {
        expect(FileResolver::resolve([' ']))->toBe([$expected]);
    } finally {
        chdir($workingDirectory);
        unlink($directory.'/ /Spaced.php');
        rmdir($directory.'/ ');
        rmdir($directory);
    }
});
