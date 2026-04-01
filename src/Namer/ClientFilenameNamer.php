<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\Namer;

use Smol\UploaderBundle\File\FileInterface;

class ClientFilenameNamer extends AbstractNamer
{
    public function createFilename(FileInterface $file): string
    {
        return $file->getName();
    }
}
