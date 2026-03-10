<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\File\Metadata;

class UrlSafeBase64JsonMetadataEncoder implements MetadataEncoderInterface
{
    /**
     * @throws \JsonException
     */
    public function encodeToString(array $metadata): string
    {
        return rtrim(strtr(base64_encode((string)json_encode($metadata, JSON_THROW_ON_ERROR)), '+/', '-_'), '=');
    }

    /**
     * @throws \JsonException
     */
    public function fromEncodedString(string $encodedString): array
    {
        $decoded = base64_decode(strtr($encodedString, '-_', '+/'), strict: true);
        return json_decode($decoded, associative: true, flags: JSON_THROW_ON_ERROR);
    }
}
