# Changelog

## 1.1.4 — 2026-12-18
- Max attempts field now uses the native NcInputField markup (floating label, full width) like "Limit downloads"

## 1.1.3 — 2026-12-18
- Match native NcCheckboxRadioSwitch typography exactly: font-family inherit, font-weight var(--font-weight-element) = 500 on the main label, 400 on description/input

## 1.1.2 — 2026-12-18
- Native Nextcloud look for the Share Guard controls (NcCheckbox-style box, aligned typography, indented max attempts field)
- Localized labels (EN/FR)

## 1.1.1 — 2026-12-18
- Fix: custom element name is now a valid custom element tag (`oca_share-guard-entry`), so the sidebar section actually appears
- Robust share type check
- Rich App Store presentation (Markdown description)

## 1.1.0 — 2026-12-18
- Configurable max attempts before removal (per share, default 10)
- UI: number field next to the checkbox
- Schema: new `max_attempts` column (migration)

## 1.0.0 — 2026-12-17
- Initial release: auto-remove link share after more than 10 failed password attempts
