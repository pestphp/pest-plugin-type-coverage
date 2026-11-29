<?php

use Pest\Support\Container;
use Pest\Support\View;
use Pest\TypeCoverage\Plugin;
use Pest\TypeCoverage\Support\FileCache;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Output\OutputInterface;

beforeEach(fn () => pokio()->useSync());

test('output with `--no-cache`', function () {
    $output = new BufferedOutput;
    $plugin = new class($output, new FileCache) extends Plugin
    {
        public function exit(int $code): never
        {
            throw new Exception($code);
        }
    };

    expect(fn () => $plugin->handleOriginalArguments(['--type-coverage', '--no-cache']))->toThrow(Exception::class, 0)
        ->and($output->fetch())->toContain(
            '.. 100%',
            '.. pr12 75',
            '.. co16, pr18, pa20, pa20, rt20 0',
            '.. co14 75',
            '.. rt12 75',
            '.. pa12 75',
        );
});

test('output', function () {
    $output = new BufferedOutput;
    $plugin = new class($output, new FileCache) extends Plugin
    {
        public function exit(int $code): never
        {
            throw new Exception($code);
        }
    };

    expect(fn () => $plugin->handleOriginalArguments(['--type-coverage']))->toThrow(Exception::class, 0)
        ->and($output->fetch())->toContain(
            '.. 100%',
            '.. pr12 75',
            '.. co16, pr18, pa20, pa20, rt20 0',
            '.. co14 75',
            '.. rt12 75',
            '.. pa12 75',
        );
});

test('output with --compact', function () {
    $output = new BufferedOutput;
    $plugin = new class($output, new FileCache) extends Plugin
    {
        public function exit(int $code): never
        {
            throw new Exception($code);
        }
    };

    expect(fn () => $plugin->handleOriginalArguments(['--type-coverage', '--compact']))->toThrow(Exception::class, 0)
        ->and($output->fetch())->toContain(
            '.. pr12 75',
            '.. co16, pr18, pa20, pa20, rt20',
            '.. co14 75',
            '.. rt12 75',
            '.. pa12 75',
        )->not->toContain('.. 100%');
});

test('it can output to json', function () {
    $output = new BufferedOutput;
    $plugin = new class($output) extends Plugin
    {
        public function exit(int $code): never
        {
            throw new Exception($code);
        }
    };

    expect(fn () => $plugin->handleOriginalArguments(['--type-coverage', '--type-coverage-json=test.json']))->toThrow(Exception::class, 0);

    expect(__DIR__.'/../test.json')->toBeReadableFile();

    expect(file_get_contents(__DIR__.'/../test.json'))->json()->toMatchArray([
        'format' => 'pest',
        'coverage-min' => 0,
        'result' => [
            [
                'file' => 'src/PHPStanAnalyser.php',
                'uncoveredLines' => [],
                'uncoveredLinesIgnored' => [],
                'percentage' => 100,
            ],
            [
                'file' => 'src/TestCaseForTypeCoverage.php',
                'uncoveredLines' => [],
                'uncoveredLinesIgnored' => [],
                'percentage' => 100,
            ],
            [
                'file' => 'src/Contracts/Logger.php',
                'uncoveredLines' => [],
                'uncoveredLinesIgnored' => [],
                'percentage' => 100,
            ],
            [
                'file' => 'src/Plugin.php',
                'uncoveredLines' => [],
                'uncoveredLinesIgnored' => [],
                'percentage' => 100,
            ],
            [
                'file' => 'src/Result.php',
                'uncoveredLines' => [],
                'uncoveredLinesIgnored' => [],
                'percentage' => 100,
            ],
            [
                'file' => 'src/Error.php',
                'uncoveredLines' => [
                    'co15',
                    'co17',
                    'co19',
                    'co21',
                ],
                'uncoveredLinesIgnored' => [],
                'percentage' => 75,
            ],
            [
                'file' => 'src/Support/ConfigurationSourceDetector.php',
                'uncoveredLines' => [],
                'uncoveredLinesIgnored' => [],
                'percentage' => 100,
            ],
            [
                'file' => 'src/Analyser.php',
                'uncoveredLines' => [],
                'uncoveredLinesIgnored' => [],
                'percentage' => 100,
            ],
            [
                'file' => 'src/Logging/NullLogger.php',
                'uncoveredLines' => [],
                'uncoveredLinesIgnored' => [],
                'percentage' => 100,
            ],
            [
                'file' => 'src/Logging/JsonLogger.php',
                'uncoveredLines' => [],
                'uncoveredLinesIgnored' => [],
                'percentage' => 100,
            ],
            [
                'file' => 'tests/Fixtures/Properties.php',
                'uncoveredLines' => ['pr12'],
                'uncoveredLinesIgnored' => [],
                'percentage' => 87,
            ],
            [
                'file' => 'tests/Fixtures/All.php',
                'uncoveredLines' => [
                    'co14',
                    'pr16',
                    'pa18',
                    'pa18',
                    'rt18',
                ],
                'uncoveredLinesIgnored' => [],
                'percentage' => 12,
            ],
            [
                'file' => 'tests/Fixtures/Constants.php',
                'uncoveredLines' => ['co14'],
                'uncoveredLinesIgnored' => [],
                'percentage' => 87,
            ],
            [
                'file' => 'tests/Fixtures/ReturnType.php',
                'uncoveredLines' => ['rt12'],
                'uncoveredLinesIgnored' => [],
                'percentage' => 75,
            ],
            [
                'file' => 'tests/Fixtures/Parameters.php',
                'uncoveredLines' => ['pa12'],
                'uncoveredLinesIgnored' => [],
                'percentage' => 87,
            ],
        ],
        'total' => 88.2,
    ]);

    unlink(__DIR__.'/../test.json');
})->todo();

test('files that only mention or use `trait` as an identifier are analysed', function () {
    $output = new BufferedOutput;
    $plugin = new class($output, new FileCache) extends Plugin
    {
        public function exit(int $code): never
        {
            throw new Exception($code);
        }
    };

    expect(fn () => $plugin->handleOriginalArguments(['--type-coverage', '--no-cache']))->toThrow(Exception::class, 0)
        ->and($output->fetch())
        ->toMatch('/tests\/Fixtures\/MentionsTrait\.php \.+ pa14 75%/')
        ->toMatch('/tests\/Fixtures\/MentionsTraitInString\.php \.+ pa12 75%/')
        ->toMatch('/tests\/Fixtures\/TraitIdentifiers\.php \.+ pa14 75%/')
        ->not->toContain('tests/Fixtures/Concern.php');
});

test('it detects trait declarations', function (string $code, bool $declaresTrait) {
    $plugin = new Plugin(new BufferedOutput, new FileCache);

    $detect = fn (string $code): bool => $this->declaresTrait($code);

    expect($detect->call($plugin, "<?php\n\n{$code}"))->toBe($declaresTrait);
})->with([
    'declaration' => ['trait Foo {}', true],
    'uppercase keyword' => ['TRAIT Foo {}', true],
    'newline and tab separator' => ["trait\n\tFoo {}", true],
    'comment between keyword and name' => ['trait /* comment */ Foo {}', true],
    'declaration after a class' => ['class Bar {} trait Foo {}', true],
    'comment' => ['// uses the trait Foo', false],
    'doc comment' => ['/** uses the trait Foo */ class Bar {}', false],
    'string' => ['echo \'trait Foo {}\';', false],
    'heredoc' => ["echo <<<TXT\ntrait Foo {}\nTXT;", false],
    'trait use' => ['class Bar { use Foo; }', false],
    '__TRAIT__' => ['echo __TRAIT__;', false],
    'method name' => ['class Bar { public function trait($value) {} }', false],
    'static call' => ['Bar::trait();', false],
    'instance call' => ['$bar->trait();', false],
    'constant' => ['class Bar { public const TRAIT = 1; }', false],
    'enum case' => ['enum Bar { case trait; }', false],
    'named argument' => ['bar(trait: 1);', false],
]);

function typeCoveragePlugin(BufferedOutput $output): Plugin
{
    return new class($output, new FileCache) extends Plugin
    {
        public function exit(int $code): never
        {
            throw new Exception((string) $code);
        }
    };
}

test('it extracts the paths given after the `--` separator', function (array $arguments, array $paths) {
    expect(typeCoveragePlugin(new BufferedOutput)->extractFileArguments($arguments))->toBe($paths);
})->with([
    'paths' => [['vendor/bin/pest', '--type-coverage', '--', 'file1.php', 'dir1/', 'file2.php'], ['file1.php', 'dir1/', 'file2.php']],
    'no separator' => [['vendor/bin/pest', '--type-coverage', '--min=80'], []],
    'options after the separator' => [['vendor/bin/pest', '--type-coverage', '--', 'file1.php', '--some-option'], ['file1.php']],
    'paths before the separator' => [['vendor/bin/pest', 'tests/Unit', '--type-coverage'], []],
]);

test('it analyses only the given file', function () {
    $output = new BufferedOutput;

    expect(fn () => typeCoveragePlugin($output)->handleOriginalArguments([
        '--type-coverage', '--', __DIR__.'/PathFixtures/SimpleClass.php',
    ]))->toThrow(Exception::class, '0');

    expect($output->fetch())
        ->toMatch('/tests\/PathFixtures\/SimpleClass\.php \.+ 100%/')
        ->not->toContain('src/', 'tests/Fixtures/', 'MissingTypes.php');
});

test('it analyses the given directories recursively', function () {
    $output = new BufferedOutput;

    expect(fn () => typeCoveragePlugin($output)->handleOriginalArguments([
        '--type-coverage', '--', __DIR__.'/PathFixtures',
    ]))->toThrow(Exception::class, '0');

    expect($output->fetch())
        ->toContain('tests/PathFixtures/SimpleClass.php', 'tests/PathFixtures/MissingTypes.php', 'tests/PathFixtures/SubDir/NestedClass.php')
        ->not->toContain('readme.txt', 'view.blade.php', 'src/', 'tests/Fixtures/');
});

test('it analyses a mix of files and directories', function () {
    $output = new BufferedOutput;

    expect(fn () => typeCoveragePlugin($output)->handleOriginalArguments([
        '--type-coverage', '--', __DIR__.'/PathFixtures/SimpleClass.php', __DIR__.'/PathFixtures/SubDir',
    ]))->toThrow(Exception::class, '0');

    expect($output->fetch())
        ->toContain('tests/PathFixtures/SimpleClass.php', 'tests/PathFixtures/SubDir/NestedClass.php')
        ->not->toContain('MissingTypes.php');
});

test('it skips missing paths', function () {
    $output = new BufferedOutput;

    expect(fn () => typeCoveragePlugin($output)->handleOriginalArguments([
        '--type-coverage', '--', __DIR__.'/PathFixtures/SimpleClass.php', __DIR__.'/PathFixtures/NonExistent.php',
    ]))->toThrow(Exception::class, '0');

    expect($output->fetch())
        ->toContain('tests/PathFixtures/SimpleClass.php', 'Total: 100.0 %')
        ->not->toContain('NonExistent.php');
});

test('it fails when the given paths contain no PHP files', function () {
    $output = new BufferedOutput;

    View::renderUsing($output);

    $level = ob_get_level();

    try {
        expect(fn () => typeCoveragePlugin($output)->handleOriginalArguments([
            '--type-coverage', '--', __DIR__.'/PathFixtures/EmptyDir', __DIR__.'/PathFixtures/NonExistent.php',
        ]))->toThrow(Exception::class, '1');
    } finally {
        View::renderUsing(Container::getInstance()->get(OutputInterface::class));

        while (ob_get_level() > $level) {
            ob_end_clean();
        }
    }

    expect($output->fetch())->toContain('No PHP files found in the specified paths.');
});

test('it passes when the given paths only declare traits', function () {
    $output = new BufferedOutput;

    expect(fn () => typeCoveragePlugin($output)->handleOriginalArguments([
        '--type-coverage', '--', __DIR__.'/Fixtures/Concern.php',
    ]))->toThrow(Exception::class, '0');

    expect($output->fetch())
        ->toContain('Total: 100.0 %')
        ->not->toContain('Concern.php');
});

test('it passes when the shard gets none of the given paths', function () {
    $file = (string) realpath(__DIR__.'/PathFixtures/SimpleClass.php');
    $otherShard = 2 - (crc32($file) % 2);

    $output = new BufferedOutput;

    expect(fn () => typeCoveragePlugin($output)->handleOriginalArguments([
        '--type-coverage', '--shard='.$otherShard.'/2', '--', $file,
    ]))->toThrow(Exception::class, '0');

    expect($output->fetch())
        ->toContain('Total: 100.0 %')
        ->not->toContain('SimpleClass.php');
});

test('it combines the given paths with other options', function () {
    $output = new BufferedOutput;

    $level = ob_get_level();

    try {
        expect(fn () => typeCoveragePlugin($output)->handleOriginalArguments([
            '--type-coverage', '--compact', '--min=90', '--', __DIR__.'/PathFixtures/MissingTypes.php',
        ]))->toThrow(Exception::class, '1');
    } finally {
        while (ob_get_level() > $level) {
            ob_end_clean();
        }
    }

    expect($output->fetch())->toMatch('/tests\/PathFixtures\/MissingTypes\.php \.+ pa7, rt7, pa12, pa12, rt12 50%/');
});

test('it shards the given paths', function () {
    $analysed = [];

    foreach (['1/2', '2/2'] as $shard) {
        $output = new BufferedOutput;

        expect(fn () => typeCoveragePlugin($output)->handleOriginalArguments([
            '--type-coverage', '--shard='.$shard, '--', __DIR__.'/PathFixtures',
        ]))->toThrow(Exception::class, '0');

        preg_match_all('/tests\/PathFixtures\/\S+\.php/', $output->fetch(), $matches);

        $analysed[$shard] = $matches[0];
    }

    expect(array_intersect($analysed['1/2'], $analysed['2/2']))->toBe([])
        ->and([...$analysed['1/2'], ...$analysed['2/2']])->toEqualCanonicalizing([
            'tests/PathFixtures/MissingTypes.php',
            'tests/PathFixtures/SimpleClass.php',
            'tests/PathFixtures/SubDir/NestedClass.php',
        ]);
});
