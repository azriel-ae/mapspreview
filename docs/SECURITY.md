# Security plan

- Use PHP strict session mode, HttpOnly/SameSite cookies, Secure cookies under HTTPS, and regenerate session IDs.
- Use random anonymous session IDs; store only a hash in MySQL. Do not authorize with public sequential IDs.
- Require CSRF token verification on state-changing POSTs; escape all output with `htmlspecialchars`.
- Use PDO prepared statements and least-privilege database credentials.
- Accept only HTTPS Google Maps hosts from an explicit allowlist. Parse URL text only; do not fetch submitted URLs, resolve DNS, follow redirects, or accept arbitrary image URLs. This avoids SSRF rather than attempting to sanitize fetched destinations.
- Do not make Google Places, Wikimedia, or Gemini photo API requests. Do not scrape, proxy, or download Google Maps images.
- Require an explicit rights confirmation before storing any manually uploaded image. The confirmation is not a substitute for verifying ownership or permission.
- Validate uploaded files by actual `fileinfo` MIME and image signature, not the client filename or browser MIME header. Accept only JPEG, PNG, and WebP; enforce byte and pixel limits; reject SVG and active content.
- Store uploads outside the public document root under `storage/manual-photos/`, with random server-generated names and restrictive permissions. Never build a filesystem path from the submitted original filename.
- Require the owning session to view, download, and delete each manual photo. Rate-limit upload/delete endpoints and enforce per-gallery count and byte quotas.
- Delete expired project rows and private photo files together in the scheduled cleanup job; log failures without exposing filesystem paths to visitors.
- Send security headers and generic server errors in production. Keep `.env`, application code, database files, and uploaded photos outside the document root.

## Test plan

Unit tests cover supported URL forms, short-link non-expansion, host/scheme rejection, malformed coordinates, valid/invalid image signatures, safe original filenames, storage-key traversal rejection, upload limits, and schema bootstrap safety. MySQL integration tests cover session isolation, manual-photo persistence, owner-only reads, rate limits, expiry cleanup, and private-file deletion. Browser QA should cover desktop/mobile, keyboard navigation, empty/error/success states, upload validation, session denial, download/delete, and no horizontal overflow. No live external photo API checks are part of this product mode.
