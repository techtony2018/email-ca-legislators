# ERFA CA Legislators Email Tool + Open Letter Sign-On

Adapted from the ACA-7 email tool (`email-legislators` repo). This version emails the
user's **own California Assembly member and State Senator**, matched from their address,
in support of the CA Anti-Crime Open Letter. It also provides an organization
**sign-on form** and **signatory list** for the open letter page.

## Deliverables

1) **Standalone web app** (local dev/testing) — `standalone/`
2) **WordPress plugin** (deployed on erfapac.com) — `wp-plugin/erfa-ca-legislators-email/`

Production is the WordPress plugin. The ACA-7 plugin (`wp-plugin/erfa-aca7-email/`)
is kept in this repo for reference only; it is not part of this tool.

## Shortcodes

- `[ca_legislators_email_tool]` — address lookup + email composer
  (To: user's Assembly member + Senator; send via mail app / Gmail / Outlook / Yahoo)
- `[open_letter_signon_form]` — organization sign-on form
  (org name, contact name/title/email, city, website; submissions are **pending**
  until approved in WP Admin → Open Letter Sign-Ons; contact emails are never published)
- `[open_letter_signatories]` — approved signatory list (organization — city)

## How matching works

1. Full street address → Assembly/Senate district via the U.S. Census Geocoder
   (State Legislative District Lower/Upper). On erfapac.com this goes through
   the plugin's own `POST /wp-json/erfa/v1/geocode` endpoint (server-side, no
   third-party proxy, address not stored); standalone calls Census via JSONP.
2. Fallback only if the address match fails: ZIP code → district (official SDMG
   zip directories, highest-percent district per ZIP), shown with a warning to
   verify at findyourrep.legislature.ca.gov — a ZIP can span several districts
   (e.g. 95126 covers AD25 and AD26).
3. Manual select dropdowns

Data files (`standalone/data/`, synced into plugin assets):

- `80assembly.json` — 80 Assembly members (2027–28 session; names/districts checked
  against assembly.ca.gov 2026-12-17; AD32 vacant at that date)
- `40senators.json` — 40 Senators (roster checked against senate.ca.gov 2026-12-17)
- `AssemblyZipMap.json` / `SenateZipMap.json` — ZIP → district
  (Senate Office of Demographics 2025 zip directories)

Refresh member data after each election / vacancy change.

## Run standalone locally

```bash
cd standalone
node server.js   # or any static server
```

## Sync standalone → WordPress plugin assets

```bash
./scripts/sync-standalone-to-wp-plugin.sh
```

## Versioning

Plugin version lives in `wp-plugin/erfa-ca-legislators-email/erfa-ca-legislators-email.php`
(header `Version:` + `ERFA_CA_LEGISLATORS_VERSION`), mirrored in `version.txt`.

## Deploy to WordPress

Zip the folder `wp-plugin/erfa-ca-legislators-email/` and upload in WP Admin:
**Plugins → Add New → Upload Plugin** (choose "Replace current with uploaded" on update),
then activate.
