<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\File;

use Symfony\Component\HttpFoundation\File\UploadedFile as sfUploadedFile;

class UploadedFile extends AbstractFile
{
    public static function createFromArray(array $file): self
    {
        return new self(new sfUploadedFile(
            $file['tmp_name'],
            $file['name'],
            $file['type'],
            $file['size'],
            $file['error']
        ));
    }

    public function __construct(
        private readonly sfUploadedFile $sfFile,
    ) {
    }

    public function getUri(): ?string
    {
        return null;
    }

    public function getName(): string
    {
        return $this->sfFile->getClientOriginalName();
    }

    public function getExtension(): string
    {
        return $this->sfFile->guessExtension();
    }

    public function getSize(): int
    {
        return $this->sfFile->getSize();
    }

    public function getUploadedFile(): sfUploadedFile
    {
        return $this->sfFile;
    }

    public function getMimeType(): string
    {
        return $this->sfFile->getMimeType();
    }

    public function isValid(): bool
    {
        return $this->sfFile->isValid();
    }

    public function getError(): ?string
    {
        return $this->sfFile->getErrorMessage();
    }
}
