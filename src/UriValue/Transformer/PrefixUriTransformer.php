<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\UriValue\Transformer;

use Smol\UploaderBundle\Attribute\UploadableField;
use Smol\UploaderBundle\Context\UploaderContext;
use Smol\UploaderBundle\File\FileInterface;

readonly class PrefixUriTransformer implements UriTransformerInterface
{
    public function __construct(private ?string $prefix)
    {
    }

    public function transform(FileInterface $file, UploadableField $fileUploadableField, UploaderContext $context): string
    {
        return $this->prefix . $file->getUri();
    }

    public function reverseTransform(string $value, UploadableField $fileUploadableField, UploaderContext $context): string
    {
        if ($this->prefix && str_starts_with($value, $this->prefix)) {
            return substr($value, strlen($this->prefix));
        }

        return $value;
    }
}
