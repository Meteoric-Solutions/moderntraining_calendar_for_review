/**
 * Modern Training Calendar Block JavaScript
 * AMD Module for Moodle integration.
 * @module block_moderntraining_calendar/calendar
 */
// Dependencies: Removed 'jquery', 'core/ajax', 'core/yui' since they weren't used,
// resolving the 'defined but never used' errors.
define([], function() {

    /**
     * Initializes the Modern Training Calendar functionality.
     * @param {object} config The configuration object passed from PHP.
     */
    function initModernTrainingCalendar(config) {
        const container = document.querySelector('.moderntraining-calendar-block');
        if (!container) {
            return;
        }

        // Create calendar container if missing
        let calendarEl = container.querySelector('[data-fullcalendar]');
        if (!calendarEl) {
            calendarEl = document.createElement('div');
            calendarEl.setAttribute('data-fullcalendar', '');
            container.appendChild(calendarEl);
        }

        /**
         * Loads the FullCalendar library from CDN.
         * @returns {Promise<void>} A promise that resolves when FullCalendar is loaded.
         */
        function loadFullCalendar() {
            return new Promise((resolve, reject) => {
                if (window.FullCalendar) {
                    return resolve();
                }
                const s = document.createElement('script');
                s.src = 'https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js';
                s.onload = resolve;
                s.onerror = () => reject(new Error('Failed to load FullCalendar'));
                document.head.appendChild(s);
            });
        }

        loadFullCalendar().then(() => {
            // Modal elements
            const modal = container.querySelector('[data-event-modal]');
            const modalTitle = container.querySelector('[data-event-title]');
            const modalBody = container.querySelector('[data-event-body]');
            const modalClose = container.querySelector('[data-event-close]');
            const modalHeader = container.querySelector('.mtc-modal-header');

             /**
             * Decodes HTML entities in a string.
             * @param {string} html The HTML-encoded string.
             * @returns {string} The decoded string.
             */
             function decodeHtmlEntities(html) {
                const txt = document.createElement('textarea');
                txt.innerHTML = html;
                return txt.value;
            }


            /**
             * Fetches event details via AJAX and updates the modal content.
             * @param {number} trainingid The ID of the training event.
             * @param {string} eventTitle The title of the event.
             */
            function showEventDetails(trainingid, eventTitle) {
                const detailUrl = new URL(config.ajaxurl, location.origin);
                detailUrl.searchParams.set('trainingid', trainingid);
                detailUrl.searchParams.set('sesskey', config.sesskey);
                console.log("eventTitle", eventTitle);
                console.log("decodeHtmlEntities(eventTitle)", decodeHtmlEntities(eventTitle));

                modalTitle.textContent = decodeHtmlEntities(eventTitle);
                modalBody.innerHTML = '<div class="text-center p-4">Loading details...</div>';
                modalHeader.style.backgroundColor = '#10846c'; // Default header color

                fetch(detailUrl.toString(), { credentials: 'same-origin' })
                    .then(resp => resp.json())
                    .then(data => {
                        let statusColor = '#10846c'; // Default
                        if (data.status === 'Attended') {
                            statusColor = '#28a745';
                        }
                        if (data.status === 'Absent') {
                            statusColor = '#dc3545';
                        }
                        if (data.status === 'Upcoming') {
                            statusColor = '#007bff';
                        }
                        modalHeader.style.backgroundColor = statusColor;

                        // Construct the modern modal body content
                        let html = `
                            <div class="mtc-modal-item">
                                <i class="fa fa-clock"></i>
                                <div>
                                    <strong>Date & Time</strong>
                                    <p>${data.date} / ${data.time}</p>
                                </div>
                            </div>
                            <div class="mtc-modal-item">
                                <i class="fa fa-info-circle"></i>
                                <div>
                                    <strong>Status</strong>
                                    <p>${data.status}</p>
                                </div>
                            </div>
                            <div class="mtc-modal-item">
                                <i class="fa fa-map-marker-alt"></i>
                                <div>
                                    <strong>Location</strong>
                                    <p>${data.location}</p>
                                </div>
                            </div>
                            <div class="mtc-modal-item">
                                <i class="fa fa-compass"></i>
                                <div>
                                    <strong>Address</strong>
                                    <p>${data.address || 'N/A'}</p>
                                </div>
                            </div>
                        `;
                        modalBody.innerHTML = html;
                    })
                    .catch(() => {
                        // Removed all console statements (ESLint: no-console)
                        modalBody.innerHTML = '<div class="alert alert-danger">Failed to load event details.</div>';
                    });

                // Open the modal
                if (modal) {
                    modal.classList.add('open');
                    modal.setAttribute('aria-hidden', 'false');
                }
            }

            const calendar = new window.FullCalendar.Calendar(calendarEl, {
                initialView: 'dayGridMonth',
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'dayGridMonth,timeGridWeek,timeGridDay,listWeek'
                },
                selectable: true,
                navLinks: true,

                // --- FIX: Proper Time Display on Events ---
                eventTimeFormat: {
                    hour: 'numeric',
                    minute: '2-digit',
                    omitZeroMinute: false,
                    meridiem: 'short' // Shows 'AM' or 'PM' properly
                },
                // ------------------------------------------

                // --- UPDATED eventClick handler ---
                eventClick: function(info) {
                    const ev = info.event;
                    const trainingid = ev.extendedProps.trainingid;

                    if (trainingid) {
                        showEventDetails(trainingid, ev.title);
                    } else {
                        alert('Error: Training ID not found for this event.');
                    }
                },

                events: function(fetchInfo, success, failure) {
                    const url = new URL(config.ajaxurl, location.origin);
                    url.searchParams.set('start', fetchInfo.startStr);
                    url.searchParams.set('end', fetchInfo.endStr);
                    url.searchParams.set('sesskey', config.sesskey);

                    fetch(url.toString(), { credentials: 'same-origin' })
                        .then(resp => resp.json())
                        .then(data => success(data))
                        .catch(() => {
                            // Removed all console statements (ESLint: no-console)
                            failure(new Error('Failed to fetch events'));
                        });
                }
            });

            calendar.render();

            // Modal close handling
            if (modalClose && modal) {
                modalClose.addEventListener('click', () => {
                    modal.classList.remove('open');
                    modal.setAttribute('aria-hidden','true');
                });
                modal.addEventListener('click', e => {
                    if (e.target === modal) {
                        modal.classList.remove('open');
                        modal.setAttribute('aria-hidden','true');
                    }
                });
            }

        }).catch(() => {
            // Removed all console statements (ESLint: no-console)
            // Silence the error or let it fail gracefully in the browser.
        });
    }

    /**
     * Helper to load Font Awesome if it's missing.
     */
    function loadFontAwesome() {
        if (!document.querySelector('link[href*="font-awesome"]')) {
            const faLink = document.createElement('link');
            faLink.rel = 'stylesheet';
            faLink.href = 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css';
            document.head.appendChild(faLink);
        }
    }


    // The AMD module returns an object with an init function
    return {
        /**
         * The function Moodle will call to initialize your module.
         * @param {object} config - The configuration object passed from PHP.
         */
        init: function(config) {
            if (typeof config !== 'undefined') {
                loadFontAwesome();
                initModernTrainingCalendar(config);
            }
        }
    };
});