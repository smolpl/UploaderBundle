<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\ObjectStorage;

use Smol\UploaderBundle\Attribute\UploadableField;
use Smol\UploaderBundle\FileInfo\FileInfoInterface;
use Smol\UploaderBundle\Context\UploaderContext;

interface PropertyValueResolverInterface
{
    public function create(FileInfoInterface $fileInfo, UploadableField $fileUploadableField, UploaderContext $context): string;
    public function resolve(string $value, UploadableField $fileUploadableField, UploaderContext $context): string;
}
