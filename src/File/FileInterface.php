<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\File;

use Smol\UploaderBundle\FileInfo\FileInfoInterface;

interface FileInterface
{
    public function getValue(): ?string;

    public function getFileInfo(): FileInfoInterface;
    public function withFileInfo(FileInfoInterface $fileInfo): self;

    public function isValid(): bool;
    public function getError(): ?string;
    public function setError(string $errorMessage): void;

    public function getPosition(): ?int;
    public function setPosition(?int $position): void;

    public function toMetadata(): array;
}
