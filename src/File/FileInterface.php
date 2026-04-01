<?php

namespace Smol\UploaderBundle\File;

interface FileInterface
{
    public function getUri(): ?string;
    public function getName(): ?string;

    public function isValid(): bool;
    public function getError(): ?string;

    public function getExtension(): string;
    public function getSize(): int;
    public function getMimeType(): string;

    public function getPublicUrl(): ?string;
    public function setPublicUrl(?string $publicUrl): void;

    public function getDeleteUrl(): ?string;
    public function setDeleteUrl(?string $deleteUrl): void;

    public function toMetadata(): array;
}
