# Cltv Accessibility Options

A round button in a bottom corner of every front-end page that opens a panel of display preferences and Read Aloud. One plugin for every Cultivate site that wants it: each site sets its own colors, font, corner and theme fit, and updates come from this repository.

**This is an extra, not a fix.** A site must meet WCAG 2.1 AA with the plugin switched off.

## Installing on a site

1. Download `cltv-accessibility-options.zip` from the latest [release](https://github.com/Cultivate-Brands/cltv-accessibility-options/releases) (not GitHub's "Source code" zip, whose folder name is wrong).
2. **Plugins > Add New > Upload Plugin**, then activate. It starts as **Administrators only**, so visitors see nothing yet.
3. **Settings > Accessibility Options:** set the colors and font to the site's brand, check the contrast checks, then switch **Show to** to **Everyone**.

## Settings (Settings > Accessibility Options)

Stored in the option `cltv_accessibility_options`, so they are set per environment.

The screen is a set of cards with a live preview of the panel; its own stylesheet and script (`assets/css/admin-settings.css`, `assets/js/admin-settings.js`) load on that screen only. Without the script it still works, and the contrast check shows the saved colors.

| Section | Setting | Notes |
|---|---|---|
| Visibility | Show to | *Administrators only (preview)* or *Everyone*. With Administrators only, signed-out visitors get nothing from the plugin (no script, no styles). |
| | Panel settings | A switch per panel setting. Switched off: removed from the panel, and visitors who had it on get the default (their saved choice stays in their browser). All off: nothing shows. |
| | Accessibility statement page | Optional "About Accessibility on This Site" link. |
| Look | Corner | Bottom right or bottom left. |
| | Colors | Main, dark, accent, selected background, highlight and focus ring. Printed as `--cltv-a11y-*` CSS variables after the panel stylesheet. A table checks every color pair the panel uses against WCAG (4.5:1 for text, 3:1 for the focus ring). |
| | Button icon | The built-in figure, or the site's own SVG (one color, 50 KB or less). An upload is cleaned before it's saved: only shapes and their geometry are kept (paths, circles, rects, lines, polygons, groups); scripts, links, styles, text and embedded images are dropped, and every fill and stroke color becomes `currentColor`, so it takes the button's color. It's stored in the settings, not the Media Library, and WordPress's block on SVG uploads stays in place. The front end and the settings preview draw it with the same function (`cltv_a11y_options_icon_svg()`). |
| | Panel font | Picked from the fonts the homepage loads: the settings screen opens the homepage in a hidden frame, reads its font faces (skipping icon fonts), which text uses each, and the `@font-face` rules or font-service stylesheets that load them, so the preview shows the real font. *Other* takes a typed CSS font list, checked as you type against the site's fonts and the fonts installed on that computer. *Device font* (blank) uses the visitor's interface font. A saved list that doesn't end in a generic family (`sans-serif`, `serif`…) gets the device font after it, so a typo never falls back to the browser's default serif. If the homepage can't be framed (a security header), the list says so and typing still works. |
| Fitting the theme | Content to enlarge | The one element Text Size zooms: all the content, not the header. Blank picks it: `#ajax-content-wrap` on Salient, else `main`. Filter: `cltv_a11y_options_content_selector`. |
| | Content to read aloud | Selectors in order; Read This Page reads the first found. Blank picks: `.course-content-right` with LearnDash, `#ajax-content-wrap .main-content` on Salient, then the content to enlarge. Filter: `cltv_a11y_options_read_selectors`. |
| Updates | Optional token | See *Updates* below. |

Installs upgraded from 1.1.x keep the colors and font 1.1.x had, so their look doesn't change. New installs start with neutral navy colors.

## The panel settings

| Setting | How it works |
|---|---|
| Read Aloud | Browser speech (Web Speech API): Read This Page, Pause/Resume, Stop, Reading Speed (0.8, 1, 1.25) and Click to Read (click a block or select text). Reads the first *content to read aloud* found, plus the page's `<h1>` if it is outside that. Skips menus, `[aria-hidden]` and screen-reader-only text. Spoken a sentence at a time (Chrome cuts off long utterances); the current block gets a two-tone ring (main color and highlight). Hidden when the browser has no speech support. |
| Text Size | `zoom` 1.25 or 1.5 on the *content to enlarge* (many themes size text in px, so the root font size can't scale it). The header, menus and panel keep their size. Every width breakpoint in the site's stylesheets is multiplied by the zoom, so the theme's tablet and phone layouts take over sooner, as with browser zoom: at Largest, "below 1000px" applies below 1500px, and the header switches to its mobile menu sooner. Window units are corrected too (zoom would make `100vw` rows 1.5 times the window): the site's `vw`/`vh` values read `--cltv-a11y-vw`/`--cltv-a11y-vh`, which divide by the zoom inside the content. Images and figures are capped to their column. Done by the `<head>` script before the page paints and put back at Default; the plugin's own styles and stylesheets from other domains are left alone, and theme scripts that read the window width themselves don't shift. |
| Wider Text Spacing | Line height 1.7, letter spacing 0.04em, word spacing 0.08em, paragraph gap 1.4em. |
| Easy-to-Read Font | Atkinson Hyperlegible, self-hosted in `assets/fonts/` (SIL Open Font License, `OFL.txt`). Downloaded only when a visitor turns it on. Icon fonts keep their face. |
| High Contrast | Script-driven, from each element's real colors. Pale grey backgrounds become white; text becomes black on light backgrounds (links in the dark color, underlined) and white on dark ones; mid-tone fills behind text are darkened, keeping their hue, until white text reaches 4.5:1. Text over photos is left alone. Form fields get 2px black borders. |
| Color Blindness Mode | Script-driven. Every green on the page (text, backgrounds, borders, SVG fills) becomes a blue of the same luminance, so every contrast ratio is unchanged. |
| Highlight Links and Focus | The highlight color behind dark-color text on every text link in the content; buttons, CTA links, image links and LearnDash rows keep their look. Focus rings thicken to 5px. |

The two script-driven modes override inline with `!important` (to beat themes' own `!important` colors) and keep every original inline value, so switching a mode off restores the page exactly. They run again on content added later (quiz results, dialogs, WooCommerce fragments) and after a theme's idle-time scripts.

## Sharing the corner

The button (and the panel and player above it) moves up to sit above anything fixed or stuck in its corner: a theme's sticky bottom bar, a Back to Top button (Salient's `#to-top`), Google's reCAPTCHA v3 badge (measured after Google's script adds it; never hidden or moved, as Google's terms require), a chat widget. It probes its own spot on load, after scrolling stops and on resize. Where nothing is there, it stays in the corner.

## Storage and privacy

Choices are saved in the visitor's browser only, in `localStorage` under `cltv-accessibility-options` (choices saved under 1.1.x's name are moved over on the first visit), holding only the settings that differ from the default (for example `{"size":"150","rate":"1.25"}`). No cookie, nothing sent to the server or anyone else. An inline script in `<head>` (`wp_head`, priority 1) applies them as `data-a11y-*` attributes on `<html>` before the page draws.

## Updates

The repository is public, so sites get updates with nothing to set up. A token is optional: GitHub allows 60 checks an hour per server without one, which only matters on a server hosting many sites (each checks about twice a day). To add one, make a fine-grained token with **Public repositories (read-only)** access and no permissions (steps under **Settings > Accessibility Options > Updates**). It is saved in its own option (`cltv_accessibility_options_github_token`, not autoloaded, never shown again), or define `CLTV_A11Y_OPTIONS_GITHUB_TOKEN` in wp-config.php to keep it out of the database.

Checks use [Plugin Update Checker](https://github.com/YahnisElsts/plugin-update-checker) 5.6 (MIT, `vendor/plugin-update-checker/`), from admin screens and WordPress's scheduled checks only, never on front-end pages. Updates appear on the Plugins page and Dashboard > Updates like any other plugin update.

## Releasing a new version

1. Make the change, test it, and add it to `CHANGELOG.md`.
2. Bump the version in **both** places in `cltv-accessibility-options.php`: the `Version:` header and `CLTV_A11Y_OPTIONS_VERSION`.
3. Commit and push to `main`, then tag and push the tag:
   ```bash
   git tag v1.2.1
   git push origin v1.2.1
   ```
4. The **Release** GitHub Action checks the tag matches the plugin version, builds `cltv-accessibility-options.zip` (without `.github` and other repo-only files), and publishes the GitHub release. Sites see the update within 12 hours, or at once from Dashboard > Updates > Check again.

## Files

| File | Role |
|---|---|
| `cltv-accessibility-options.php` | Plugin header, constants and loader. |
| `includes/settings.php` | Settings, defaults, the 1.1.x upgrade, the theme-fit and color helpers, contrast checks, and the settings screen. |
| `includes/render.php` | Font faces and the first-paint and breakpoint scripts in `<head>`, the color variables, the modes CSS fitted to the content area, asset enqueues (priority 200, after the theme), panel markup on `wp_footer` (priority 5). |
| `assets/css/admin-settings.css`, `assets/js/admin-settings.js` | The settings screen's layout, live preview, live contrast check and unsaved-changes note. |
| `includes/icon.php` | The button icon: the built-in figure, the SVG cleaner and the shared drawing function. |
| `includes/updates.php` | The update checker. |
| `assets/css/accessibility-options.css` | Launcher, panel, player and the reading ring, with the default colors. |
| `assets/css/accessibility-modes.css` | The display settings. `CLTV_A11Y_CONTENT` is replaced by the content area when printed. |
| `assets/js/accessibility-options.js` | Panel behavior, saving, announcements, the corner check, and the High Contrast / Color Blindness color passes. |
| `assets/js/read-aloud.js` | Read Aloud. |
| `vendor/plugin-update-checker/` | Plugin Update Checker 5.6. |
| `.github/workflows/release.yml` | Builds and publishes a release from a `v*` tag. |

## Not included

Reading-ruler, cursor, magnifier and "profile" presets; any "screen reader mode" or automatic markup fixes; voice choice in the panel (it uses the device's default voice for the page language); syncing choices across devices.

## License

GPL-2.0-or-later (`LICENSE`). Bundled: Plugin Update Checker (MIT) and Atkinson Hyperlegible (SIL Open Font License, `assets/fonts/atkinson-hyperlegible/OFL.txt`).
