<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\FileInfo;

use SplFileInfo;
use Symfony\Component\Mime\MimeTypes;

class FilesystemFileInfo extends AbstractFileInfo
{
    public function __construct(private readonly string $uri, private readonly SplFileInfo $file)
    {
    }

    public function getSplFileInfo(): SplFileInfo
    {
        return $this->file;
    }

    public function getUri(): string
    {
        return $this->uri;
    }

    public function getName(): string
    {
        return $this->file->getBasename();
    }

    public function getExtension(): string
    {
        return $this->file->getExtension();
    }

    public function getSize(): int
    {
        return $this->file->getSize();
    }

    public function getMimeType(): string
    {
        return MimeTypes::getDefault()->guessMimeType($this->file->getPathname());
    }
}
