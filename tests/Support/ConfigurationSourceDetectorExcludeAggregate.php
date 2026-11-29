<?php

use Pest\TypeCoverage\Support\ConfigurationSourceDetector;
use PHPUnit\Event\Facade;
use PHPUnit\TextUI\Configuration\SourceMapper;
use PHPUnit\TextUI\XmlConfiguration\Loader;

it('aggregates the excluded entries of the same directory like PHPUnit', function () {
    $src = realpath(__DIR__.'/../../src');
    $support = $src.DIRECTORY_SEPARATOR.'Support';
    $config = sys_get_temp_dir().DIRECTORY_SEPARATOR.uniqid('phpunit', true).'.xml';

    $srcXml = htmlspecialchars($src, ENT_XML1);
    $supportXml = htmlspecialchars($support, ENT_XML1);

    file_put_contents($config, <<<XML
        <?xml version="1.0" encoding="UTF-8"?>
        <phpunit>
            <source>
                <include>
                    <directory suffix=".php">{$srcXml}</directory>
                </include>
                <exclude>
                    <directory prefix="File" suffix="Detector.php">{$supportXml}</directory>
                    <directory prefix="Configuration" suffix=".php">{$supportXml}</directory>
                </exclude>
            </source>
        </phpunit>
        XML);

    try {
        $expected = array_keys((new SourceMapper)->map((new Loader(Facade::emitter()))->load($config)->source()));
        $files = ConfigurationSourceDetector::detect(['--configuration', $config]);

        sort($expected);
        sort($files);

        expect($files)
            ->not->toContain(realpath($support.'/FileCache.php'))
            ->toBe($expected);
    } finally {
        unlink($config);
    }
});
