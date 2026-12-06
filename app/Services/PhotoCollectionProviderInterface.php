<?php
declare(strict_types=1);

namespace Placefolio\Services;

/**
 * Extension contract for a future licensed photo source.
 * Implementations must only return photos they may display. A download URL is
 * valid only when that individual item carries explicit download permission.
 */
interface PhotoCollectionProviderInterface
{
    public function code(): string;

    /** @param array<string,mixed> $location */
    public function supports(array $location): bool;

    /**
     * @param array<string,mixed> $location
     * @return list<array{
     *   image_url:string,
     *   source_url:string,
     *   attributions:list<array{name:string,url:?string}>,
     *   display_permitted:bool,
     *   download_url:?string,
     *   download_permitted:bool
     * }>
     */
    public function collect(array $location): array;
}
