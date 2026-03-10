<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\Namer;

use Smol\UploaderBundle\FileInfo\FileInfoInterface;
use Symfony\Component\Uid\Ulid;

class UidNamer extends AbstractNamer
{
    public function createFilename(FileInfoInterface $fileInfo): string
    {
        return (new Ulid())->toRfc4122();
    }
}
