<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\Context;

class UploaderContextsManager
{
    /**
     * @var array<string, UploaderContext>
     */
    private array $contexts = [];

    public function register(UploaderContext $context): void
    {
        $this->contexts[$context->getName()] = $context;
    }

    public function get(string $name): UploaderContext
    {
        return $this->contexts[$name];
    }
}
