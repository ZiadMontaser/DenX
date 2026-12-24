/* Calendars, the list of today, and the times of visits. */
window.DenX = window.DenX || {};
(function ($, DenX) {
    'use strict';

    // Calendars ------------------------------------------------------------------

    /** Calendar times carry no time zone; read them as the clinic's local time. */
    function localTime(time) {
        return moment(time.toArray());
    }

    var STATE_NAMES = { 'visit-upcoming': 'Upcoming', 'visit-now': 'Waiting', 'visit-missed': 'Not seen', 'visit-done': 'Done' };

    function visitState(event) {
        var now = moment(), start = localTime(event.start);
        var end = event.end ? localTime(event.end) : moment(start).endOf('day');
        if (event.done !== 0) {
            return 'visit-done';
        }
        return start.isAfter(now) ? 'visit-upcoming' : (end.isAfter(now) ? 'visit-now' : 'visit-missed');
    }

    /** The month, week, day or list view this person used last. */
    function lastView(name) {
        try {
            if (name) {
                localStorage.setItem('denx-view', name);
            }
            return localStorage.getItem('denx-view') || 'month';
        } catch (e) {
            return 'month'; // storage is switched off
        }
    }

    /** Main calendar: as high as the window, with the number of visits in the legend. */
    function mainCalendarOptions(options) {
        return calendarOptions($.extend({
            defaultView: lastView(),
            nowIndicator: true,
            scrollTime: '08:00:00',
            viewRender: function (view) { lastView(view.name); },
            height: function () {
                return Math.max(480, $(window).height() - $('#calendar').offset().top - $('.legend').outerHeight(true) - 28);
            },
            header: { left: 'prev,next,today', center: 'title', right: 'month,agendaWeek,agendaDay,listMonth' },
            weekNumbers: true,
            eventAfterAllRender: function (view) {
                var counts = {};
                $('#calendar').fullCalendar('clientEvents').forEach(function (event) {
                    if (event.start >= view.intervalStart && event.start < view.intervalEnd) {
                        var state = visitState(event);
                        counts[state] = (counts[state] || 0) + 1;
                    }
                });
                $('[data-count]').each(function () { $(this).text(counts[$(this).data('count')] || 0); });
            }
        }, options));
    }

    function calendarOptions(options) {
        return $.extend({
            themeSystem: 'standard',
            eventLimit: true,
            header: { left: 'prev,next,today', center: 'title', right: 'month,list' },
            businessHours: [
                { dow: [0, 1, 2, 3, 6], start: '08:00', end: '18:00' }, // Saturday to Wednesday
                { dow: [4, 5], start: '10:00', end: '16:00' }           // Thursday and Friday
            ],
            eventRender: function (event, element) {
                var state = visitState(event);
                element.addClass(state).attr('title', [
                    event.start.format('HH:mm') + ' ' + event.title, STATE_NAMES[state], event.comment
                ].filter(Boolean).join('\n'));
            }
        }, options);
    }

    /** Open the "new visit" dialog for a day, and a time if one was clicked. */
    function bookAt(date) {
        $('#date').val(date.format('YYYY-MM-DD'));
        $('#start').val(date.hasTime && date.hasTime() ? date.format('HH:mm') : '');
        $('#addModal').modal('show');
    }

    /** When a visit is booked for, in words. Empty boxes mean today and now. */
    function bookingTime() {
        var date = $('#date').val(), start = $('#start').val();
        var when = moment((date || moment().format('YYYY-MM-DD')) + ' ' + (start || moment().format('HH:mm')), 'YYYY-MM-DD HH:mm', true);
        if (!when.isValid()) {
            return 'the date is not valid';
        }
        if (!date && !start) {
            return 'now';
        }
        return (when.isSame(moment(), 'day') ? 'today' : when.format('ddd D MMM YYYY')) + ' at ' + when.format('HH:mm')
            + (when.isBefore(moment().subtract(5, 'minutes')) ? ' (in the past)' : '');
    }

    /** Today's visits beside the calendar. Returns the function that reloads them. */
    function todayPanel(url, open, withDentist) {
        var shown = '';
        function item(visit) {
            var state = visitState(visit);
            return $('<button type="button" class="today-visit">').addClass(state).append(
                $('<span class="today-time">').text(visit.start.format('HH:mm')),
                $('<span class="today-name" dir="auto">').text(visit.patient),
                $('<span class="today-note" dir="auto">').text((withDentist ? visit.dentistName + ' \u00b7 ' : '') + STATE_NAMES[state])
            ).on('click', function () { open(visit); });
        }
        function show(list) {
            var today = moment().format('YYYY-MM-DD');
            var visits = list.filter(function (visit) { return visit.start.slice(0, 10) === today; }).map(function (visit) {
                return $.extend({}, visit, {
                    start: $.fullCalendar.moment.parseZone(visit.start.replace(' ', 'T')), end: $.fullCalendar.moment.parseZone(visit.end.replace(' ', 'T'))
                });
            }).sort(function (a, b) { return a.start - b.start; });
            // Redrawing for no reason would take the keyboard focus away.
            var now = JSON.stringify([list, visits.map(visitState)]);
            if (now === shown) {
                return;
            }
            shown = now;
            var open = visits.filter(function (visit) { return visit.done === 0; }), done = visits.filter(function (visit) { return visit.done !== 0; });
            $('#today-count').text(visits.length ? done.length + ' of ' + visits.length + ' done' : '');
            var $list = $('#today').empty().append(open.map(item));
            if (!visits.length) {
                $list.append($('<p class="hint">').text('No visits today.'));
            } else if (!open.length) {
                $list.append($('<p class="hint">').text('Everyone has been seen.'));
            }
            if (done.length) {
                $list.append($('<h3>').text('Done'), done.map(item));
            }
        }
        return function () {
            $.ajax({
                url: url, type: 'POST', dataType: 'json', quiet: true,
                data: { start: moment().format('YYYY-MM-DD'), end: moment().add(1, 'day').format('YYYY-MM-DD') }
            }).done(show);
        };
    }

    /** The dialog with one day, opened by clicking on a day. Returns the function that opens it. */
    function dayDialog(options) {
        var day = null, $calendar = $('#modal-calendar');
        $calendar.fullCalendar(calendarOptions($.extend({
            header: { left: 'prev,next,today', center: 'title', right: 'addEventButton' },
            defaultView: 'agendaDay',
            allDaySlot: false,
            scrollTime: '08:00:00',
            customButtons: {
                addEventButton: {
                    text: 'New visit',
                    click: function () { bookAt($calendar.fullCalendar('getDate').stripTime()); }
                }
            },
            dayClick: bookAt
        }, options)));
        $('#myModal').on('shown.bs.modal', function () {
            $calendar.fullCalendar('render');
            $calendar.fullCalendar('gotoDate', day);
            $calendar.fullCalendar('refetchEvents');
            // It was hidden when the calendar tried to scroll to the opening hour.
            var opening = $calendar.find('tr[data-time="08:00:00"]')[0];
            if (opening) {
                $calendar.find('.fc-time-grid-container').scrollTop(opening.offsetTop);
            }
        });
        return function (date) {
            if (date.hasTime()) {
                return bookAt(date); // a time was clicked in the week or day view
            }
            day = date;
            $('#myModal').modal('show');
        };
    }

    /** Event source that loads only the days on screen. */
    function events(url, data) {
        return { url: url, type: 'POST', data: data || {}, quiet: true };
    }

    /** Show a calendar with a fixed list of visits. */
    function showEvents($calendar, list) {
        $calendar.fullCalendar('removeEventSources');
        $calendar.fullCalendar('addEventSource', list);
        $calendar.fullCalendar('render'); // it may have been hidden until now
    }

    /** Date, start and end of a visit as the form fields need them. */
    function visitTimes(event) {
        return {
            date: event.start.format('YYYY-MM-DD'),
            start: event.start.format('HH:mm'),
            end: event.end ? event.end.format('HH:mm') : '23:59'
        };
    }

    /**
     * Keep calendars current: every 5 seconds while the page is on screen, and
     * every 5 minutes in the background so the session stays alive.
     */
    function keepFresh(refresh) {
        var last = Date.now();
        setInterval(function () {
            if (!document.hidden || Date.now() - last > 300000) {
                last = Date.now();
                refresh();
            }
        }, 5000);
    }

    $.extend(DenX, {
        bookingTime: bookingTime, calendarOptions: calendarOptions, dayDialog: dayDialog, events: events, keepFresh: keepFresh,
        localTime: localTime, mainCalendarOptions: mainCalendarOptions, showEvents: showEvents, todayPanel: todayPanel, visitTimes: visitTimes
    });
})(jQuery, window.DenX);
