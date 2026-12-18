# Share Guard

Nextcloud app that removes a **public link share** (the link only — the files stay on the server) when its password is brute-forced more than a configurable number of times.

## Screenshots

![01-sharing-sidebar.png](screenshots/01-sharing-sidebar.png)
![02-share-guard-enabled.png](screenshots/02-share-guard-enabled.png)
![03-share-guard-disabled.png](screenshots/03-share-guard-disabled.png)
![04-files-overview.png](screenshots/04-files-overview.png)

## Features

- Per-share checkbox in the sharing sidebar: *"Remove the share if the password is brute-forced"*
- Configurable maximum number of wrong password attempts (default **10**, range 1–1000)
- Counts failed password attempts on public link shares; counter resets after a successful login
- Deletion happens on attempt **max + 1**; data is never touched
- Works out of the box, disabled by default for existing shares

## Requirements

- Nextcloud 35

## Install

### From the App Store (once published)

Search for *Share Guard* in Apps, or:

```bash
occ app:install share_guard
```

### Manual

Download / clone this repository and copy the `share_guard` directory into your Nextcloud `custom_apps` folder:

```bash
cd /path/to/nextcloud/custom_apps
git clone https://github.com/Bl3aven/share_guard.git
docker exec -u www-data nextcloud php occ app:enable share_guard
```

## Usage

1. Open Files, share a file/folder with a public link and set a password.
2. In the share's sidebar, tick **"Remove the share if the password is brute-forced"**.
3. Optionally adjust **"Max attempts before removal"**.

When someone fails the share password more than the configured number of attempts, the link share is deleted; the file itself remains.

## How it works

- Listens to `OCA\Files_Sharing\Event\ShareLinkAccessedEvent` (step `auth`, error code `403` → increment; `200` → reset).
- Stores state in the `share_guard` table (`share_id`, `token`, `attempts`, `enabled`, `max_attempts`, `updated_at`).
- Deletes the share via `OCP\Share\IManager::deleteShare()` when `attempts > max_attempts` and the guard is enabled.
- Small API: `GET|POST /index.php/apps/share_guard/api/v1/<token>` with `{"enabled": true, "max": 10}`.
- Sidebar entry rendered by a tiny custom element (`oca_share_guard_entry`) registered in `window._nc_files_sharing_sidebar_actions`.

## Notes

- Nextcloud's own brute-force protection returns HTTP 429 after ~10 failures; attempts still count, so deletion triggers at the configured threshold even if the last response is throttled.
- Only public **link shares** (type 3) with a password are affected.

## License

AGPL-3.0-or-later — see [LICENSE](LICENSE).
