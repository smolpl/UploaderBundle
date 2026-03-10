<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\FileInfo;

use Symfony\Component\HttpFoundation\File\UploadedFile;

class UploadedFileInfo extends AbstractFileInfo
{
    public static function createFromArray(array $file): self
    {
        return new self(new UploadedFile(
            $file['tmp_name'],
            $file['name'],
            $file['type'],
            $file['size'],
            $file['error']
        ));
    }

    public function __construct(protected UploadedFile $sfFile)
    {
    }

    public function getUri(): string
    {
        return $this->getName();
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

    public function getUploadedFile(): UploadedFile
    {
        return $this->sfFile;
    }

    public function getMimeType(): string
    {
        return $this->sfFile->getMimeType();
    }
}
