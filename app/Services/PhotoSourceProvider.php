<?php
declare(strict_types=1);

namespace Placefolio\Services;

interface PhotoSourceProvider
{
    public function code(): string;
    public function displayName(): string;

    /** Return metadata records, never unverified binary content. */
    public function search(array $location): array;
}
