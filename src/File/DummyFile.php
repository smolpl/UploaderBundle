<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\File;

class DummyFile extends AbstractFile
{
    public function __construct(
        private readonly string $uri,
        private readonly string $mimeType = 'unknown',
    ) {
    }

    public function getUri(): string
    {
        return $this->uri;
    }

    public function getName(): string
    {
        return basename($this->uri);
    }

    public function getExtension(): string
    {
        return pathinfo($this->uri, PATHINFO_EXTENSION);
    }

    public function getSize(): int
    {
        return 0;
    }

    public function getMimeType(): string
    {
        return $this->mimeType;
    }
}
