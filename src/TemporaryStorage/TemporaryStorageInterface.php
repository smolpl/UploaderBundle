<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\TemporaryStorage;

use Smol\UploaderBundle\Attribute\UploadableField;
use Smol\UploaderBundle\File\FileInterface;
use Smol\UploaderBundle\File\TemporaryFile;

interface TemporaryStorageInterface
{
    public function store(FileInterface $file, UploadableField $fileUploadableField): TemporaryFile;

    public function has(array $metadata): bool;

    public function get(array $metadata): TemporaryFile;

    public function remove(string $fileUri): void;
}
