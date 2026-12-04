# Architecture and UI specification

Placefolio is a PHP 8.3+ modular monolith using a front controller, native PHP views, PDO/MySQL, and vanilla JavaScript. The location resolver validates supported Google Maps URL hosts and parses information embedded in the URL without opening or following the submitted link. There are no automatic photo providers and no Google Places, Wikimedia, or Gemini photo API calls.

A visitor creates a temporary project from a Maps link. The listing opens only when the visitor clicks the external Maps link. The gallery accepts manually selected JPG, PNG, or WebP images after a rights-confirmation checkbox. The server validates file bytes, MIME type, dimensions, and size; stores files under `storage/manual-photos/`, outside the document root; and saves metadata in MySQL. Files can be displayed, downloaded, and deleted only through routes that validate the anonymous owner session and CSRF token where state changes.

## UX direction

Keep the editorial layout with warm off-white canvas (#F7F7F3), white surface, deep slate-teal primary (#263D4B), muted sage (#79918C), and sand accent (#D5BFA0). The landing page contains a single Maps URL form and clearly says Placefolio does not retrieve Maps photos. Each gallery includes the external Maps listing link, an upload form, ownership confirmation, upload status, an empty state, and a responsive local-photo grid with download and delete actions. Focus states, semantic labels, reduced-motion support, and readable error messages are required.

## Data ownership and retention

A cryptographically random PHP session ID is represented in MySQL only by a SHA-256 hash. Every gallery and photo access is scoped to that session. A project and its uploaded photo metadata expire with the temporary workspace; the cleanup command removes corresponding private files after expiry. The schema contains cleanup-oriented indexes, but scheduled deletion is not operational until the host configures and verifies the cleanup job. Users must download files to their own device for longer-term retention.
