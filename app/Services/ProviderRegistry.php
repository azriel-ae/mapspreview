<?php
declare(strict_types=1);

namespace Placefolio\Services;

final class ProviderRegistry
{
    /** @param list<PhotoSourceProvider> $providers */
    public function __construct(private readonly array $providers = []) {}

    public function search(array $location): array
    {
        $assets = [];
        foreach ($this->providers as $provider) {
            foreach ($provider->search($location) as $asset) {
                if (!is_array($asset) || !isset($asset['preview_url'], $asset['source'], $asset['source_reference'], $asset['attribution'], $asset['permission_status'], $asset['download_eligible'])) {
                    continue;
                }
                $previewParts = is_string($asset['preview_url']) ? parse_url($asset['preview_url']) : false;
                if (!is_string($asset['preview_url']) || !filter_var($asset['preview_url'], FILTER_VALIDATE_URL) || !is_array($previewParts) || ($previewParts['scheme'] ?? '') !== 'https') {
                    continue;
                }
                if (!in_array($asset['permission_status'], ['licensed', 'public_domain', 'owner_authorized', 'unknown', 'restricted'], true)) {
                    continue;
                }
                // Download eligibility is only accepted from an explicit, recognized rights state.
                $asset['download_eligible'] = (bool) $asset['download_eligible']
                    && in_array($asset['permission_status'], ['licensed', 'public_domain', 'owner_authorized'], true);
                $assets[] = $asset;
            }
        }
        return $assets;
    }

    public function isConfigured(): bool
    {
        return $this->providers !== [];
    }
}
