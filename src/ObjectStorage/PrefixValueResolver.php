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

readonly class PrefixValueResolver implements PropertyValueResolverInterface
{
    public function __construct(private ?string $pathPrefix)
    {
    }

    public function create(FileInfoInterface $fileInfo, UploadableField $fileUploadableField, UploaderContext $context): string
    {
        return $this->pathPrefix . $fileInfo->getUri();
    }

    public function resolve(string $value, UploadableField $fileUploadableField, UploaderContext $context): string
    {
        if ($this->pathPrefix && str_starts_with($value, $this->pathPrefix)) {
            return substr($value, strlen($this->pathPrefix));
        }

        return $value;
    }
}
