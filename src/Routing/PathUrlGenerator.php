<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\Routing;

use Smol\UploaderBundle\FileInfo\FileInfoInterface;

readonly class PathUrlGenerator implements UrlGeneratorInterface
{
    public function __construct(private string $pathPrefix)
    {
    }

    public function generate(FileInfoInterface $fileInfo): ?string
    {
        return $this->pathPrefix . $fileInfo->getUri();
    }
}
