<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\FileInfo;

abstract class AbstractFileInfo implements FileInfoInterface
{
    protected ?string $publicUrl = null;
    protected ?string $deleteUrl = null;

    public function getPublicUrl(): ?string
    {
        return $this->publicUrl;
    }

    public function setPublicUrl(?string $publicUrl): void
    {
        $this->publicUrl = $publicUrl;
    }

    public function getDeleteUrl(): ?string
    {
        return $this->deleteUrl;
    }

    public function setDeleteUrl(?string $deleteUrl): void
    {
        $this->deleteUrl = $deleteUrl;
    }

    /**
     * @return array{uri: string, name: string}
     */
    public function toMetadata(): array
    {
        return [
            'uri' => $this->getUri(),
            'name' => $this->getName(),
        ];
    }
}
