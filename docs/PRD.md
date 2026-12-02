# Placefolio — Product Requirements (initial scope)

## Goal
Let a visitor submit a Google Maps link, resolve only information embedded in that link, and view photos from explicitly authorized sources. No login is required. No scraping or automatic redistribution of Google Maps content is allowed.

## User flow
1. Open the single-page landing view and paste a Maps link.
2. Validate its scheme and Google Maps host; parse visible coordinates, Place ID, and query text without network access.
3. Create a temporary anonymous project when a MySQL-backed session is available.
4. Show provider-backed media only when an enabled source can return attribution and rights metadata. Otherwise show a clear empty state.
5. Enable an individual download only when provider metadata records an explicit eligible permission.

## MVP boundaries
The first milestone provides URL parsing, validation, session/workspace/project persistence, the empty gallery state, schema and security scaffolding. Google Maps photo retrieval is deliberately not implemented: there is no supplied Google API key or separate licensed source, and public visibility is not permission to download. Short links are recognized but never fetched/expanded. No ZIP, login, user accounts, billing, paid services, or background worker are enabled.

## Acceptance
- Full Maps links with coordinates, Place IDs and search queries are parsed.
- Non-Google URLs and unsafe schemes are rejected.
- Short links produce an honest unresolved result without an outbound request.
- No image is fabricated and no download is offered without permission.
- Session records expire after seven days and ownership checks scope project access.
- Landing, loading, validation error and empty-gallery states are usable on desktop and mobile.
