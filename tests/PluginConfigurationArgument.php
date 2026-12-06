<?php

use Pest\TypeCoverage\Plugin;
use Pest\TypeCoverage\Support\FileCache;
use Symfony\Component\Console\Output\BufferedOutput;

beforeEach(fn () => pokio()->useSync());

test('-c <file> supports configuration files with `=` in their name', function () {
    $directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.uniqid('type-coverage', true);
    mkdir($directory);
    $config = $directory.DIRECTORY_SEPARATOR.'ci=strict.xml';
    $file = realpath(__DIR__.'/Fixtures/All.php');

    $fileXml = htmlspecialchars($file, ENT_XML1);

    file_put_contents($config, <<<XML
        <?xml version="1.0" encoding="UTF-8"?>
        <phpunit>
            <source>
                <include>
                    <file>{$fileXml}</file>
                </include>
            </source>
        </phpunit>
        XML);

    $output = new BufferedOutput;
    $plugin = new class($output, new FileCache) extends Plugin
    {
        public function exit(int $code): never
        {
            throw new Exception($code);
        }
    };

    try {
        $exception = null;

        try {
            $plugin->handleOriginalArguments(['--type-coverage', '--no-cache', '-c', $config]);
        } catch (Throwable $exception) {
        }

        expect($exception)->toBeInstanceOf(Exception::class)
            ->and($exception->getMessage())->toBe('0')
            ->and($output->fetch())->toContain('All.php');
    } finally {
        unlink($config);
        rmdir($directory);
    }
});
