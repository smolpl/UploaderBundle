<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\Namer;

use Smol\UploaderBundle\FileInfo\FileInfoInterface;

class IncrementalNamer extends AbstractNamer
{
    public function __construct(
        private readonly string $prefix = '',
        private int $counter = 0,
    ) {
    }

    public function createFilename(FileInfoInterface $fileInfo): string
    {
        return sprintf('%s%d', $this->prefix, ++$this->counter);
    }

    public function reset(): void
    {
        $this->counter = 0;
    }
}
