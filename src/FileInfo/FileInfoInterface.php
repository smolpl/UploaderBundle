<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\FileInfo;

interface FileInfoInterface
{
    public function getUri(): string;

    public function getName(): string;

    public function getExtension(): string;

    public function getSize(): int;

    public function getMimeType(): string;

    public function getPublicUrl(): ?string;
    public function setPublicUrl(?string $publicUrl): void;

    public function getDeleteUrl(): ?string;
    public function setDeleteUrl(?string $deleteUrl): void;

    public function toMetadata(): array;
}
