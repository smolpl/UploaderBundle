<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\FileStorage;

use Smol\UploaderBundle\FileInfo\DummyFileInfo;
use Smol\UploaderBundle\FileInfo\FileInfoInterface;

class ArrayStorage implements FileStorageInterface
{
    public function __construct(
        /**
         * @var array<string, FileInfoInterface>
         */
        private array $files = [],
    ) {
    }

    public function store(string $fileUri, FileInfoInterface $fileInfo): FileInfoInterface
    {
        $dummyFileInfo = new DummyFileInfo($fileUri, $fileInfo->getMimeType());
        $this->files[$fileUri] = $dummyFileInfo;

        return $dummyFileInfo;
    }

    /**
     * @return FileInfoInterface[]
     */
    public function getAll(): array
    {
        return $this->files;
    }

    public function remove(string $fileUri): void
    {
        unset($this->files[$fileUri]);
    }

    public function get(string $fileUri): ?FileInfoInterface
    {
        return $this->files[$fileUri] ?? null;
    }

    public function has(string $fileUri): bool
    {
        return isset($this->files[$fileUri]);
    }
}
