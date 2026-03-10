<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\Namer;

use Smol\UploaderBundle\FileInfo\FileInfoInterface;
use Symfony\Component\Filesystem\Path;
use Symfony\Component\Mime\MimeTypes;

abstract class AbstractNamer implements NamerInterface
{
    public function create(FileInfoInterface $fileInfo): string
    {
        $extension = $this->guessExtension($fileInfo);
        $filename = $this->createFilename($fileInfo);
        if (!$extension) {
            return $filename;
        }

        return Path::changeExtension($filename, $extension);
    }

    abstract protected function createFilename(FileInfoInterface $fileInfo): string;

    protected function guessExtension(FileInfoInterface $fileInfo): ?string
    {
        return MimeTypes::getDefault()->getExtensions($fileInfo->getMimeType())[0] ?? null;
    }
}
