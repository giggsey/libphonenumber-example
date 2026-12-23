/*
 * Extras for browsers that run JavaScript. Every page works without this file.
 */
(function () {
    'use strict';

    offerColourSchemes();
    suggestRegion();
    tidyFormAddresses();
    enableCopyButtons();
    showLocalTimes();
    addRegionFilter();

    /*
     * The switch at the top of the page: the system's colour scheme, or light or dark whatever
     * the system says. The choice is kept in this browser and put back by theme.js on every
     * page, before the page is drawn. Nothing about it is sent to the server.
     */
    function offerColourSchemes() {
        var root = document.documentElement;

        function show() {
            var chosen = root.dataset.theme || 'system';

            document.querySelectorAll('[data-theme-choice]').forEach(function (button) {
                button.setAttribute('aria-pressed', String(button.dataset.themeChoice === chosen));
            });
        }

        function choose(theme) {
            if (theme === 'light' || theme === 'dark') {
                root.dataset.theme = theme;
            } else {
                delete root.dataset.theme;
            }

            show();
        }

        document.querySelectorAll('[data-theme-switch]').forEach(function (group) {
            group.hidden = false;

            group.addEventListener('click', function (event) {
                var button = event.target.closest('[data-theme-choice]');
                if (!button) {
                    return;
                }

                choose(button.dataset.themeChoice);

                try {
                    if (root.dataset.theme) {
                        window.localStorage.setItem('theme', root.dataset.theme);
                    } else {
                        window.localStorage.removeItem('theme');
                    }
                } catch (error) {
                    // Nowhere to keep it: the choice holds for this page
                }
            });
        });

        // Chosen in another tab
        window.addEventListener('storage', function (event) {
            if (event.key === 'theme' || event.key === null) {
                choose(event.newValue);
            }
        });

        show();
    }

    /*
     * The default region of an empty form: the one this visitor chose last time, or failing that
     * the country they seem to be in, which the server is asked for once. It is a suggestion in
     * a field they can change, and a region that came with the address is never touched.
     */
    function suggestRegion() {
        var select = document.querySelector('select[data-suggest-region]');
        if (!select) {
            return;
        }

        function remembered() {
            try {
                return window.localStorage.getItem('region');
            } catch (error) {
                return null;
            }
        }

        function remember(region) {
            try {
                window.localStorage.setItem('region', region);
            } catch (error) {
                // Nowhere to keep it: it is asked for again next time
            }
        }

        function suggest(region) {
            var known = Array.prototype.some.call(select.options, function (option) {
                return option.value === region;
            });

            if (known && select.value === '') {
                select.value = region;
            }
        }

        // What they pick is what they get from then on, "none" included
        select.form.addEventListener('submit', function () {
            remember(select.value === '' ? 'none' : select.value);
        });

        if (window.location.search !== '' || select.value !== '') {
            return;
        }

        var region = remembered();
        if (region !== null) {
            suggest(region);
            return;
        }

        window.fetch('/where', { headers: { Accept: 'application/json' } })
            .then(function (response) {
                return response.ok ? response.json() : { region: null };
            })
            .then(function (answer) {
                var guess = typeof answer.region === 'string' ? answer.region : 'none';

                remember(guess);
                suggest(guess);
            })
            .catch(function () {
                // No answer, no suggestion
            });
    }

    /*
     * A form sends every field, filled in or not, which makes for addresses like
     * "?phonenumber=112&country=&language=&region=". Leave the empty ones out.
     */
    function tidyFormAddresses() {
        document.querySelectorAll('form.lookup').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                var parameters = new URLSearchParams();
                new FormData(form).forEach(function (value, name) {
                    if (typeof value === 'string' && value.trim() !== '') {
                        parameters.append(name, value);
                    }
                });

                var address = new URL(form.getAttribute('action') || '', window.location.href);
                address.search = parameters.toString();

                event.preventDefault();
                window.location.assign(address.toString());
            });
        });
    }

    function enableCopyButtons() {
        if (!navigator.clipboard) {
            return;
        }

        document.querySelectorAll('button[data-copy]').forEach(function (button) {
            var label = button.textContent;

            button.hidden = false;
            button.addEventListener('click', function () {
                navigator.clipboard.writeText(button.dataset.copy).then(function () {
                    button.textContent = 'Copied';
                    window.setTimeout(function () {
                        button.textContent = label;
                    }, 1500);
                });
            });
        });
    }

    /*
     * Next to a time zone, the time it is there right now.
     */
    function showLocalTimes() {
        document.querySelectorAll('[data-local-time]').forEach(function (element) {
            try {
                var now = new Date();
                var zone = element.dataset.localTime;
                var time = new Intl.DateTimeFormat(undefined, { timeZone: zone, hour: 'numeric', minute: '2-digit' });
                var day = new Intl.DateTimeFormat(undefined, { timeZone: zone, weekday: 'long' });
                var today = new Intl.DateTimeFormat(undefined, { weekday: 'long' });

                // The day is only worth mentioning when it is not the same one as here
                element.textContent = 'now ' + time.format(now)
                    + (day.format(now) === today.format(now) ? '' : ' on ' + day.format(now));
            } catch (error) {
                // A time zone this browser has not heard of: say nothing
            }
        });
    }

    /*
     * A box above the table of all regions that narrows it down as you type.
     */
    function addRegionFilter() {
        document.querySelectorAll('details.more').forEach(function (details) {
            var table = details.querySelector('table');
            if (!table) {
                return;
            }

            var label = document.createElement('label');
            label.className = 'filter';
            label.textContent = 'Filter ';

            var input = document.createElement('input');
            input.type = 'search';
            input.placeholder = 'Region name or code';
            input.autocomplete = 'off';
            label.appendChild(input);

            input.addEventListener('input', function () {
                var wanted = input.value.trim().toLowerCase();

                table.querySelectorAll('tbody tr').forEach(function (row) {
                    var heading = row.querySelector('th');
                    row.hidden = wanted !== '' && heading.textContent.toLowerCase().indexOf(wanted) === -1;
                });
            });

            table.parentNode.insertBefore(label, table);
        });
    }
})();
