# libphonenumber-for-php demo

The site behind <https://libphonenumber.giggsey.com>: type in a phone number and see what
[libphonenumber-for-php](https://github.com/giggsey/libphonenumber-for-php) makes of it.

It has five pages:

- **Parse** a number and get everything the library can say about it: validity, type, every
  format, short-number and emergency checks, location, carrier, time zones, example numbers,
  and how to dial it from each country. Each row shows the call that produced it.
- **Find** the phone numbers in a piece of text (`PhoneNumberUtil::findNumbers()`), at each
  of the four leniency levels.
- **Compare** two numbers written differently (`PhoneNumberUtil::isNumberMatch()`).
- **As you type** shows what `AsYouTypeFormatter` makes of a number after each key.
- **Regions** lists every region the library knows, and for each its calling code, an example
  of every kind of number it has, and its short numbers.

It is a [Laravel](https://laravel.com) application, with the parts it has no use for taken
out. Once set up as described below it keeps itself on the newest release of the library
without anyone having to remember.

## Running it locally

You need PHP 8.3 or newer with the extensions Laravel asks for, and Composer.

```sh
composer install
composer serve        # http://localhost:8000
```

There is nothing to configure. `composer check` runs the code style check, static analysis,
the tests and a check of every page. CI runs the same on PHP 8.3 to 8.6, and builds the demo
the way it is built for production.

## How it is laid out

It is the layout `laravel new` gives, less what is not used.

| | |
| --- | --- |
| `routes/web.php` | The five pages: `/`, `/find`, `/compare`, `/as-you-type` and `/region`. |
| `app/Http/Controllers/` | One controller for each, and what they share: how long an answer may be kept. |
| `app/Demo/`, `app/Report/` | The demos themselves. They ask the library and hand back plain values. |
| `resources/views/` | The pages, as Blade templates, and the error pages. |
| `public/` | The web root: `index.php` and the stylesheet, script and fonts. |
| `app/Console/Commands/CheckDemo.php` | `php artisan demo:check` asks an installed copy for every page and says whether it works. |
| `.github/` | CI, Dependabot's settings, and the watchdog that notices when updates have stopped. |
| `tests/` | PHPUnit tests. |

### What was taken out of Laravel

The demo remembers nothing about its visitors and stores nothing, so it has no sessions,
cookies or form tokens (`bootstrap/app.php` removes that middleware), and no database, queue,
mail, file storage or Node build. `config/` holds only the few lines that say so. The
stylesheet and script are plain files in `public/assets`.

A consequence worth having: PHP only ever reads the application. Nothing is written while it
serves pages, so it needs no directory it can write to.

## Settings

All optional. Without any, the demo runs as a production site and writes errors to standard
error. They are environment variables, or lines in a `.env` file copied from `.env.example`.

| Setting | What it does |
| --- | --- |
| `SENTRY_LARAVEL_DSN` | Sends errors to Sentry as well. Errors only, unless `SENTRY_TRACES_SAMPLE_RATE` is set too. |
| `APP_DEBUG=true` | Shows what went wrong on the page. For working on the demo, never for a public site. |

An error report carries the address that was asked for, and so the number that tripped things
up, which is the point. Traces are off because they would send the address of ordinary
requests too.

## Caching

Every page is the same for everybody, so a cache in front of the site may keep all of them.
The application sends the headers; the cache decides what to do with them.

What a result says depends on the release of the library, so the address of a result names
the release: `/?phonenumber=…&v=9.0.46`. A lookup that does not name the installed release is
redirected to the address that does. When the library is updated, every result has a new
address, and nothing kept for the old release is served in its place.

| Response | `Cache-Control` |
| --- | --- |
| A page with an empty form | `public, max-age=300, s-maxage=600`, with an `ETag` |
| A result, at the address for the installed release | `public, max-age=3600, s-maxage=86400`, with an `ETag` |
| A lookup at any other address | A redirect, `no-store` |
| Errors, and the `/up` page that the host asks for | Not kept |

The forms say which release is installed and pass it on with what is typed in, so they are
kept for a few minutes only. The colour scheme somebody picks with the switch at the top of a
page is kept in their browser and applied there, so it makes no page differ from another.
Results are marked `noindex`. The stylesheet and scripts are linked with a fingerprint of
their contents (`app.css?v=…`).

A change to the demo itself does not change the address of a result, so a cache can hold a
result from before the change for as long as the table says, unless it is cleared when the
change goes live.

## Staying up to date

```
new release of the library
  └─ Dependabot opens a pull request            .github/dependabot.yml, every day
       └─ CI tests it and merges it             .github/workflows/ci.yml
            └─ the host deploys it              on every push to master
```

- **Dependabot** looks every day. Releases of `giggsey/*` are taken at once and other packages
  after a week. New major versions are not offered: those want a person.
- **CI** runs the tests on PHP 8.3 to 8.6, the style check, static analysis, and the build
  that production runs. When all of it passes, a pull request from Dependabot is merged. One
  that somebody has pushed to since is left to them.
- **The host** builds and deploys every commit that lands on `master`. Its build runs
  `php artisan demo:check`, which asks the new version for every page and fails the build if
  any does not come out right. Nothing in this repository holds a key to it.
- **The watchdog** (`.github/workflows/watchdog.yml`) checks daily that all this still
  happens. It opens an issue when the repository has been behind the library for three days,
  or when the library has a new major version. Give it the address of the site in a
  repository variable called `SITE_URL` (Settings, Secrets and variables, Actions, Variables)
  and it also notices when the site has been behind the repository for six hours, or has
  stopped answering. If Cloudflare's bot protection stops it at the door, it says so in its
  log and watches the repository alone.

Dependabot starts by itself once `.github/dependabot.yml` is on the default branch. Two
settings on GitHub can get in the way of the merging: merge commits have to be allowed, which
they are unless that was changed, and if `master` is protected the rule has to let GitHub Actions
merge. Dependabot security updates (Settings, Advanced Security) are worth having on too,
since a security fix does not wait out the week.

The workflows use `actions/checkout` and `shivammathur/setup-php` by major version, as the
library's own do, so that they need no updating. The job that merges is the only one with a
token that can write, and it runs no third-party code.

One thing does not look after itself. Laravel brings out a new major version every year and
supports each for two: the one in use here, 13, gets security fixes until March 2028. The
watchdog only speaks up about a new major version of the library, so moving to Laravel's next
one, which is a change to `laravel/framework` in `composer.json`, is for a person to remember.

## Support

Support is not offered through this repository. If the library gives you an answer you did not
expect, the demo is a quick way to check a number against the newest release, and the library's
[FAQ](https://github.com/giggsey/libphonenumber-for-php#faq) covers what comes up most.

## Fonts

The pages are set in [IBM Plex](https://github.com/IBM/plex) Sans and Mono, served from
`public/assets/fonts` under the SIL Open Font License. The licence texts are next to the files.

## Licence

MIT, see [LICENSE](LICENSE).
