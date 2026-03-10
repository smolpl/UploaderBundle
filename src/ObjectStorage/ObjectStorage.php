<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\ObjectStorage;

use Smol\UploaderBundle\Attribute\UploadableField;
use Smol\UploaderBundle\File\FileInterface;
use Smol\UploaderBundle\File\PersistedObjectFile;
use Smol\UploaderBundle\FileInfo\DummyFileInfo;
use Smol\UploaderBundle\FileInfo\TemporaryFileInfo;
use Smol\UploaderBundle\FileInfo\UploadedFileInfo;
use Smol\UploaderBundle\FileStorage\FileStorageInterface;
use Smol\UploaderBundle\UriGenerator\UriGeneratorInterface;

readonly class ObjectStorage implements ObjectStorageInterface
{
    public function __construct(
        private FileStorageInterface $fileStorage,
        private UriGeneratorInterface $uriGenerator,
    ) {
    }

    public function store(object $object, FileInterface $file, UploadableField $fileUploadableField): FileInterface
    {
        $fileInfo = $file->getFileInfo();

        if ($fileInfo instanceof TemporaryFileInfo || $fileInfo instanceof UploadedFileInfo) {
            $fileUri = $this->uriGenerator->generate($fileInfo, $fileUploadableField);
            $this->fileStorage->store($fileUri, $fileInfo);

            return $this->get($object, $fileUri, $fileUploadableField);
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
            $fileInfo = $this->fileStorage->get($fileUri);

            return new PersistedObjectFile($object, $fileInfo);
        }

        $file = new PersistedObjectFile($object, new DummyFileInfo($fileUri));
        $file->setError('File not exists!');

        return $file;
    }

    public function remove(object $object, string $fileUri, UploadableField $fileUploadableField): void
    {
        $this->fileStorage->remove($fileUri);
    }
}
