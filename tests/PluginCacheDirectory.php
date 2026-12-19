<?php

use Pest\TypeCoverage\Plugin;
use Pest\TypeCoverage\Support\FileCache;
use Symfony\Component\Console\Output\BufferedOutput;

beforeEach(function () {
    pokio()->useSync();

    $this->directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.uniqid('type-coverage', true);
    mkdir($this->directory);

    $this->run = function (array $arguments): void {
        $plugin = new class(new BufferedOutput, new FileCache) extends Plugin
        {
            public function exit(int $code): never
            {
                throw new Exception($code);
            }
        };

        try {
            $plugin->handleOriginalArguments(['--type-coverage', ...$arguments]);
        } catch (Exception $exception) {
            expect($exception->getMessage())->toBe('0');
        }
    };
});

afterEach(function () {
    $files = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($this->directory, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST,
    );

    foreach ($files as $file) {
        $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
    }

    rmdir($this->directory);
});

test('it keeps the cache in the given `--cache-directory`', function (Closure $arguments) {
    ($this->run)(['-c', 'tests/Fixtures/phpunit.include.file.xml', ...$arguments($this->directory)]);

    expect($this->directory.'/type-coverage/v3.php')->toBeFile();
})->with([
    '--cache-directory=<dir>' => [fn (string $directory): array => ['--cache-directory='.$directory]],
    '--cache-directory <dir>' => [fn (string $directory): array => ['--cache-directory', $directory]],
]);

test('it keeps the cache in the `cacheDirectory` of the configuration', function () {
    $config = $this->directory.DIRECTORY_SEPARATOR.'phpunit.xml';
    $file = htmlspecialchars((string) realpath(__DIR__.'/Fixtures/All.php'), ENT_XML1);

    file_put_contents($config, <<<XML
        <?xml version="1.0" encoding="UTF-8"?>
        <phpunit cacheDirectory="cache">
            <source>
                <include>
                    <file>{$file}</file>
                </include>
            </source>
        </phpunit>
        XML);

    ($this->run)(['-c', $config]);

    expect($this->directory.'/cache/type-coverage/v3.php')->toBeFile();
});

test('`--no-cache` flushes the cache in the given `--cache-directory`', function () {
    $arguments = ['-c', 'tests/Fixtures/phpunit.include.file.xml', '--cache-directory', $this->directory];

    ($this->run)($arguments);
    ($this->run)([...$arguments, '--no-cache']);

    expect($this->directory.'/type-coverage/v3.php')->not->toBeFile();
});
