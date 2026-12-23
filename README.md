# libphonenumber-for-php demo

The site behind <https://libphonenumber.giggsey.com>: type in a phone number and see what
[libphonenumber-for-php](https://github.com/giggsey/libphonenumber-for-php) makes of it.

- **Parse** a number and get everything the library can say about it: validity, type, every
  format, short-number and emergency checks, location, carrier, time zones, example numbers,
  and how to dial it from each country. Each row shows the call that produced it.
- **Find** the phone numbers in a piece of text (`PhoneNumberUtil::findNumbers()`), at each
  of the four leniency levels.
- **Compare** two numbers written differently (`PhoneNumberUtil::isNumberMatch()`).
- **As you type** shows what `AsYouTypeFormatter` makes of a number after each key.
- **Regions** lists every region the library knows, and for each its calling code, an example
  of every kind of number it has, and its short numbers.

## Running it

You need PHP 8.3 or newer with the extensions Laravel asks for, and Composer.

```sh
composer install
composer serve        # http://localhost:8000
```

There is nothing to configure. `composer check` runs the code style check, static analysis,
the tests and a check of every page, which is what CI runs too.

## How it is built

It is a [Laravel](https://laravel.com) application, less what a demo that remembers nothing
has no use for: there are no sessions, cookies, database, queue or Node build.

| | |
| --- | --- |
| `routes/web.php` | The five pages, and the limit on how often one visitor may ask for them. |
| `app/Http/Controllers/` | One controller for each page, and how long an answer may be cached. |
| `app/Demo/`, `app/Report/` | The demos themselves. They ask the library and hand back plain values. |
| `resources/views/` | The pages, as Blade templates. |
| `public/assets/` | The stylesheet, scripts and fonts, as plain files. |
| `app/Console/Commands/CheckDemo.php` | `php artisan demo:check` asks for every page and says whether the demo works. |

Every page is the same for everybody, so a cache in front of the site may keep it. A lookup
lives at an address that names the release of the library (`/?phonenumber=…&v=9.0.46`), and
one that names another release, or none, is redirected there. A new release is therefore
never answered with a result that was cached for the old one.

Two settings, both optional, as environment variables or in a `.env` file:

| Setting | What it does |
| --- | --- |
| `SENTRY_LARAVEL_DSN` | Sends errors to Sentry as well as to the log. |
| `APP_DEBUG=true` | Shows what went wrong on the page. Never for a public site. |

## Staying up to date

The demo follows the library by itself. Dependabot opens a pull request for each new release,
CI tests it and merges it, and the host deploys what lands on `master`. A daily workflow, the
watchdog, opens an issue when the repository has fallen behind the library or the site has
fallen behind the repository. It reads the address of the site from a repository variable
called `SITE_URL`.

New major versions are not picked up automatically, of the library or of Laravel.

## Support

Support is not offered through this repository. If the library gives you an answer you did not
expect, the demo is a quick way to check a number against the newest release, and the library's
[FAQ](https://github.com/giggsey/libphonenumber-for-php#faq) covers what comes up most.

## Fonts

The pages are set in [IBM Plex](https://github.com/IBM/plex) Sans and Mono, served from
`public/assets/fonts` under the SIL Open Font License. The licence texts are next to the files.

## Licence

MIT, see [LICENSE](LICENSE).
