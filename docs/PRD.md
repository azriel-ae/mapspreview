# Placefolio — Product Requirements

## Goal

Let a visitor organize a Google Maps place link and manually upload photos they have permission to store. No user account or Google sign-in is required. Placefolio does not scrape Maps or retrieve photos from any external photo API.

## User flow

1. Paste a supported HTTPS Google Maps link.
2. Validate its host and parse visible coordinates, Place ID, and query/place label from the URL without network access.
3. Create a temporary anonymous project when MySQL is configured.
4. Open the Google Maps listing only through an explicit user click.
5. Select a local JPG, PNG, or WebP file, confirm the right to store it, optionally add a caption, and add it to the project's private gallery.
6. View, download, or delete uploads from the same browser session.

## MVP boundaries

Placefolio never fetches submitted Maps URLs, expands short links, bypasses login or technical controls, or extracts Google-hosted images. It does not use Google Places, Wikimedia, or Gemini APIs to retrieve photos. Uploads are limited to 8 MB per file, 24 megapixels, 30 files, and 100 MB per gallery. Files are stored outside the public web root and served only after checking the owner session. Projects are temporary and may be cleaned up after up to seven days; users download photos to their device if they need a longer-lived copy.

## Acceptance

- Supported Maps links are parsed locally; unsafe schemes and hosts are rejected.
- Short links are recognized but not expanded or fetched.
- The app sends no photo requests to Google, Wikimedia, or Gemini.
- Upload requires CSRF and an explicit rights confirmation.
- Only JPEG, PNG, and WebP images with valid file signatures and bounded dimensions are accepted.
- Photo view, download, and delete routes require the owning anonymous session.
- Expired project cleanup removes photo metadata and corresponding private files.
- Landing, upload, validation-error, empty-gallery, and populated-gallery states work on desktop and mobile.
