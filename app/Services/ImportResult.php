<?php

namespace App\Services;

class ImportResult
{
    /** @param array<int, array{0: string, 1: string}> $errors row name and reason */
    public function __construct(public int $saved, public array $errors) {}
}
