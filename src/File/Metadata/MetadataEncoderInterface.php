<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\File\Metadata;

interface MetadataEncoderInterface
{
    public function encodeToString(array $metadata): string;
    public function fromEncodedString(string $encodedString): array;
}
