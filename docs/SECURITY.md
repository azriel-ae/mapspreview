# Security plan

- Use PHP strict session mode, HttpOnly/SameSite cookies, Secure cookies under HTTPS, and regenerate session IDs.
- Use random anonymous session IDs; store only a hash in MySQL. Do not authorize with public sequential IDs.
- Require CSRF token verification on state-changing POSTs; escape all output with `htmlspecialchars`.
- Use PDO prepared statements and least-privilege database credentials.
- Accept only `https` Maps hosts from an explicit allowlist. Do not fetch submitted URLs, resolve DNS, follow redirects, or accept arbitrary image URLs in the resolver. This avoids SSRF rather than attempting to sanitize fetched destinations.
- Apply database-backed per-session request limits; fail closed when configured limits or DB state cannot be checked.
- Validate media MIME/size and scope every asset access through the owning project/workspace before future downloads are implemented.
- Send security headers and generic errors in production. Keep secrets in environment variables and outside the document root.
- Keep the Google Places API key server-side in `.env`, restrict it to Places API and deployment IPs, and do not expose it in URLs, HTML, logs, or Git. Provider defaults are disabled; reserve each photo call against a transactional monthly application cap before sending it. Google billing is aggregated across linked projects, so the local cap cannot guarantee zero charges if the same billing account is used elsewhere; configure Cloud quotas and budgets independently.
- Serve Google photo URLs only as ephemeral previews from the Google response; do not persist them or the bytes. Show Google Maps attribution and every returned author attribution.

## Test plan
Unit tests cover supported URL forms, short-link unresolved behavior, host/scheme rejection, malformed coordinates, provider field masks, API-key header handling, attribution and quota gating. MySQL integration tests must cover session isolation, CSRF rejection, rate limits, ownership checks, expiry/cleanup, query parameterization, and concurrent quota reservations. Browser QA should cover desktop/mobile, keyboard navigation, empty/error/success/loading states, and no horizontal overflow. Live Google API tests require a user-provided, billing-enabled key and explicit approval; tests not run are reported as pending.
