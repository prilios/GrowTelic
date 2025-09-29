# GrowTelic Tiles Suite

This repository ships a WordPress plugin and starter theme that together deliver the GrowTelic hospitality micro-app described in the specification. It provides multi-tenant tiles, QR generation, a weather proxy, and granular editor permissions without relying on page builders.

## Contents

```
wp-content/
├── plugins/
│   └── growtelic-tiles/
│       ├── growtelic-tiles.php
│       ├── includes/
│       │   ├── class-phpqrcode.php
│       │   └── class-template-tags.php
│       ├── templates/
│       │   └── public-tiles.php
│       └── acf-json/
│           └── group_growtelic_property.json
└── themes/
    └── growtelic-tiles/
        ├── style.css
        ├── functions.php
        └── go-property.php
```

## Installation

1. Copy the `wp-content` directory into your WordPress project (or cherry-pick the plugin/theme folders).
2. Activate the **GrowTelic Tiles** plugin from the admin Plugins screen.
3. Activate the **GrowTelic Tiles Theme** or incorporate `go-property.php` into your existing theme. The plugin automatically prefers the theme template when it exists.
4. Visit **Settings → Permalinks** and re-save to register the `/go/{slug}` and `/qr/{slug}.png` rewrites.
5. Import the bundled ACF field group if ACF is configured to load JSON automatically (recommended). Alternatively, import `group_growtelic_property.json` manually from **Custom Fields → Tools**.
6. Create WordPress users with the **Property Editor** role and assign them to properties inside the “Permissions” tab of the property edit screen.

## Custom Post Type & Fields

The plugin registers a `property` custom post type. All property-specific content is stored in Advanced Custom Fields:

- **Branding:** `brand_name`, `brand_logo`, `brand_primary_color`.
- **Basics:** `checkin_time`, `checkout_time`, Wi-Fi credentials, breakfast hours/menu.
- **Links:** `policies_url`, `menu_pdf_url`, `breakfast_menu_pdf_url`.
- **Map & Weather:** `lat`, `lng`, `map_zoom`, optional `poi_json_url`, `weather_city`.
- **Contact:** phone, WhatsApp, email, address.
- **Tiles:** Repeater with enable/order fields, bilingual titles/bodies, and type-specific payloads.
- **FAQ / Upsells:** Optional repeaters for structured content.
- **Permissions:** `property_editor_user` to lock editing rights to a single user.

Properties publish instantly to `/go/{propertySlug}`. QR codes are available at `/qr/{propertySlug}.png` and the REST endpoint at `/wp-json/growtelic/v1/property/{slug}`.

## Public Template Highlights

- Server-rendered HTML+CSS under 10 KB critical CSS, with brand colour theming via CSS custom properties.
- Language detection with EL/EN fallback and manual toggle, persisted in cookies.
- Leaflet map (lazy-loaded) and Open-Meteo weather proxy cached for three hours.
- Tiles are ordered/enabled from ACF, support manual text overrides, and contain type-specific elements.
- Downloadable QR shortcut links the current `/go/{slug}` URL.

## Permissions Model

- **Property Editor** role limits access to the assigned property via meta mapping and capability filtering.
- Administrators retain full CRUD privileges for all properties.
- REST endpoints are public read-only; editing is strictly through authenticated WordPress admin.

## Weather Proxy

`/wp-json/growtelic/v1/weather/{slug}` calls Open-Meteo via `wp_remote_get` and caches responses in a transient for three hours to respect API limits.

## QR Generation

Server-side PNG rendering uses Endroid QR Code if installed, otherwise falls back to a lightweight GD-based generator bundled in `class-phpqrcode.php`.

## Optional Enhancements

- Add a PWA helper plugin (e.g., SuperPWA) to prompt “Add to Home Screen”.
- Configure Cloudflare or server caching for `/go/*` URLs for additional performance gains.

## Development Notes

- No JavaScript frameworks are bundled; only Leaflet is loaded when the Map tile is enabled.
- The plugin exposes helper classes in `GrowTelic_Template_Tags` to simplify theme overrides.

Enjoy building delightful guest experiences! 💚
