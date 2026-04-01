<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\FileStorage;

use Smol\UploaderBundle\File\FileInterface;

interface FileStorageInterface
{
    public function store(string $fileUri, FileInterface $file): FileInterface;

    public function get(string $fileUri): ?FileInterface;

    public function has(string $fileUri): bool;

    public function remove(string $fileUri): void;
}
