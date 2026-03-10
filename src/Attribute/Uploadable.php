<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\Attribute;

#[\Attribute(\Attribute::TARGET_CLASS)]
class Uploadable
{
    public function __construct(
        public bool $withPosition = false,
    ) {
    }
}
