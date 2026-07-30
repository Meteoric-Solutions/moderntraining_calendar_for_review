# Modern Training Calendar

Moodle **block** plugin that shows the logged-in user's booked trainings in a FullCalendar UI, with status colours, an event detail modal, and optional Google Calendar sync.

**Component:** `block_moderntraining_calendar`  
**Install path:** `{moodle}/blocks/moderntraining_calendar/`

---

## Features

- Month / week / day / list calendar views (FullCalendar 6)
- Events coloured by status:
  - **Blue** — Upcoming
  - **Green** — Attended (`booking_answers.completed = 1`)
  - **Red** — Absent (past and not completed)
- Click an event to open a modal (date/time, status, room, address)
- Optional Google Calendar subscribe / synced badge (when `local_googlecalendar` is available and the user is OAuth2)

---

## Requirements

| Dependency | Required? | Purpose |
|---|---|---|
| Moodle ≥ 4.2 (`2023050900`) | Yes | Host platform |
| `local_tms` (≥ `2020071903`) | Yes | Training records (`tms_trainings`), detail view URL |
| Booking plugin | Yes | `booking_options`, `booking_answers` |
| Rooms tables (`{rooms}`) | Yes (for modal) | Room name and address on event detail |
| `local_googlecalendar` | Optional | Subscribe / sync UI for OAuth2 users |

**Runtime CDNs** (loaded by `amd/src/calendar.js`):

- FullCalendar `6.1.8` — `cdn.jsdelivr.net`
- Font Awesome `5.15.4` — `cdnjs.cloudflare.com`

If your site blocks external CDNs, host these files locally and update the URLs in `amd/src/calendar.js`.

---

## Install

1. Place this folder under Moodle as:

   ```text
   blocks/moderntraining_calendar/
   ```

2. Visit **Site administration → Notifications** to install/upgrade the plugin.
3. Add the block to a dashboard or course page via **Add a block → Modern Training Calendar**.

Ensure `local_tms` (and the booking/rooms stack your site uses) is already installed before upgrading.

---

## Project structure

```text
moderntraining_calendar/
├── version.php                        # Plugin version, Moodle requires, local_tms dependency
├── block_moderntraining_calendar.php  # Block class + Google Calendar status helper
├── ajax.php                           # JSON API: calendar feed + single-event detail
├── css/
│   └── styles.css                     # Calendar toolbar, events, modal styles
├── amd/
│   ├── build.json                     # AMD build entry (calendar.js)
│   └── src/
│       └── calendar.js                # FullCalendar init, fetch events, modal
├── templates/
│   └── block_moderntraining_calendar.mustache  # Calendar shell + modal + Google UI
├── lang/en/
│   └── block_moderntraining_calendar.php       # Language strings
└── db/
    └── access.php                     # Capability: managetrainings
```

---

## How it works

```text
Page with block
    → block_moderntraining_calendar::get_content()
        → js_call_amd(.../calendar, init, { ajaxurl, sesskey })
        → Mustache: calendar container + modal (+ Google button if applicable)
    → calendar.js loads FullCalendar from CDN
        → GET ajax.php          → event list for current year
        → GET ajax.php?trainingid=X → detail for modal
```

### Block (`block_moderntraining_calendar.php`)

- Registers AMD module `block_moderntraining_calendar/calendar` with `ajaxurl` and `sesskey`.
- Loads `css/styles.css`.
- Checks Google Calendar status via `block_moderntraining_calendar_check_google_calendar_status()`:
  - Plugin file exists and `local_googlecalendar` is enabled
  - User `auth` is `oauth2`
  - Linked login + refresh token present → show “synced”; otherwise show authorize URL

### AJAX (`ajax.php`)

Requires login. Two modes:

**1. Event feed** (no `trainingid`)

- SQL joins `booking_answers` → `booking_options` → `tms_trainings`
- Filters by current user and **current calendar year**
- Returns FullCalendar-compatible JSON:

```json
[
  {
    "id": 123,
    "title": "Training name",
    "start": "2025-03-15T09:00",
    "allDay": false,
    "backgroundColor": "#007bff",
    "extendedProps": {
      "status": "upcoming",
      "time": "09:00",
      "trainingid": 123
    }
  }
]
```

**2. Event detail** (`trainingid` > 0)

- Loads name, times, completion, room name/address for that training and user
- Returns JSON used by the modal (`title`, `time`, `date`, `status`, `location`, `address`, `courseurl`)
- `404` if not found or not booked by the current user

> Note: FullCalendar sends `start` / `end` query params on the feed request, but the PHP feed currently filters by **year only**, not by that date range. Capability `block/moderntraining_calendar:managetrainings` is defined in `db/access.php` but not enforced on `ajax.php` (check is commented out).

### Front end (`amd/src/calendar.js`)

- Creates / finds `[data-fullcalendar]`
- Loads FullCalendar, configures views and `eventTimeFormat`
- `events` callback → fetch feed from `ajaxurl`
- `eventClick` → fetch detail with `trainingid` → fill `[data-event-modal]`
- Loads Font Awesome if missing (modal icons)

### Template (`templates/block_moderntraining_calendar.mustache`)

- Root `.moderntraining-calendar-block`
- Optional Google sync badge / subscribe button
- Calendar mount point and modal markup

---

## Capabilities

| Capability | Context | Default |
|---|---|---|
| `block/moderntraining_calendar:managetrainings` | System | Manager allow |

Defined in `db/access.php`. Wire into AJAX/UI if you need write/admin flows.

---

## Language strings

File: `lang/en/block_moderntraining_calendar.php`

| Key | Purpose |
|---|---|
| `pluginname` | Block title |
| `subscribe_calendar` | Google subscribe button |
| `calendar_synced` | Already-synced status |
| `manageevents` | Manage label (reserved) |
| `privacy:metadata` | Privacy API string |

---

## Building AMD (optional)

With JS caching off in development, Moodle can pick up `amd/src` changes. To build optimized AMD:

```bash
php admin/tool/webpack/cli.js amd
```

(or your site’s usual Moodle Grunt/webpack AMD build for this plugin)

`amd/build.json` lists `src/calendar.js` as the module entry.

---

## Customisation tips

- **CDN → local:** Replace FullCalendar / Font Awesome URLs in `amd/src/calendar.js` and ship vendor files with the plugin.
- **Date range:** Teach `ajax.php` to honour FullCalendar’s `start` / `end` instead of (or in addition to) the year filter.
- **Permissions:** Uncomment / adjust `require_capability` in `ajax.php` as needed.
- **Modal fields:** Extend the detail SQL and JSON (`description`, course link, etc.) and update the HTML built in `showEventDetails()`.
- **Theme colours:** Primary green `#10846c` and Bootstrap-like status colours are in `css/styles.css` and the AJAX/JS colour maps.

---

## Version

See `version.php`:

- Release: `v1.0`
- Maturity: Stable
- Plugin version: `2025111704`
- Requires Moodle: `2023050900`
- Depends on: `local_tms` → `2020071903`
