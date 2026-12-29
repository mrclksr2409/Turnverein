# Turnverein Manager

WordPress plugin for managing sports facilities, trainers, groups and training times of a gymnastics club.

## Features

- Manage sports facilities (Sportstätten) with drag & drop ordering.
- Manage trainers including a profile image from the media library.
- Manage groups with assigned trainers.
- Weekly training schedule (Belegungsplan) per facility.
- Shortcodes for the frontend (see below).
- AI access: manage all of this through an MCP plugin (WordPress 6.9+, see below).

## Shortcodes

| Shortcode | Description | Attributes |
|---|---|---|
| `[tv_sportstaetten]` | Table of all facilities in the admin order | `id="1"` – single facility; `spalten="name,adresse,kapazitaet,beschreibung"` – columns and their order (default: `name,adresse,kapazitaet`); `titel="Text"` – heading above the table; `ebene="h2"` |
| `[tv_gruppe_trainer]` | Trainers per group with image and phone number | `id="3"` or `gruppe="Name"` – single group; `bild="nein"` – hide images; `email="ja"` – show e-mail; `titel="nein"` – hide group heading, `titel="Text"` – custom heading; `ebene="h2"` |
| `[tv_belegungsplan]` | Full training schedule, one section per facility (admin order), grouped by weekday | `sportstaette_id="1"` – single facility; `gruppe_id="3"` or `gruppe="Name"` – training times of one group; `tag="Montag"`; `titel="nein"` – hide headings, `titel="Text"` – custom heading; `ebene="h2"`; `trainer="nein"` – hide trainer column; `telefon="nein"` – hide phone column |

**Custom title:** `titel="Any text"` replaces the automatic heading when a single group or facility is shown; otherwise it appears as an additional heading above the whole output. `ebene` sets the level of the top-most heading (`h2`–`h6`, default `h3`) – also for the automatic group/facility headings; below a custom title they are one level lower. Typographic quotes (`„…“`, `“…”`) are accepted as well.

The matching shortcode for a single facility or group is shown on its detail page in the admin.

## AI access (MCP)

On WordPress 6.9 and higher, the plugin registers its functions with the Abilities API. A plugin that offers abilities as MCP tools, such as [Easy MCP AI](https://docs.easymcpai.com/), makes them available to AI clients. Turnverein Manager itself opens no additional access to the site.

| Ability | Purpose | Access |
|---|---|---|
| `turnverein/facilities-query` | Search facilities | Read |
| `turnverein/facility-create`, `turnverein/facility-update` | Create or change a facility | Write |
| `turnverein/facility-delete` | Delete a facility **and all of its training times** | Destructive |
| `turnverein/trainers-query` | Search trainers, by group | Read |
| `turnverein/trainer-create`, `turnverein/trainer-update` | Create or change a trainer | Write |
| `turnverein/trainer-delete` | Delete a trainer; groups and training times are kept | Destructive |
| `turnverein/groups-query` | Search groups with trainers and training times, by trainer or age | Read |
| `turnverein/group-create`, `turnverein/group-update` | Create or change a group and its trainers | Write |
| `turnverein/group-delete` | Delete a group; its training times become free slots | Destructive |
| `turnverein/schedule-query` | Read the Belegungsplan by facility, weekday, group or trainer, or only free slots | Read |
| `turnverein/slot-create`, `turnverein/slot-update` | Create or change a training time; overlaps in the same facility are saved and reported | Write |
| `turnverein/slot-delete` | Delete a training time | Destructive |

- **Permissions:** the same as in the admin, `manage_options` (administrators).
- **Personal data:** `turnverein/trainers-query` returns the email address, phone number, license and picture of the trainers to the AI client. Switch it off if you do not want that. The group and schedule queries contain the names of the trainers.
- **No undo:** there is no trash and there are no drafts or revisions. Changes are live immediately, deleted entries are gone.

In Easy MCP AI you switch the abilities on and off under **Easy MCP AI → Tools**; with its default settings, the four read abilities are switched on automatically and the others stay off until you enable them.

## Documentation

Full documentation (German) is available in the [GitHub wiki](https://github.com/mrclksr2409/Turnverein/wiki). Its source lives in [`docs/wiki/`](docs/wiki/) and is synced to the wiki automatically on every push to `main` by the workflow `.github/workflows/wiki.yml`.

## Requirements

- WordPress 6.0+
- PHP 7.4+

## Installation

1. Download the latest release ZIP from the [Releases page](https://github.com/mrclksr2409/Turnverein/releases).
2. In WordPress go to **Plugins → Add New → Upload Plugin** and upload the ZIP.
3. Activate **Turnverein Manager**.

## Updates

This plugin uses the [Plugin Update Checker](https://github.com/YahnisElsts/plugin-update-checker) library (bundled in `lib/plugin-update-checker/`) to deliver updates directly from GitHub.

- Updates are taken straight from the **`main`** branch (version from the plugin header). GitHub releases and tags are ignored.
- Development happens on the **`beta`** branch. Changes reach installed sites only after they are merged into `main` with a higher version number.

WordPress checks for updates automatically (every 12 hours by default). You can trigger a manual check under **Plugins → Check for updates**.

## Changelog

### 1.7.0 — 2026-12-29
- Added: AI access. Facilities, trainers, groups and training times can be read and managed through the WordPress Abilities API (WordPress 6.9+), e.g. with an MCP plugin.
- Fixed: training times of a deleted group now become free slots; a deleted trainer is removed from the groups.
- Fixed: the admin forms stored a backslash before quotes and apostrophes.

### 1.6.2 — 2026-11-08
- Geändert: Plugin Update Checker auf v6.0 aktualisiert.

### 1.6.1 — 2026-10-07
- Added: default trainer image (`assets/images/trainer-default.svg`), shown in the admin and in `[tv_gruppe_trainer]` when a trainer has no image or the attachment was deleted. Can be replaced via the filter `turnverein_trainer_default_bild_url`.

### 1.6.0 — 2026-10-05
- Changed: the plugin no longer outputs any frontend CSS. All CSS classes stay in place so the shortcodes can be styled in the theme; the former default styles are available as a template in the wiki (*Design anpassen*).

### 1.5.4 — 2026-10-05
- Added: `trainer="nein"` option for `[tv_belegungsplan]` to hide the trainer column.

### 1.5.3 — 2026-10-05
- Fixed: `titel` and `ebene` were ignored or cut off when the editor turned the quotes into typographic quotes (`„…“`, `“…”`).
- Fixed: `ebene` now also applies to the automatic group/facility headings; below a custom title they are one level lower.
- Fixed: custom titles are no longer forced to a fixed font size, so the chosen level is visible.

### 1.5.2 — 2026-10-05
- Added: custom headings for all shortcodes via `titel="Text"`, heading level via `ebene="h2"`…`h6`.
- Added: detailed wiki in `docs/wiki/`, synced to the GitHub wiki on every push to `main`.

### 1.5.1 — 2026-10-05
- Changed: `[tv_belegungsplan]` without attributes now renders the full schedule with one section (name and address) per facility.
- Added: `[tv_belegungsplan gruppe_id="…"]` / `gruppe="…"` for the training times of a single group.
- Added: `titel` and `telefon` options for `[tv_belegungsplan]`; shortcode hints on the Belegungsplan and group pages.

### 1.5.0 — 2026-10-05
- Added: trainer image (media library), shown in the admin and in `[tv_gruppe_trainer]`.
- Added: drag & drop ordering of Sportstätten (new column `sortierung`).
- Added: shortcode `[tv_sportstaetten]` for a facility table.
- Added: `[tv_gruppe_trainer]` options `bild`, `email`, `titel`; shortcode hints in the admin.
- Fixed: frontend shortcode styles were never printed (enqueued after `wp_head`).

### 1.4.0 — 2026-10-05
- Added: when a group has several trainers, a specific trainer can be selected per training slot. The Belegungsplan (admin and `[tv_belegungsplan]` shortcode) then shows only that trainer.

### 1.3.0 — 2026-10-03
- Added: automatic updates via Plugin Update Checker v5.7 (branch `main`).
- Fixed: plugin header version now matches `TURNVEREIN_VERSION`.
