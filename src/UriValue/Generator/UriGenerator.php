<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\UriValue\Generator;

use Smol\UploaderBundle\Attribute\UploadableField;
use Smol\UploaderBundle\FileInfo\FileInfoInterface;
use Smol\UploaderBundle\Namer\NamerInterface;

readonly class UriGenerator implements UriGeneratorInterface
{
    public function __construct(private NamerInterface $namer)
    {
    }

    public function generate(FileInfoInterface $fileInfo, UploadableField $fileUploadableField): string
    {
        $path = $fileUploadableField->uriPrefix ?: null;
        if ($path) {
            $path = trim($path, '/') . '/';
        }

        $path .= $this->namer->create($fileInfo);

        return trim($path, '/');
    }
}
