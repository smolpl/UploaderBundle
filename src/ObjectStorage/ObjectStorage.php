<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\ObjectStorage;

use Smol\UploaderBundle\Attribute\UploadableField;
use Smol\UploaderBundle\File\ErrorFile;
use Smol\UploaderBundle\File\FileInterface;
use Smol\UploaderBundle\File\TemporaryFile;
use Smol\UploaderBundle\File\UploadedFile;
use Smol\UploaderBundle\FileStorage\FileStorageInterface;
use Smol\UploaderBundle\UriValue\Generator\UriGeneratorInterface;

readonly class ObjectStorage implements ObjectStorageInterface
{
    public function __construct(
        private FileStorageInterface $fileStorage,
        private UriGeneratorInterface $uriGenerator,
    ) {
    }

    public function store(object $object, FileInterface $file, UploadableField $fileUploadableField): FileInterface
    {
        if ($file instanceof TemporaryFile || $file instanceof UploadedFile) {
            $fileUri = $this->uriGenerator->generate($file, $fileUploadableField);
            return $this->fileStorage->store($fileUri, $file);
        }

        return $file;
    }

    public function has(object $object, string $fileUri, UploadableField $fileUploadableField): bool
    {
        return $this->fileStorage->has($fileUri);
    }

    public function get(object $object, string $fileUri, UploadableField $fileUploadableField): FileInterface
    {
        if ($this->fileStorage->has($fileUri)) {
            return $this->fileStorage->get($fileUri);
        }

        return new ErrorFile(name: basename($fileUri), error: 'File not exists!');
    }

    public function remove(object $object, string $fileUri, UploadableField $fileUploadableField): void
    {
        $this->fileStorage->remove($fileUri);
    }
}
