# Changelog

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
