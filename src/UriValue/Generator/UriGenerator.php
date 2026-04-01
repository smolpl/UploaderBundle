<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\UriValue\Generator;

use Smol\UploaderBundle\Attribute\UploadableField;
use Smol\UploaderBundle\File\FileInterface;
use Smol\UploaderBundle\Namer\NamerInterface;

readonly class UriGenerator implements UriGeneratorInterface
{
    public function __construct(private NamerInterface $namer)
    {
    }

    public function generate(FileInterface $file, UploadableField $uploadableField): string
    {
        $path = $uploadableField->uriPrefix ?: null;
        if ($path) {
            $path = trim($path, '/') . '/';
        }

        $path .= $this->namer->create($file);

        return trim($path, '/');
    }
}
