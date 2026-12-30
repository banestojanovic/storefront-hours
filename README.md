# Storefront Hours

A WordPress block that shows opening hours with a live "Open now" status, holiday hours and structured data for search engines.

![The block on a page](docs/block.png)

## What it does

- Several opening times a day, late nights that end after midnight, and 24-hour days
- Holidays and special days that replace the usual hours
- A status that changes on its own while the page is open, such as "Open now, closes at 5:00 pm"
- Its own timezone, so a visitor in Tokyo sees the right status for a shop in Belgrade
- `LocalBusiness` structured data, including special hours

Requires WordPress 6.7 and PHP 8.1.

## How it works

**The server does the date maths, the browser only follows a list.** `Timeline` turns the weekly hours and holidays into consecutive open and closed periods. The next 14 days of periods go to the browser as timestamps, each with its finished, translated text. The script picks the current one and sets a timer for the next change. It needs no timezone or daylight saving rules.

**Cached pages stay correct.** A page cached this morning still shows the right status tonight, because the list covers later changes. The wording avoids "today" and "tomorrow" for the same reason. If a cached copy outlives its 14 days, the status hides instead of showing a wrong one.

**Saved data isn't trusted.** Block attributes can be edited by hand or arrive through the REST API. `Schedule::from_attributes()` drops anything malformed, and all output is escaped.

| Path | Purpose |
| --- | --- |
| `includes/Schedule` | Opening-hours rules, with no WordPress code |
| `includes/Block` | HTML, wording and structured data |
| `src/hours` | Editor interface (React, TypeScript) and front-end script (Interactivity API) |

## Trade-offs

- Hours are stored in each block. That keeps the plugin small and lets one page list several locations, but a shop that shows its hours on many pages should use a synced pattern.
- A late night runs its course even when the next day is a holiday.
- Without JavaScript, the status is correct only at the moment the page was generated.

## Development

```sh
composer install
npm install
npm run build
npm run wp      # WordPress with the plugin at http://127.0.0.1:9400
```

| Command | Checks |
| --- | --- |
| `composer test` | Opening-hours rules (PHPUnit) |
| `composer analyse` | PHPStan, level 9 |
| `composer lint` | WordPress coding standards |
| `npm test` | Front-end timing (Vitest) |
| `npm run types` and `npm run lint` | TypeScript, ESLint and Stylelint |
| `npm run test:e2e` | Editor and front end in a real WordPress (Playwright, needs Chrome) |

## License

GPL-2.0-or-later
