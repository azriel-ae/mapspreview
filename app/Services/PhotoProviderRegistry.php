<?php
declare(strict_types=1);

namespace Placefolio\Services;

/**
 * Holds only providers deliberately registered by the application owner.
 * The default registry is empty; parsing a public Maps URL never enables a source.
 */
final class PhotoProviderRegistry
{
    /** @var list<PhotoCollectionProviderInterface> */
    private array $providers;

    /** @param list<PhotoCollectionProviderInterface> $providers */
    public function __construct(array $providers = [])
    {
        foreach ($providers as $provider) {
            if (!$provider instanceof PhotoCollectionProviderInterface) {
                throw new \InvalidArgumentException('Every photo provider must implement PhotoCollectionProviderInterface.');
            }
        }
        $this->providers = array_values($providers);
    }

    /** @param array<string,mixed> $location */
    public function providerFor(array $location): ?PhotoCollectionProviderInterface
    {
        foreach ($this->providers as $provider) {
            if ($provider->supports($location)) return $provider;
        }
        return null;
    }

    /** @param array<string,mixed> $location @return array{available:bool,provider:?string,message:string} */
    public function availabilityFor(array $location): array
    {
        $provider = $this->providerFor($location);
        if ($provider === null) {
            return [
                'available' => false,
                'provider' => null,
                'message' => 'Belum ada sumber yang berizin dan terhubung untuk mengambil foto ulasan dari tautan publik ini. Placefolio tidak mengirim permintaan foto.',
            ];
        }

        return [
            'available' => true,
            'provider' => $provider->code(),
            'message' => 'Sumber foto tersedia untuk lokasi ini.',
        ];
    }
}
