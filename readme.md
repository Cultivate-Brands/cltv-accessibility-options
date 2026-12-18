# Cltv Accessibility Options

A round button at the bottom right of every front-end page that opens a panel of display preferences and Read Aloud. Adapted from the Glover theme's Accessibility Options feature, restyled for Slant (Lexend, plum, coral, teal).

**This is an extra, not a fix.** The site must meet WCAG 2.1 AA with the plugin switched off. See `docs/domains/accessibility.md` in the repository.

## Sharing the corner

The button moves up to sit above anything else fixed in the bottom-right corner: Salient's Back to Top button, and Google's reCAPTCHA v3 badge when a page shows one (measured after Google's script adds it; the badge is never hidden or moved, as Google's terms require it to stay visible). On pages without them the button stays in the corner.

## Turning it on and off

- **Off completely:** deactivate the plugin. Nothing from it reaches any page.
- **Settings > Accessibility Options** (administrators only):
  - **Show to:** *Administrators only (preview)* or *Everyone*. A first activation saves *Administrators only*, so it can sit on a site without visitors seeing it.
  - **Panel settings:** a switch per setting. A setting switched off is removed from the panel and visitors who had it on get the default (their saved choice stays in their browser in case it comes back). With every setting off, nothing shows.
  - **Accessibility statement page:** optional; adds an "About Accessibility on This Site" link to the panel.

Settings are one option, `cltv_accessibility_options`, in the database, so they are set per environment.

## The settings

| Setting | How it works on Slant |
|---|---|
| Read Aloud | Browser speech (Web Speech API): Read This Page, Pause/Resume, Stop, Reading Speed (0.8, 1, 1.25) and Click to Read (click a block or select text). Reads the lesson/topic/quiz content (`.course-content-right`), else the page's `.main-content`, else `#ajax-content-wrap`, plus the page's `<h1>` if it is outside that. Skips the header, menus, `[aria-hidden]` and screen-reader-only text. Spoken a sentence at a time (Chrome cuts off long utterances); the current block gets a plum and yellow ring. A small player stays at the bottom right while reading. Hidden when the browser has no speech support. |
| Text Size | `zoom` 1.25 or 1.5 on `#ajax-content-wrap` (Salient sizes text in px, so the root font size can't scale it). The header, menus and panel keep their size. Every width breakpoint in the site's stylesheets is multiplied by the zoom, so the theme's tablet and phone layouts take over sooner, as with browser zoom: at Largest, "below 1000px" applies below 1500px. The header follows, switching to the mobile menu sooner (wanted for large text). Window units are corrected too: zoom would make `100vw` full-width rows 1.5 times the window, so the site's `vw`/`vh` values read `--cltv-a11y-vw`/`--cltv-a11y-vh` (1vw or 1vh divided by the zoom inside `#ajax-content-wrap`). Images and figures are capped to their column. Done by the `<head>` script before the page paints, put back at Default; the panel's own stylesheet and stylesheets from other domains are left alone, and theme scripts that read the window width themselves don't shift. |
| Wider Text Spacing | Line height 1.7, letter spacing 0.04em, word spacing 0.08em, paragraph gap 1.4em. |
| Easy-to-Read Font | Atkinson Hyperlegible, self-hosted in `assets/fonts/` (SIL Open Font License, `OFL.txt`). Downloaded only when a visitor turns it on. Icon fonts keep their face. |
| High Contrast | Script-driven (Slant has no color tokens). Pale grey backgrounds become white; text becomes black on light backgrounds (links dark plum `#3a0c33`, underlined) and white on dark ones; mid-tone fills behind text (coral buttons, teal banners) are darkened, keeping their hue, until white text reaches 4.5:1. Text over photos is left alone. Form fields get 2px black borders. |
| Color Blindness Mode | Script-driven. Every green on the page (text, backgrounds, borders, SVG fills) becomes a blue of the same luminance, so every contrast ratio is unchanged. |
| Highlight Links and Focus | Yellow `#ffe27a` behind dark plum text on every text link in the content; buttons, CTA links, image links and LearnDash rows keep their look. Focus rings thicken to 5px. |

The two script-driven modes override inline with `!important` (to beat the theme's own `!important` colors) and keep every original inline value, so switching a mode off restores the page exactly. They run again after the child theme's idle-time color script (`markCoralButtons()` and friends in `js/script.js`) and on content added later (quiz results, dialogs, WooCommerce fragments).

## Storage and privacy

Choices are saved in the visitor's browser only, in `localStorage` under `slant-accessibility-options`, holding only the settings that differ from the default (for example `{"size":"150","rate":"1.25"}`). No cookie, nothing sent to the server or anyone else. An inline script in `<head>` (`wp_head`, priority 1) applies them as `data-a11y-*` attributes on `<html>` before the page draws, so there is no flash of the default look. Page caching is unaffected for the display settings; with **Administrators only**, the panel is printed only for logged-in administrators.

## Files

| File | Role |
|---|---|
| `cltv-accessibility-options.php` | Plugin header and loader. |
| `includes/settings.php` | Settings page and helpers (`cltv_a11y_options_settings()`, `cltv_a11y_options_enabled()`). |
| `includes/render.php` | Font faces and first-paint script in `<head>`, asset enqueues (priority 200, after the theme), panel markup on `wp_footer` (priority 5). |
| `assets/css/accessibility-options.css` | Launcher, panel, player and the reading ring. Sized in px and printed outside `#ajax-content-wrap`, so Text Size never resizes it. |
| `assets/css/accessibility-modes.css` | The display settings. |
| `assets/js/accessibility-options.js` | Panel behavior, saving, announcements, and the High Contrast / Color Blindness color passes. |
| `assets/js/read-aloud.js` | Read Aloud. |

## Not included

Reading-ruler, cursor, magnifier and "profile" presets; any "screen reader mode" or automatic markup fixes; voice choice in the panel (it uses the device's default voice for the page language); syncing choices across devices.
