<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\Routing;

use Smol\UploaderBundle\FileInfo\FileInfoInterface;

class NullUrlGenerator implements UrlGeneratorInterface
{
    public function generate(FileInfoInterface $fileInfo): ?string
    {
        return null;
    }
}
