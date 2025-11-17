Modern Training Calendar block

Install:
1. Unzip into your Moodle 'blocks' directory as 'moderntraining_calendar'.
2. Visit Site administration -> Notifications to install.

Notes:
- This version dynamically loads FullCalendar from a CDN at runtime. If your site blocks external CDN, replace the CDN URL in amd/src/calendar.js with a local vendor file and include it in the plugin.
- To build AMD optimizations (optional):
    php admin/tool/webpack/cli.js amd
  or enable JS caching OFF in Development settings to rebuild on demand.

Security & customization:
- ajax.php uses your provided SQL logic and returns FullCalendar-compatible events. Adjust permissions as needed.
- Add description field to SQL and include in extendedProps if desired.
