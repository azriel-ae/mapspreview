# Architecture and UI specification

Placefolio is a small PHP 8.3+ modular monolith using a front controller, native PHP views, PDO/MySQL, and vanilla JavaScript. Controllers handle HTTP input/output; services validate and resolve Maps URLs and define media-provider contracts; repositories own prepared-statement persistence; middleware/support classes implement CSRF, sessions and rate limiting.

The resolver is intentionally offline: it allowlists Google Maps domains and parses known URL components but never follows redirects or fetches a submitted URL. The provider interface separates photo sources from application logic. Provider records must include attribution, original source reference, permission status, and download eligibility. Registry starts empty; the absence of a configured provider is presented as a normal, explanatory empty state.

## UX direction
Light editorial layout with warm off-white canvas (#F7F7F3), white surface, deep slate-teal primary (#263D4B), muted sage (#79918C) and sand accent (#D5BFA0). One prominent URL form, concise explanation of source limits, and restrained borders/spacing. Gallery grid and selection controls are reserved for real assets; the initial empty state explains why nothing is displayed. Mobile uses a full-width input and compact two-column layout when assets exist. Focus states, semantic labels, reduced-motion support and readable error messages are required.

## Data ownership
A cryptographically random PHP session ID is represented in the DB only by a SHA-256 hash. Each anonymous session owns exactly one temporary workspace; every project/media read must join through that workspace. TTL is seven days. The schema contains cleanup-oriented indexes, but scheduled deletion is not considered operational until a host cron/worker is configured and verified.
