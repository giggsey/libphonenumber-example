/*
 * Puts back the colour scheme somebody chose with the switch at the top of the page: light or
 * dark, whatever their system is set to. It is a file of its own, loaded before the page is
 * drawn, so that the page never shows in one scheme and then changes to the other. The switch
 * itself is in app.js.
 */
(function () {
    'use strict';

    try {
        var theme = window.localStorage.getItem('theme');

        if (theme === 'light' || theme === 'dark') {
            document.documentElement.dataset.theme = theme;
        }
    } catch (error) {
        // No storage to read: the system's setting it is
    }
})();
