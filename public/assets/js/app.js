/*
 * Taifa Auto Works site script: progressive enhancement only. Every page works without it.
 *  - mobile navigation        - sticky header shadow
 *  - booking slot availability (GET /api/slots?date=YYYY-MM-DD)
 *  - saved-vehicle autofill   - confirm dialogs (data-confirm)
 *  - notifications that disappear by themselves - show/hide password
 *  - check that the problem described fits the chosen service (POST /api/service-check)
 *  - refresh tabs left open under an account that has since signed out or changed
 *  - reveal-on-scroll animation (respects reduced motion)
 *  - contact map loaded only on request (privacy: no third-party request until asked)
 */
(() => {
    'use strict';

    const root = document.documentElement;

    /* Reveal: mark what is already on screen before hiding the rest, to avoid a flash. */
    const revealEls = [...document.querySelectorAll('.reveal')];
    revealEls.forEach((el) => {
        if (el.getBoundingClientRect().top < window.innerHeight) el.classList.add('is-visible');
    });
    root.classList.add('js');

    if ('IntersectionObserver' in window) {
        const io = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    io.unobserve(entry.target);
                }
            });
        }, { rootMargin: '0px 0px -60px 0px' });
        revealEls.filter((el) => !el.classList.contains('is-visible')).forEach((el) => io.observe(el));
    } else {
        revealEls.forEach((el) => el.classList.add('is-visible'));
    }

    /* One browser = one signed-in account. When another tab signs out or changes account, reload
       this one so it never shows the previous user's name, jobs or buttons. Guests' tabs are left
       alone, so a half-filled booking form isn't lost. */
    const me = document.body.dataset.user;
    if (me && 'BroadcastChannel' in window) {
        const accounts = new BroadcastChannel('account');
        accounts.addEventListener('message', (e) => {
            if (me !== 'guest' && e.data !== me) window.location.reload();
        });
        accounts.postMessage(me);
    }

    /* Mobile navigation */
    const toggle = document.querySelector('[data-nav-toggle]');
    const nav = document.getElementById('site-nav');
    if (toggle && nav) {
        const setOpen = (open) => {
            toggle.setAttribute('aria-expanded', String(open));
            nav.classList.toggle('is-open', open);
        };
        toggle.addEventListener('click', () => setOpen(toggle.getAttribute('aria-expanded') !== 'true'));
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && nav.classList.contains('is-open')) {
                setOpen(false);
                toggle.focus();
            }
        });
        window.matchMedia('(min-width: 1271px)').addEventListener('change', (e) => { if (e.matches) setOpen(false); });
    }

    /* Header shadow once the page scrolls */
    const header = document.querySelector('[data-header]');
    if (header) {
        const onScroll = () => header.classList.toggle('is-scrolled', window.scrollY > 8);
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });
    }

    /* Notifications: gone after 5 seconds. The clock stops while one is hovered or focused, so
       there is time to read it or follow its link. */
    const TOAST_MS = 5000;
    document.querySelectorAll('[data-toast]').forEach((toast) => {
        let timer;
        const leave = () => {
            toast.classList.add('is-leaving');
            setTimeout(() => toast.remove(), 300);
        };
        const start = () => {
            clearTimeout(timer);
            timer = setTimeout(leave, TOAST_MS);
        };
        const pause = () => clearTimeout(timer);
        toast.addEventListener('pointerenter', pause);
        toast.addEventListener('pointerleave', start);
        toast.addEventListener('focusin', pause);
        toast.addEventListener('focusout', start);
        start();
    });

    /* Confirm before destructive actions: data-confirm on the form or on the submit button */
    document.addEventListener('submit', (e) => {
        const message = e.submitter?.dataset.confirm || e.target.dataset.confirm;
        if (message && !window.confirm(message)) e.preventDefault();
    });

    /* Prevent double submission of forms */
    document.addEventListener('submit', (e) => {
        if (e.defaultPrevented) return;
        const form = e.target;
        if (form.dataset.submitting) {
            e.preventDefault();
            return;
        }
        form.dataset.submitting = '1';
        // Re-enable if the user navigates back to this page (bfcache).
        window.addEventListener('pageshow', () => delete form.dataset.submitting, { once: true });
    });

    /* Show / hide password */
    document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
        const input = document.getElementById(btn.dataset.togglePassword);
        if (!input) return;
        btn.addEventListener('click', () => {
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.textContent = show ? 'Hide' : 'Show';
        });
    });

    /* Contact map: load the OpenStreetMap iframe only when the visitor asks for it */
    document.querySelectorAll('[data-map]').forEach((box) => {
        const btn = box.querySelector('[data-map-load]');
        if (!btn) return;
        btn.hidden = false;
        btn.addEventListener('click', () => {
            const frame = document.createElement('iframe');
            frame.title = box.dataset.mapTitle || 'Map';
            frame.loading = 'lazy';
            frame.referrerPolicy = 'no-referrer';
            frame.src = box.dataset.mapSrc;
            box.replaceWith(frame);
        });
    });

    /* Booking form: live slot availability */
    const form = document.querySelector('[data-booking-form]');
    if (form) {
        const dateInput = form.querySelector('[data-slot-date]');
        const timeSelect = form.querySelector('[data-slot-time]');
        const status = form.querySelector('[data-slot-status]');
        const defaultStatus = status?.textContent ?? '';
        let controller;

        const renderSlots = (data) => {
            const previous = timeSelect.value;
            timeSelect.replaceChildren(new Option(data.closed ? 'No times available' : 'Choose a time', ''));
            if (data.closed) {
                timeSelect.disabled = true;
                status.textContent = data.reason || 'No times available on that day.';
                status.classList.add('field-error');
                return;
            }
            timeSelect.disabled = false;
            status.classList.remove('field-error');
            let free = 0;
            data.slots.forEach((slot) => {
                const label = slot.available ? `${slot.time}${slot.remaining === 1 ? ' (last space)' : ''}` : `${slot.time} (full)`;
                const opt = new Option(label, slot.time, false, slot.time === previous && slot.available);
                opt.disabled = !slot.available;
                timeSelect.add(opt);
                if (slot.available) free += 1;
            });
            status.textContent = free === 0
                ? 'That day is fully booked. Please try another date.'
                : `${free} time${free === 1 ? '' : 's'} available on ${new Date(`${data.date}T12:00:00`).toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long' })}.`;
        };

        const load = async () => {
            if (!dateInput.value) {
                status.textContent = defaultStatus;
                return;
            }
            controller?.abort();
            controller = new AbortController();
            status.textContent = 'Checking availability…';
            try {
                const res = await fetch(`/api/slots?date=${encodeURIComponent(dateInput.value)}`, {
                    headers: { Accept: 'application/json' },
                    signal: controller.signal,
                });
                if (!res.ok) throw new Error(String(res.status));
                renderSlots(await res.json());
            } catch (err) {
                if (err.name === 'AbortError') return;
                timeSelect.disabled = false;
                status.textContent = 'Could not check availability right now. Choose a time and we will confirm it.';
            }
        };

        /* Problem description vs chosen service: warn while typing and stop the form until it is
           fixed. The server makes the same check when the booking is submitted. */
        const problemField = form.querySelector('[data-service-check]');
        if (problemField) {
            const notes = problemField.querySelector('textarea');
            const box = problemField.querySelector('[data-service-mismatch]');
            const text = problemField.querySelector('[data-service-mismatch-text]');
            const switchBtn = problemField.querySelector('[data-service-switch]');
            let suggestion = null;
            let timer;
            let latest = 0;

            const show = (found) => {
                suggestion = found;
                box.hidden = !found;
                notes.removeAttribute('aria-invalid');
                if (found) {
                    notes.setAttribute('aria-invalid', 'true');
                    text.textContent = found.message;
                    switchBtn.textContent = `Switch to ${found.name}`;
                }
                problemField.querySelector('.field-error')?.remove(); // the server's earlier message
            };
            const check = async () => {
                const request = ++latest;
                const service = form.querySelector('input[name="service"]:checked')?.value;
                if (!service || notes.value.trim() === '') {
                    show(null);
                    return;
                }
                try {
                    const res = await fetch('/api/service-check', {
                        method: 'POST',
                        headers: { Accept: 'application/json' },
                        body: new URLSearchParams({ service, notes: notes.value }),
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    if (request === latest) show(data.suggestion);
                } catch { /* offline: the server checks on submit */ }
            };
            notes.addEventListener('input', () => {
                clearTimeout(timer);
                timer = setTimeout(check, 500);
            });
            form.querySelectorAll('input[name="service"]').forEach((radio) => radio.addEventListener('change', check));
            switchBtn.addEventListener('click', () => {
                const radio = [...form.querySelectorAll('input[name="service"]')].find((r) => r.value === suggestion?.slug);
                if (!radio) return;
                radio.checked = true;
                radio.focus();
                check();
            });
            form.addEventListener('submit', (e) => {
                if (!suggestion) return;
                e.preventDefault();
                notes.focus();
                box.scrollIntoView({ block: 'center' });
            });
            if (notes.value) check();
        }

        dateInput?.addEventListener('change', load);
        if (dateInput?.value) load();

        /* Saved vehicle: hide the manual make/model/year/plate fields when one is chosen */
        const vehicleSelect = form.querySelector('[data-vehicle-select]');
        const vehicleFields = form.querySelector('[data-vehicle-fields]');
        if (vehicleSelect && vehicleFields) {
            const sync = () => {
                const usingSaved = vehicleSelect.value !== '';
                vehicleFields.querySelectorAll('.field').forEach((field) => {
                    const input = field.querySelector('input');
                    if (!input || input.name === 'mileage') return; // mileage can still be updated
                    field.hidden = usingSaved;
                    input.disabled = usingSaved;
                });
            };
            vehicleSelect.addEventListener('change', sync);
            sync();
        }
    }
})();
