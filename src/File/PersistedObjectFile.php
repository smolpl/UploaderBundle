<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\File;

use LogicException;
use Smol\UploaderBundle\FileInfo\FileInfoInterface;

class PersistedObjectFile extends AbstractFile
{
    public function __construct(private readonly object $object, FileInfoInterface $fileInfo)
    {
        parent::__construct($fileInfo);
    }

    public function getObject(): object
    {
        return $this->object;
    }

    public function setPosition(?int $position): void
    {
        $this->position = $position;

        //todo: needs better implementation
        if (method_exists($this->object, 'setPosition')) {
            $this->object->setPosition($position);
        }
    }

    public function withFileInfo(FileInfoInterface $fileInfo): self
    {
        throw new LogicException(sprintf('Could not withFileInfo on %s', self::class));
    }
}
