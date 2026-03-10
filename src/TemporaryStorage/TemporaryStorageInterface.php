<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\TemporaryStorage;

use Smol\UploaderBundle\Attribute\UploadableField;
use Smol\UploaderBundle\FileInfo\FileInfoInterface;
use Smol\UploaderBundle\FileInfo\TemporaryFileInfo;

interface TemporaryStorageInterface
{
    public function store(FileInfoInterface $fileInfo, UploadableField $fileUploadableField): TemporaryFileInfo;

    public function has(array $data): bool;

    public function get(array $data): TemporaryFileInfo;

    public function remove(string $fileUri): void;
}
