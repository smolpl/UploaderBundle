<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\File;

use SplFileInfo;
use Symfony\Component\Mime\MimeTypes;

class FilesystemFile extends AbstractFile
{
    public function __construct(
        private readonly string $uri,
        private readonly SplFileInfo $splFileInfo,
    ) {
    }

    public function getSplFileInfo(): SplFileInfo
    {
        return $this->splFileInfo;
    }

    public function getUri(): string
    {
        return $this->uri;
    }

    public function getName(): string
    {
        return $this->splFileInfo->getBasename();
    }

    public function getExtension(): string
    {
        return $this->splFileInfo->getExtension();
    }

    public function getSize(): int
    {
        return $this->splFileInfo->getSize();
    }

    public function getMimeType(): string
    {
        return MimeTypes::getDefault()->guessMimeType($this->splFileInfo->getPathname());
    }
}
