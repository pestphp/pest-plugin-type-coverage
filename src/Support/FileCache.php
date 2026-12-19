<?php

declare(strict_types=1);

namespace Pest\TypeCoverage\Support;

use LogicException;
use Pest\TypeCoverage\Contracts\Cache;
use PHPStan\Analyser\Error;

/**
 * @internal
 */
final class FileCache implements Cache
{
    /**
     * The cache version.
     */
    private const string CACHE_VERSION = 'v3';

    /**
     * The cache contents, loaded once per process.
     */
    private ?array $contents = null;

    /**
     * The directory given for the cache, if any.
     */
    private ?string $directory = null;

    /**
     * The cache instance.
     */
    public static function instance(): self
    {
        return new self;
    }

    /**
     * Gets a cache that keeps its file in the given directory.
     */
    public function in(string $directory): self
    {
        $cache = new self;
        $cache->directory = $directory;

        return $cache;
    }

    /**
     * {@inheritdoc}
     */
    public function has(string $file): bool
    {
        $key = $this->key($file);

        return $key !== null && array_key_exists($key, $this->all());
    }

    /**
     * {@inheritdoc}
     */
    public function get(string $file): array
    {
        $key = $this->key($file) ?? throw new LogicException('Failed to compute the hash for the file: '.$file);

        return $this->all()[$key] ?? throw new LogicException('No cache found for the file: '.$file);
    }

    /**
     * {@inheritdoc}
     */
    public function flush(): void
    {
        $this->contents = null;

        if (is_file($this->file())) {
            unlink($this->file());
        }
    }

    /**
     * Returns the cache file.
     */
    private function file(): string
    {
        $directory = $this->directory === null
            ? dirname(__DIR__, 2).DIRECTORY_SEPARATOR.'.temp'
            : $this->directory.DIRECTORY_SEPARATOR.'type-coverage';

        return $directory
            .DIRECTORY_SEPARATOR
            .self::CACHE_VERSION
            .'.php';
    }

    /**
     * Gets all the cache contents.
     */
    private function all(): array
    {
        return $this->contents ??= $this->withinLock(function () {
            if (! is_file($this->file())) {
                return [];
            }

            $cache = include $this->file();

            return is_array($cache) ? $cache : [];
        });
    }

    /**
     * Gets the key of the given file, from its path and contents.
     */
    private function key(string $file): ?string
    {
        $fileHash = md5_file($file);

        return $fileHash === false ? null : md5($file.$fileHash);
    }

    /**
     * {@inheritdoc}
     */
    public function persist(string $file, array $values): void
    {
        $this->persistMany([$file => $values]);
    }

    /**
     * {@inheritdoc}
     */
    public function persistMany(array $entries): void
    {
        $this->contents = null;

        $hashedEntries = [];

        foreach ($entries as $file => $values) {
            $key = $this->key($file);

            if ($key === null) {
                continue;
            }

            foreach ($values as $value) {
                if (is_array($value)) {
                    foreach ($value as $item) {
                        if ($item instanceof Error) {
                            (fn () => $this->canBeIgnored = null)->call($item);
                        }
                    }
                }
            }

            $hashedEntries[$key] = $values;
        }

        if ($hashedEntries === []) {
            return;
        }

        $dirPath = dirname($this->file());
        if (! is_dir($dirPath)) {
            if (! mkdir($dirPath, 0755, true)) {
                return;
            }
            chmod($dirPath, 0755);
        }

        $this->withinLock(function () use ($hashedEntries) {
            $filePath = $this->file();
            $cache = [];

            if (is_file($filePath)) {
                $existingCache = include $filePath;
                if (is_array($existingCache)) {
                    $cache = $existingCache;
                }
            }

            $cache = array_replace($cache, $hashedEntries);

            $content = '<?php return '.var_export($cache, true).';';

            if (file_put_contents($filePath, $content) !== false) {
                chmod($filePath, 0666);
            }

            return null;
        });
    }

    /**
     * Executes the callback within a lock.
     */
    private function withinLock(callable $callback): mixed
    {
        $filePath = $this->file();
        $lockPath = $filePath.'.lock';
        $dirPath = dirname($filePath);

        if (! is_dir($dirPath)) {
            mkdir($dirPath, 0755, true);
            chmod($dirPath, 0755);
        }

        if (! is_file($lockPath)) {
            touch($lockPath);
            chmod($lockPath, 0666);
        }

        $lock = fopen($lockPath, 'c+');
        if ($lock === false) {
            return $callback();
        }

        flock($lock, LOCK_EX);

        try {
            return $callback();
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }
}
