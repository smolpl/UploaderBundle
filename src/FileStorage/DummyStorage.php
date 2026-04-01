<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\FileStorage;

use Smol\UploaderBundle\File\DummyFile;
use Smol\UploaderBundle\File\FileInterface;

class DummyStorage implements FileStorageInterface
{
    public function __construct(
        /**
         * @var array<string, FileInterface>
         */
        private array $files = [],
    ) {
    }

    public function store(string $fileUri, FileInterface $file): FileInterface
    {
        $dummyFile = new DummyFile($fileUri, $file->getMimeType());
        $this->files[$fileUri] = $dummyFile;

        return $dummyFile;
    }

    /**
     * @return FileInterface[]
     */
    public function getAll(): array
    {
        return $this->files;
    }

    public function remove(string $fileUri): void
    {
        unset($this->files[$fileUri]);
    }

    public function get(string $fileUri): ?FileInterface
    {
        return $this->files[$fileUri] ?? null;
    }

    public function has(string $fileUri): bool
    {
        return isset($this->files[$fileUri]);
    }
}
