# Google Places API — implementation notes

Checked against official Google documentation on 2026-12-02. This note is a product/engineering reference, not legal advice; confirm terms and prices again before public launch.

## What the official photo service supports

Places Photo (New) serves photos from the Places database. Photo resource names are obtained from Place Details, Nearby Search, or Text Search. Place Photos can return an image or, with `skipHttpRedirect=true`, a JSON object containing a `photoUri`. A photo request needs a resource name and a maximum width or height from 1 to 4,800 px. Google warns that loading all photos for a place simultaneously can result in HTTP 429 and recommends on-demand loading. Places API requests require a response field mask. Placefolio deliberately requests only `id,photos`, and only when the submitted URL already yields a valid Place ID. This is the Place Photos field, not a guarantee that every image a customer attached to a review in Maps will be returned. [1] [2]

## Attribution, storage, and downloads

The app must display Google Maps attribution for Places content shown outside a Google Map and must display author attributions when returned. Google permits the text “Google Maps” where interface space does not support its logo. The text must keep its spelling and capitalization, remain on one line, use a sans-serif font at 12–16sp, and remain legible. Photo author attribution should use all available resources; in thumbnail galleries it can be omitted only when a larger version with full attribution is available. Placefolio displays the author name, profile link, and avatar when supplied. [3] [7]

The Places policy prohibits scraping, exporting, pre-fetching, indexing, storing, or redistributing Google Maps content except where specifically permitted. Placefolio therefore uses only the official API, does not persist photo URIs or bytes, and does not offer Google photo downloads. API output may not contain every photo visible in Maps. Place IDs are exempt from caching restrictions, but image/photo content is not treated as an exempt identifier. [3] [7]

## API key, billing, and local guardrails

Places API requests require an API key or OAuth token and an enabled billing account. The key stays in the server environment and should be restricted to Places API and the deployment IP. Visitors do not sign into Google on Placefolio. The operator needs a Google Cloud account/project to create and manage the key and billing. [1] [6]

On the global pricing list checked 2026-12-02, Place Details' `photos` field is categorized under the Enterprise + Atmosphere SKU: 1,000 monthly no-cost events, then US$25 per 1,000. Each successful Place Photos (New) request is separately billed under the Places API Place Details Photos SKU: 1,000 monthly no-cost events, then US$7 per 1,000. Placefolio requests one Place Details response with `photos` and then one media request per photo it displays, so both SKUs may apply. Monthly free usage and volume tiers aggregate across projects linked to the same billing account; another project can consume the allowance. Billing must be enabled even if expected usage remains within the no-cost caps. Placefolio's local request counter conservatively reserves a unit before every Details and photo media call, including calls that later fail; it is not a billing meter and cannot guarantee a zero bill. Configure Cloud quotas and budgets separately. The app defaults to API disabled and a cap of zero. [4] [5] [6] [8]

## Creating and restricting an API key

To use Places API (New), create or select a Google Cloud project, link an active billing account, and enable Places API (New). Create the key under Google Maps Platform > Keys & Credentials, restrict its allowed API to Places API (New), and for a server-side app also restrict allowed source IPs to the server's public IP/CIDR. Keep the key in the server-side `.env` file and out of source control. [9] [10]

## References

[1]: https://developers.google.com/maps/documentation/places/web-service/place-photos "Place Photos New"
[2]: https://developers.google.com/maps/documentation/places/web-service/place-details "Place Details New"
[3]: https://developers.google.com/maps/documentation/places/web-service/policies "Policies and attributions for Places API"
[4]: https://developers.google.com/maps/billing-and-pricing/sku-details/places "Places API SKU details"
[5]: https://developers.google.com/maps/billing-and-pricing/pricing "Google Maps Platform global pricing list"
[6]: https://developers.google.com/maps/documentation/places/web-service/usage-and-billing "Places API usage and billing"
[7]: https://cloud.google.com/maps-platform/terms/maps-service-terms "Google Maps Platform service-specific terms"
[8]: https://developers.google.com/maps/documentation/places/web-service/data-fields "Places API data fields and SKU categories"
[9]: https://developers.google.com/maps/documentation/places/web-service/get-api-key "Set up Places API New and create an API key"
[10]: https://developers.google.com/maps/api-security-best-practices "Google Maps Platform API security best practices"
