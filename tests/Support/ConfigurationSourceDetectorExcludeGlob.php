<?php

use Pest\TypeCoverage\Support\ConfigurationSourceDetector;

it('excludes the directories matching a glob pattern', function () {
    $src = realpath(__DIR__.'/../../src');
    $config = sys_get_temp_dir().DIRECTORY_SEPARATOR.uniqid('phpunit', true).'.xml';

    $srcXml = htmlspecialchars($src, ENT_XML1);

    file_put_contents($config, <<<XML
        <?xml version="1.0" encoding="UTF-8"?>
        <phpunit>
            <source>
                <include>
                    <directory suffix=".php">{$srcXml}</directory>
                </include>
                <exclude>
                    <directory>{$srcXml}/Sup*</directory>
                </exclude>
            </source>
        </phpunit>
        XML);

    try {
        expect(ConfigurationSourceDetector::detect(['--configuration='.$config]))
            ->not->toContain(realpath(__DIR__.'/../../src/Support/FileCache.php'));
    } finally {
        unlink($config);
    }
});
