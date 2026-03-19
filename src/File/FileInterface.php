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
    public function getName(): ?string;
    public function getValue(): ?string;

    public function getFileInfo(): ?FileInfoInterface;

    public function isValid(): bool;
    public function getError(): ?string;

    public function toMetadata(): array;
}
