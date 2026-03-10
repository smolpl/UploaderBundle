<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\File;

use Smol\UploaderBundle\FileInfo\FileInfoInterface;

abstract class AbstractFile implements FileInterface
{
    protected string $id;
    protected ?string $value = null;

    public function __construct(
        protected ?FileInfoInterface $fileInfo = null,
        protected ?string $error = null,
        protected ?int $position = null,
    ) {
    }

    public function getValue(): ?string
    {
        return $this->getFileInfo()->getUri();
    }

    public function getFileInfo(): FileInfoInterface
    {
        return $this->fileInfo;
    }

    public function withFileInfo(FileInfoInterface $fileInfo): self
    {
        $file = clone $this;
        $file->fileInfo = $fileInfo;

        return $file;
    }

    public function getError(): ?string
    {
        return $this->error;
    }

    public function setError(string $errorMessage): void
    {
        $this->error = $errorMessage;
    }

    public function isValid(): bool
    {
        return empty($this->error);
    }

    public function getPosition(): ?int
    {
        return $this->position;
    }

    public function setPosition(?int $position): void
    {
        $this->position = $position;
    }

    public function toMetadata(): array
    {
        return [
            'fileInfo' => $this->fileInfo?->toMetadata(),
            'position' => $this->position,
        ];
    }
}
