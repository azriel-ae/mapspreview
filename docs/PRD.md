# Placefolio — Product Requirements (initial scope)

## Goal
Let a visitor submit a Google Maps link, resolve only information embedded in that link, and view photos from explicitly authorized sources. No login is required. No scraping or automatic redistribution of Google Maps content is allowed.

## User flow
1. Open the single-page landing view and paste a Maps link.
2. Validate its scheme and Google Maps host; parse visible coordinates, Place ID, and query text without network access.
3. Create a temporary anonymous project when a MySQL-backed session is available.
4. When coordinates are present, search Wikimedia Commons for nearby geotagged files; show provider-backed media only when source, creator, and rights metadata are available. Otherwise show a clear empty state.
5. When the source records an explicit eligible permission, link to its original file page and options; never offer a Google photo download.

## MVP boundaries
Placefolio never scrapes the Maps website, follows short links, or bypasses a login, CAPTCHA, or rate limit. The default Wikimedia Commons provider uses a fixed geosearch API call only when coordinates are available, restricts radius/results, checks creator/source/license metadata, and links reuse/download options to the Commons file page. Commons photos are not Google review photos and may be sparse or only geographically nearby. The optional Google Places API provider uses only official API endpoints and remains disabled by default. It requests photos only when a Place ID is available, returns a small on-demand set, displays Google Maps and author attribution, and never stores or downloads the photo bytes. Returned photos are not guaranteed to match every image visible in Google Maps. Enabling the provider requires an API key and an active Google Cloud billing account; a local per-month request limit is mandatory but cannot see usage from other projects on the same billing account. No Google request is sent until the operator explicitly enables the provider and sets a positive cap.

Short links are recognized but never fetched/expanded. No user login, Google sign-in, ZIP, bulk photo download, or paid API request is enabled by default. A cleanup CLI is available and requires host scheduling before automatic cleanup is active.

## Acceptance
- Full Maps links with coordinates, Place IDs and search queries are parsed.
- Non-Google URLs and unsafe schemes are rejected.
- Short links produce an honest unresolved result without an outbound request.
- No image is fabricated and no source-page download/reuse option is offered without recognized permission metadata.
- Session records expire after seven days and ownership checks scope project access.
- Landing, loading, validation error and empty-gallery states are usable on desktop and mobile.
- Commons searches require parsed coordinates, display source/license/creator/distance, and leave Google Places disabled by default.
