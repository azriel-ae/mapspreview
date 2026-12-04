# Photo sourcing decision

Placefolio's current photo mode is manual upload only. The app stores a Maps link as location context and lets a user upload an image file from their device after confirming they have permission to save it. It does not call Google Places, Wikimedia, Openverse, Mapillary, or Gemini to fetch images.

## Why automatic Google Maps retrieval is not included

Placefolio does not automate the Google Maps preview, extract hidden image URLs, copy images, or use a Google account session to download customer photos. Google Maps content is subject to Google Maps Platform terms and technical restrictions; scraping and storing images is not an appropriate substitute for the official Places API. The official API also requires billing and does not guarantee that every review photo shown in Maps is available. See [Google Places API policies](https://developers.google.com/maps/documentation/places/web-service/policies) and [Google Maps Platform terms](https://cloud.google.com/maps-platform/terms).

## Current workflow and limits

1. Paste a supported Maps URL; the server parses only the URL text and does not visit the listing.
2. Click the external Maps link to review the listing in your browser.
3. Upload only local JPG, PNG, or WebP files that you are permitted to store. Placefolio does not validate ownership or grant reuse rights.
4. View, download, or delete your manually uploaded copy in the browser session that created the gallery.

Uploads are limited to 8 MB per file, 24 megapixels, 30 photos, and 100 MB per gallery. Files stay outside the public web root and are subject to temporary project cleanup after up to seven days. Download them to your own device if they must be retained longer. This workflow does not copy photos directly from Google Maps.
