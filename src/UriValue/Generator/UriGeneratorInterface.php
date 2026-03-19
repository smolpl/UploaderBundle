<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\UriValue\Generator;

use Smol\UploaderBundle\Attribute\UploadableField;
use Smol\UploaderBundle\FileInfo\FileInfoInterface;

interface UriGeneratorInterface
{
    public function generate(FileInfoInterface $fileInfo, UploadableField $fileUploadableField): string;
}
