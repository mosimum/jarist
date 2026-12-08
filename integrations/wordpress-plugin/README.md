# Jarist Connector (WordPress)

Secure bridge between Jarist and a WordPress site.

## Install

1. Zip the `integrations/wordpress-plugin` folder or copy it to `wp-content/plugins/jarist-connector/`.
2. Activate **Jarist Connector** in WordPress.
3. In Jarist: **Settings → اتصال وردپرس → ساخت/چرخش کلید** for the site.
4. Copy the **Secret** into WordPress: **Settings → Jarist Connector**.
5. Verify: `https://your-site.com/wp-json/jarist/v1/ping`.

## What it can change (only with a valid HMAC signature)

- Post title
- Meta description (Rank Math, Yoast, AIOSEO)
- Canonical URL
- Robots (index/noindex)
- Image alt attributes
- First H1

## Security

- Every request is signed with HMAC-SHA256 over the raw JSON body using the connector secret.
- The secret is stored only in `wp_options` and on the Jarist server (encrypted).
- Rotating the key in Jarist invalidates the previous secret immediately.
- The plugin exposes no read access to private content.

## Endpoints

- `GET /wp-json/jarist/v1/ping` — health/site info.
- `POST /wp-json/jarist/v1/update` — apply approved changes.
