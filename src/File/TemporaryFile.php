<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\File;

class TemporaryFile extends AbstractFile
{
    public const TYPE = 'temporary';

    public static function fromMetadata(FileInterface $storedFile, array $metadata): self
    {
        $clientOriginalName = $metadata['clientOriginalName'] ?? $metadata['name'] ?? $storedFile->getName();

        return new self($storedFile, $clientOriginalName);
    }

    public function __construct(
        private readonly FileInterface $tmpStoredFile,
        private readonly string $clientOriginalName,
    ) {
    }

    public function getInner(): FileInterface
    {
        return $this->tmpStoredFile;
    }

    public function getUri(): string
    {
        return $this->tmpStoredFile->getUri();
    }

    public function getName(): ?string
    {
        return $this->clientOriginalName ?? $this->tmpStoredFile->getName();
    }

    public function getExtension(): string
    {
        return $this->tmpStoredFile->getExtension();
    }

    public function getSize(): int
    {
        return $this->tmpStoredFile->getSize();
    }

    public function getMimeType(): string
    {
        return $this->tmpStoredFile->getMimeType();
    }

    public function getPublicUrl(): ?string
    {
        return $this->tmpStoredFile->getPublicUrl();
    }

    public function getDeleteUrl(): ?string
    {
        return $this->tmpStoredFile->getDeleteUrl();
    }

    /**
     * @return array{type: string, uri: string, name: string, clientOriginalName: string}
     */
    public function toMetadata(): array
    {
        return [
            'type' => self::TYPE,
            ...$this->tmpStoredFile->toMetadata(),
            'clientOriginalName' => $this->clientOriginalName,
        ];
    }
}
