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
    public function __construct(
        private readonly ?string $name = null,
        private readonly ?FileInfoInterface $fileInfo = null,
        private readonly ?string $error = null,
    ) {
    }

    public function getName(): ?string
    {
        return $this->name ?? $this->fileInfo?->getName();
    }

    public function getValue(): ?string
    {
        return $this->fileInfo?->getUri();
    }

    public function getFileInfo(): ?FileInfoInterface
    {
        return $this->fileInfo;
    }

    public function isValid(): bool
    {
        return empty($this->error);
    }

    public function getError(): ?string
    {
        return $this->error;
    }

    public function toMetadata(): array
    {
        return [
            'fileInfo' => $this->fileInfo?->toMetadata(),
        ];
    }
}
