[简体中文](README.md) · [繁體中文](README.zh-TW.md) · [日本語](README.ja.md) · [English](README.en.md)

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="https://raw.githubusercontent.com/DazaiYuki/SnowLight/main/docs/brand/snowlight-brand-dark.svg">
  <source media="(prefers-color-scheme: light)" srcset="https://raw.githubusercontent.com/DazaiYuki/SnowLight/main/docs/brand/snowlight-brand-light.svg">
  <img alt="SnowLight · YukiRa (ユキラ) — WordPress theme" src="https://raw.githubusercontent.com/DazaiYuki/SnowLight/main/docs/brand/snowlight-brand-light.svg" width="100%">
</picture>

SnowLight is a modern WordPress theme for personal blogs and portfolios, built with a performance-first design and actively maintained security. Soft snow-blue accents, frosted glass, and airy reading layouts keep the look calm, while appearance, analytics, and AI features stay opt-in.

Neon and Astra 6.3 assisted development; the author is responsible for design, testing, and maintenance.

![SnowLight theme preview](docs/brand/site-preview.en.webp)

[View full-size preview](docs/brand/site-preview.en.webp) · [Promotional cover](docs/brand/snowlight-cover.webp) · [Full-screen cover preview](docs/brand/fullscreen-preview.en.webp) · [Mobile full-screen preview](docs/brand/fullscreen-mobile.webp)

> **1.3.3** · Stable release

Login settings let you keep the native WordPress screen or use your site logo and cover. Passkeys are optional and off by default. On a single HTTPS site, enable them in SnowLight, then add a key in your profile. By default, enter your username or email first. You can also allow users to choose a passkey directly on their device. Login and comment checks are separate and off by default. Password sign-in remains available. If another plugin handles authentication, keep that plugin in charge. Settings backups never include credentials.

Pinch or drag to explore an image, or use the keyboard to move through a gallery. Hide the author card under Reading. Comment checks are off by default. Choose a one-click check, a short sum or Cloudflare Turnstile under Comments. Administrators can export settings under Backup and restore. Restoring requires the same site address, WordPress security keys and media library. The backup excludes service secrets.

## Features

- **Flexible hero design**: A cinematic cover can fill the screen or leave about 40% for the page below. Share its image with the background and optionally add soft light, dimming, fine dots, horizontal scanlines, a square grid, diagonal stripes or a vignette. The editorial split layout supports its own optional background color with automatic text and button contrast.
- **Soft colour palettes**: Snow blue, forest green, misty sakura, dusk violet, warm apricot and neutral gray, plus an optional customizable accent. All presets support light and dark modes; the original snow blue remains the default.
- **Layout & look**: Responsive floating capsule navigation, four homepage hero modes (classic, cinematic, editorial, carousel), optional Homepage Showcase card sections for portfolios or service directories (off by default with no extra assets loaded), light/dark themes, custom wallpapers, random Media Library galleries, separate desktop/mobile image sources, a synchronized full-screen hero and site background, and customizable footer icons and content.
- **Reading & comments**: Native posts, categories, archives, author pages, and links; numeric pagination and async load-more; auto TOC, image lightbox, and threaded comments with avatar and device-info toggles.
- **Avatars & optional static CDN**: Existing avatar plugins take priority; when none is active, users with upload permission can pick and square-crop a Media Library avatar on their profile without touching the original file. Native avatars follow WordPress and existing plugin settings. Optional jsDelivr (pinned to stable release tags) or custom HTTPS static CDN is off by default and serves only SHA-256-verified non-critical enhancement assets with SRI and same-origin fallback; core first-paint assets always stay local.
- **Native WordPress config**: Dedicated theme settings paired with WordPress native site identity, menus, and media library.
- **Optional stats**: Built-in deduplicated views (once per browser per post per day, optional dwell time, cumulative counts stored in WordPress post metadata), Google Analytics 4, or both (external analytics require visitor consent).
- **Optional AI features**: Cached async summaries and term annotations with shared provider settings (including custom OpenAI Chat-compatible endpoints) and an explicit API test that runs only against saved settings. Summaries and annotations have separate prompts and separate per-article generation modes, with batch management and manual editing; saves stay non-blocking, the glossary uses progressive enhancement at 6 items per page, visitors never contact the model directly, and API keys stay encrypted on the server or in `wp-config.php`.
- **Lightweight**: Route-aware prebuilt CSS/JS, system fonts, responsive images, and lazy loading. No external fonts or frontend framework required, and it runs smoothly even without a page-cache plugin; respects reduced-motion preferences.
- **Security & privacy**: Analytics and automatic AI generation are off by default. Admin actions check capabilities and nonces, and AI requests use a restricted, server-side HTTPS endpoint with maintained security boundaries. See the [testing and deployment notes](docs/usage.md).
- **UI languages**: Simplified Chinese, Traditional Chinese, English, and Japanese.

## Installation

Stable releases appear in WordPress Updates. GitHub update checks can be enabled or disabled under Appearance → SnowLight → Update Settings; WordPress manages installation and optional automatic updates.

1. Under **Assets** on the [latest release page](https://github.com/DazaiYuki/SnowLight/releases/latest), download the theme package `snowlight-php83-v*.zip`. Skip the `Source code (zip)` archive generated by GitHub. In WordPress, go to **Appearance → Themes → Add New → Upload Theme** and upload the package.
2. Activate SnowLight in **Appearance → Themes**.
3. Configure layout, footer content, and optional stats/AI in **Appearance → SnowLight**, using WordPress settings for menus, site identity, and media.

Requirements: WordPress 6.0+ and PHP 8.3+ (latest patched PHP 8.4 or 8.5 recommended). Full testing currently covers WordPress 7.2 and PHP 8.4 only.

Versions up to 1.3.2 may miss updates after the repository rename. Back up your site, check your PHP version, then upload the ZIP once as shown above and choose to replace the installed theme. Keep the `snowlight/` directory name.

Optional dev commands: `npm ci`, `npm run build`, `npm run check` (Node.js is not needed to deploy).

Full guide and compatibility notes: [docs/usage.md](docs/usage.md).

## License & Acknowledgments

GNU General Public License v2 or later ([GPL-2.0-or-later](LICENSE)).

Thanks to the Sakurairo contributors and community.
