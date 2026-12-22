# Changelog

## 1.2.5

- Fixed: at Larger and Largest text sizes, an image the theme holds to a small size (such as an icon beside a heading) could stretch to fill its container. The theme's own limit now wins.

## 1.2.4

- The panel font is picked from the fonts the site's homepage loads (read in a hidden frame on the settings screen), labeled with where the site uses them; Other takes a typed font list. The preview uses the real font.
- Typed fonts are checked as you type: a font the site doesn't load or that can't be found gets a warning naming what visitors will see instead.
- Safety net: a saved font list that doesn't end in a generic family gets the device font after it, so a typo never falls back to the browser's default serif.
- Light gray boxes behind the settings preview stand in for page content.

## 1.2.3

- The settings preview and header use the same icon as the front-end button.
- A site can upload its own button icon (Look > Button icon): SVG only, one color, 50 KB or less. Only its shapes are kept, every color becomes the button's color, and nothing goes to the Media Library. "Use the built-in icon" switches back.

## 1.2.2

- The repository is public, so updates need no token. A token is now optional (it only raises GitHub's limit on checks, for servers that host many sites), and the Plugins-page reminder is gone.
- Licensed GPL-2.0-or-later.

## 1.2.1

- A redesigned settings screen: cards for each section, on/off switches for the panel settings, and a live preview of the panel that updates as you pick colors, the font and the corner.
- The contrast check runs as you pick colors and shows as one pass/fail tag; the full table opens when a pair fails.
- Fitting the theme is folded away, with a summary of what it picked (for example "Automatic · Salient + LearnDash").
- The Updates section shows the token's status at a glance and the repository's address.
- Save stays in view at the bottom of the screen, with an "Unsaved changes" note.

## 1.2.0

- Its own repository, with updates from private GitHub releases (Plugin Update Checker 5.6). Each site adds a read-only GitHub token under Settings > Accessibility Options > Updates, with step-by-step instructions there.
- New settings: colors (with a WCAG contrast check for every pair the panel uses), panel font, bottom-right or bottom-left corner, and the content that Text Size enlarges and Read Aloud reads (picked automatically for Salient, LearnDash and other themes).
- Works on any theme: no site-specific selectors left in the styles or scripts.
- The button moves up above anything fixed or stuck in its corner (sticky bottom bars, Back to Top buttons, the reCAPTCHA badge, chat widgets), not just the reCAPTCHA badge.
- Visitors' saved choices move to the storage name `cltv-accessibility-options` on their first visit.
- Installs upgraded from 1.1.x keep the colors and font they had.

## 1.1.1

- The button moves up above Google's reCAPTCHA badge when a page shows one.

## 1.1.0

- Text Size switches the theme to its narrower layouts (breakpoints scaled by the zoom), corrects window units (`vw`/`vh`) inside the zoomed content, and caps images and figures to their column.

## 1.0.0

- First version.
