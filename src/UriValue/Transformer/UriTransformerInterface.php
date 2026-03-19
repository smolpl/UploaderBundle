<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\UriValue\Transformer;

use Smol\UploaderBundle\Attribute\UploadableField;
use Smol\UploaderBundle\Context\UploaderContext;
use Smol\UploaderBundle\FileInfo\FileInfoInterface;

interface UriTransformerInterface
{
    public function transform(FileInfoInterface $fileInfo, UploadableField $fileUploadableField, UploaderContext $context): string;
    public function reverseTransform(string $value, UploadableField $fileUploadableField, UploaderContext $context): string;
}
