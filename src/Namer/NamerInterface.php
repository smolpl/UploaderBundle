<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\Namer;

use Smol\UploaderBundle\FileInfo\FileInfoInterface;

interface NamerInterface
{
    public function create(FileInfoInterface $fileInfo): string;
}
