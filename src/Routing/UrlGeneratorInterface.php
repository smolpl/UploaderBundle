<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\Routing;

use Smol\UploaderBundle\File\FileInterface;

interface UrlGeneratorInterface
{
    public function generate(FileInterface $file): ?string;
}
