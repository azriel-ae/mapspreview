# Security plan

- Use PHP strict session mode, HttpOnly/SameSite cookies, Secure cookies under HTTPS, and regenerate session IDs.
- Use random anonymous session IDs; store only a hash in MySQL. Do not authorize with public sequential IDs.
- Require CSRF token verification on state-changing POSTs; escape all output with `htmlspecialchars`.
- Use PDO prepared statements and least-privilege database credentials.
- Accept only `https` Maps hosts from an explicit allowlist. Do not fetch submitted URLs, resolve DNS, follow redirects, or accept arbitrary image URLs in the resolver. This avoids SSRF rather than attempting to sanitize fetched destinations.
- Apply database-backed per-session request limits; Commons geosearch also has a six-request-per-minute anonymous-session cap for preview routes.
- Call only the fixed Wikimedia Commons API endpoint with validated numeric coordinates, a 1 km radius, and a bounded result count. Do not follow redirects. Accept thumbnails only from `thumb.wikimedia.org` or `upload.wikimedia.org`, file pages only from `commons.wikimedia.org`, and license URLs only from Creative Commons HTTPS hosts.
- Display Commons media only when creator, source page, thumbnail, and a recognized CC BY, CC BY-SA, CC0, or public-domain marker are present. Escape API-provided text, keep Commons source attribution distinct from Google, and link to the file page for license review/download options; do not relay media bytes.
- Validate media MIME/size and scope every asset access through the owning project/workspace before future downloads are implemented.
- Send security headers and generic errors in production. Keep secrets in environment variables and outside the document root.
- Keep the Google Places API key server-side in `.env`, restrict it to Places API and deployment IPs, and do not expose it in URLs, HTML, logs, or Git. Provider defaults are disabled; reserve each photo call against a transactional monthly application cap before sending it. Google billing is aggregated across linked projects, so the local cap cannot guarantee zero charges if the same billing account is used elsewhere; configure Cloud quotas and budgets independently.
- Serve Google photo URLs only as ephemeral previews from the Google response; do not persist them or the bytes. Show Google Maps attribution and every returned author attribution.
- Send only the parsed coordinates to Commons for geotag search. Commons thumbnails load directly in the visitor's browser, which is disclosed in the privacy notice. Google remains disabled by default.

## Test plan
Unit tests cover supported URL forms, short-link unresolved behavior, host/scheme rejection, malformed coordinates, bounded Commons API query parameters, unsafe media/rights metadata rejection, provider field masks, API-key header handling, attribution, and quota gating. MySQL integration tests must cover session isolation, CSRF rejection, rate limits, ownership checks, expiry/cleanup, query parameterization, and concurrent quota reservations. Browser QA should cover desktop/mobile, keyboard navigation, empty/error/success/loading states, and no horizontal overflow. Live Commons API checks are non-billed but still subject to Wikimedia limits. Live Google API tests require a user-provided, billing-enabled key and must be deliberate; tests not run are reported as pending.
