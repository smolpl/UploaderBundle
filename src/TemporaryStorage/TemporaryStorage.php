<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\TemporaryStorage;

use LogicException;
use Smol\UploaderBundle\Attribute\UploadableField;
use Smol\UploaderBundle\FileInfo\FileInfoInterface;
use Smol\UploaderBundle\FileInfo\TemporaryFileInfo;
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

    public function store(FileInfoInterface $fileInfo, UploadableField $fileUploadableField): TemporaryFileInfo
    {
        $this->cleanup();

        $fileUri = $this->namer->create($fileInfo);
        $storedFileInfo = $this->fileStorage->store($fileUri, $fileInfo);

        return new TemporaryFileInfo($storedFileInfo, $fileInfo->getName());
    }

    public function has(array $data): bool
    {
        $fileUri = $data['uri'];

        return $this->fileStorage->has($fileUri);
    }

    public function get(array $data): TemporaryFileInfo
    {
        $fileUri = $data['uri'];
        $storedFile = $this->fileStorage->get($fileUri);
        if (null === $storedFile) {
            throw new LogicException(sprintf('Temporary file "%s" not found!', $fileUri));
        }

        return TemporaryFileInfo::fromMetadata($storedFile, $data);
    }

    public function remove(string $fileUri): void
    {
        $this->fileStorage->remove($fileUri);
    }

    private function cleanup(): void
    {
        if ($this->fileStorage instanceof CleanableFileStorageInterface) {
            try {
                $this->fileStorage->cleanup();
            } catch (Throwable) {
            }
        }
    }
}
