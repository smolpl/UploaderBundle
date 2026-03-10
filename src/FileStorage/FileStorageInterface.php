<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\FileStorage;

use Smol\UploaderBundle\FileInfo\FileInfoInterface;

interface FileStorageInterface
{
    public function store(string $fileUri, FileInfoInterface $fileInfo): FileInfoInterface;

    public function get(string $fileUri): ?FileInfoInterface;

    public function has(string $fileUri): bool;

    public function remove(string $fileUri): void;
}
