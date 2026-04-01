<?php

namespace Smol\UploaderBundle\File;

class ErrorFile extends AbstractFile
{
    public function __construct(
        private readonly ?string $name = null,
        private readonly ?string $error = null,
    ) {
    }

    public function isValid(): bool
    {
        return false;
    }

    public function getError(): ?string
    {
        return $this->error;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function getUri(): ?string
    {
        return null;
    }

    public function getExtension(): string
    {
        return '';
    }

    public function getSize(): int
    {
        return 0;
    }

    public function getMimeType(): string
    {
        return 'unknown/unknown';
    }
}
