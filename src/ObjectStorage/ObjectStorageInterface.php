<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\ObjectStorage;

use Smol\UploaderBundle\Attribute\UploadableField;
use Smol\UploaderBundle\File\FileInterface;

interface ObjectStorageInterface
{
    public function store(object $object, FileInterface $file, UploadableField $fileUploadableField): FileInterface;

    public function has(object $object, string $fileUri, UploadableField $fileUploadableField): bool;

    public function get(object $object, string $fileUri, UploadableField $fileUploadableField): FileInterface;

    public function remove(object $object, string $fileUri, UploadableField $fileUploadableField): void;
}
