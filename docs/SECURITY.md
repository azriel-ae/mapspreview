# Security plan

- Use PHP strict session mode, HttpOnly/SameSite cookies, Secure cookies under HTTPS, and regenerate session IDs.
- Use random anonymous session IDs; store only a hash in MySQL. Do not authorize with public sequential IDs.
- Require CSRF token verification on state-changing POSTs; escape all output with `htmlspecialchars`.
- Use PDO prepared statements and least-privilege database credentials.
- Accept only `https` Maps hosts from an explicit allowlist. Do not fetch submitted URLs, resolve DNS, follow redirects, or accept arbitrary image URLs in the resolver. This avoids SSRF rather than attempting to sanitize fetched destinations.
- Apply database-backed per-session request limits; fail closed when configured limits or DB state cannot be checked.
- Validate media MIME/size and scope every asset access through the owning project/workspace before future downloads are implemented.
- Send security headers and generic errors in production. Keep secrets in environment variables and outside the document root.

## Test plan
Unit tests cover supported URL forms, short-link unresolved behavior, host/scheme rejection, malformed coordinates, and safe presentation escaping. Integration tests (requiring MySQL) must cover session isolation, CSRF rejection, rate limits, ownership checks, expiry/cleanup, query parameterization, and provider permission gates. Browser QA should cover desktop/mobile, keyboard navigation, empty/error/success/loading states, and no horizontal overflow. Tests not run are reported as pending.
