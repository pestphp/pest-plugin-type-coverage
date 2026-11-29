<?php

declare(strict_types=1);

namespace Pest\TypeCoverage\Support;

use Symfony\Component\Finder\Finder;

/**
 * @internal
 */
final class FileResolver
{
    /**
     * Resolves a mixed list of files and directories to a list of PHP files.
     *
     * Directories are scanned recursively, Blade templates and non-PHP files are
     * ignored, empty and missing paths are skipped and duplicates are removed.
     *
     * @param  array<int, string>  $paths
     * @return list<string>
     */
    public static function resolve(array $paths): array
    {
        $files = [];

        foreach ($paths as $path) {
            if ($path === '') {
                continue;
            }

            $realPath = realpath($path);

            if ($realPath === false) {
                continue;
            }

            if (is_file($realPath)) {
                if (self::isPhpFile($path)) {
                    $files[] = $realPath;
                }

                continue;
            }

            if (is_dir($realPath)) {
                $finder = Finder::create()
                    ->in($realPath)
                    ->name('*.php')
                    ->notName('*.blade.php')
                    ->files();

                foreach ($finder as $file) {
                    $files[] = (string) $file->getRealPath();
                }
            }
        }

        return array_values(array_unique($files));
    }

    /**
     * Whether the given file name is a PHP file that is not a Blade template.
     *
     * Like the Finder of the directory branch, it looks at the name as given, not at a symbolic link's target.
     */
    private static function isPhpFile(string $path): bool
    {
        return str_ends_with($path, '.php') && ! str_ends_with($path, '.blade.php');
    }
}
