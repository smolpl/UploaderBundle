<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\Namer;

use Smol\UploaderBundle\File\FileInterface;
use Symfony\Component\Filesystem\Path;
use Symfony\Component\Mime\MimeTypes;

abstract class AbstractNamer implements NamerInterface
{
    public function create(FileInterface $file): string
    {
        $extension = $this->guessExtension($file);
        $filename = $this->createFilename($file);
        if (!$extension) {
            return $filename;
        }

        return Path::changeExtension($filename, $extension);
    }

    abstract protected function createFilename(FileInterface $file): string;

    protected function guessExtension(FileInterface $file): ?string
    {
        return MimeTypes::getDefault()->getExtensions($file->getMimeType())[0] ?? null;
    }
}
