<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\Namer;

use Smol\UploaderBundle\File\FileInterface;

class IncrementalNamer extends AbstractNamer
{
    public function __construct(
        private readonly string $prefix = '',
        private int $counter = 0,
    ) {
    }

    public function createFilename(FileInterface $file): string
    {
        return sprintf('%s%d', $this->prefix, ++$this->counter);
    }

    public function reset(): void
    {
        $this->counter = 0;
    }
}
