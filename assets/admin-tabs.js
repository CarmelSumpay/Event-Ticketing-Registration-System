/*
 * Admin dashboard section switcher (presentation only).
 *
 * All three sections stay in the DOM: forms, the attendee table and the
 * jQuery filters in app.js keep working whether a section is shown or not.
 * Without JavaScript the tab bar stays hidden and every section stacks as before.
 *
 * The chosen section is remembered for the browser tab (sessionStorage), so
 * after a form submit redirects back to dashboard.php the admin lands on the
 * same section. A #events / #analytics / #attendees hash also opens a section.
 */
(function () {
    'use strict';

    // "Back to top": smooth scroll without writing #top into the URL, then move
    // keyboard focus to the active section tab (or the page heading area).
    // Without JS the link still works as a plain #top anchor.
    Array.prototype.forEach.call(document.querySelectorAll('[data-back-to-top]'), function (link) {
        link.addEventListener('click', function (event) {
            event.preventDefault();
            var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' });
            var focusTarget = document.querySelector('[data-admin-tabs]:not([hidden]) [aria-selected="true"]')
                || document.querySelector('.admin-header .brand');
            if (focusTarget) {
                focusTarget.focus({ preventScroll: true });
            }
        });
    });

    var tablist = document.querySelector('[data-admin-tabs]');
    if (!tablist) {
        return;
    }

    var tabs = Array.prototype.slice.call(tablist.querySelectorAll('[role="tab"]'));
    var panels = tabs.map(function (tab) {
        return document.getElementById(tab.getAttribute('aria-controls'));
    });
    if (!tabs.length || panels.some(function (panel) { return !panel; })) {
        return; // markup incomplete: leave the stacked layout untouched
    }

    var STORAGE_KEY = 'gatepass-admin-section';

    function indexOfName(name) {
        for (var i = 0; i < tabs.length; i++) {
            if (tabs[i].getAttribute('data-tab') === name) {
                return i;
            }
        }
        return -1;
    }

    function activate(index, options) {
        options = options || {};
        tabs.forEach(function (tab, i) {
            var isActive = i === index;
            tab.setAttribute('aria-selected', isActive ? 'true' : 'false');
            tab.tabIndex = isActive ? 0 : -1;
            tab.classList.toggle('is-active', isActive);
            panels[i].hidden = !isActive;
        });

        var name = tabs[index].getAttribute('data-tab');
        try {
            window.sessionStorage.setItem(STORAGE_KEY, name);
        } catch (e) { /* storage unavailable: switching still works */ }

        if (options.updateHash && window.history && window.history.replaceState) {
            window.history.replaceState(null, '', '#' + name);
        }
        if (options.focus) {
            tabs[index].focus();
        }
    }

    tabs.forEach(function (tab, i) {
        tab.addEventListener('click', function () {
            activate(i, { updateHash: true });
        });

        // WAI-ARIA tabs pattern: arrows move between tabs, Home/End jump.
        tab.addEventListener('keydown', function (event) {
            var next = null;
            if (event.key === 'ArrowRight' || event.key === 'ArrowDown') {
                next = (i + 1) % tabs.length;
            } else if (event.key === 'ArrowLeft' || event.key === 'ArrowUp') {
                next = (i - 1 + tabs.length) % tabs.length;
            } else if (event.key === 'Home') {
                next = 0;
            } else if (event.key === 'End') {
                next = tabs.length - 1;
            }
            if (next !== null) {
                event.preventDefault();
                activate(next, { focus: true, updateHash: true });
            }
        });
    });

    // Panels keep their existing aria-labelledby (their own heading).
    panels.forEach(function (panel) {
        panel.setAttribute('role', 'tabpanel');
    });

    window.addEventListener('hashchange', function () {
        var fromHash = indexOfName(window.location.hash.slice(1));
        if (fromHash >= 0) {
            activate(fromHash);
        }
    });

    var initial = indexOfName(window.location.hash.slice(1));
    if (initial < 0) {
        try {
            initial = indexOfName(window.sessionStorage.getItem(STORAGE_KEY) || '');
        } catch (e) {
            initial = -1;
        }
    }

    activate(initial < 0 ? 0 : initial);
    tablist.hidden = false;
}());
