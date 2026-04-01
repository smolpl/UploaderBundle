<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\TemporaryStorage;

use LogicException;
use Smol\UploaderBundle\Attribute\UploadableField;
use Smol\UploaderBundle\File\FileInterface;
use Smol\UploaderBundle\File\TemporaryFile;
use Smol\UploaderBundle\FileStorage\CleanableFileStorageInterface;
use Smol\UploaderBundle\FileStorage\FileStorageInterface;
use Smol\UploaderBundle\Namer\NamerInterface;
use Throwable;

readonly class TemporaryStorage implements TemporaryStorageInterface
{
    public function __construct(
        private FileStorageInterface $fileStorage,
        private NamerInterface $namer,
    ) {
    }

    public function store(FileInterface $file, UploadableField $fileUploadableField): TemporaryFile
    {
        $this->cleanup();

        $fileUri = $this->namer->create($file);
        $storedFile = $this->fileStorage->store($fileUri, $file);

        return new TemporaryFile($storedFile, $file->getName());
    }

    public function has(array $metadata): bool
    {
        $fileUri = $metadata['uri'];

        return $this->fileStorage->has($fileUri);
    }

    public function get(array $metadata): TemporaryFile
    {
        $fileUri = $metadata['uri'];
        $storedFile = $this->fileStorage->get($fileUri);
        if (null === $storedFile) {
            throw new LogicException(sprintf('Temporary file "%s" not found!', $fileUri));
        }

        return TemporaryFile::fromMetadata($storedFile, $metadata);
    }

    public function remove(string $fileUri): void
    {
        $this->fileStorage->remove($fileUri);
    }

    private function cleanup(): void
    {
        if (!$this->fileStorage instanceof CleanableFileStorageInterface) {
            return;
        }

        try {
            $this->fileStorage->cleanup();
        } catch (Throwable) {
        }
    }
}
