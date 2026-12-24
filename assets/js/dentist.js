/* Dentist: own calendar and the clinical record of each visit. */
$(function () {
    'use strict';

    var esc = DenX.escapeHtml;
    var visit = null;      // the visit open in the dialog
    var loaded = {};       // which notes of that visit have arrived
    var locked = false;    // visits older than two days are read-only (Ctrl+Q unlocks)
    var patient = null;    // chosen in the "new visit" dialog
    var listedPatient = null, listedRow = null;

    // Clinical notes: one per visit ---------------------------------------------------
    // The keys are the ids of the dialog's footers. kind and the names of the
    // fields are those of app/records.php, in the order of the table's columns.

    var NOTES = {
        comp: { table: '#dtcomp', kind: 'complaints', fields: { complaint: '#tComplaint', frequency: '#tFrequency', duration: '#tDuration' } },
        vit: { table: '#dtvit', kind: 'vital_signs', fields: { temp: '#tTemp', gcs: '#tGCS', pulse: '#tPulse', resp: '#tResp', bp_sys: '#tBPS', bp_dia: '#tBPD' } },
        tp: { table: '#dttp', kind: 'treatment_plan', fields: { plan: '#tTP', advice: '#tFUA' } },
        exa: { table: '#dtexa', kind: 'examination', fields: { dental: '#tDental', intra_oral: '#tIntra', extra_oral: '#tExtra', findings: '#tFindings', procedures: '#tProcedures', omfs: '#tOMFS', orthodontic: '#tOrthodontic' } },
        soc_hist: { table: '#dtsoc_hist', kind: 'social_history', fields: { family: '#tFamily', status: '#tStatus', travel: '#tTravel' } },
        med_hist: { table: '#dtmed_hist', kind: 'medical_history', fields: { medication: '#tMedication', allergies: '#tAllergies' } }
    };

    // Lists: any number of rows per visit. The server appends the row id.

    var LISTS = {
        diag: { table: '#dtDiag', kind: 'diagnosis', name: 'diagnosis', fields: { tooth: '#tooth', diagnosis: '#dia', comment: '#dComment' } },
        surg: { table: '#dtSur', kind: 'management', name: 'management', fields: { tooth: '#stooth', management: '#sur', price: '#sprice', comment: '#sComment' } },
        pres: { table: '#dtpres', kind: 'prescription', name: 'medicine', fields: { medicine: '#med', mg: '#mg', dose: '#dose', comment: '#pComment' } }
    };

    $.each($.extend({}, NOTES, LISTS), function (key, item) {
        // The few entries of one visit do not need a search box.
        item.dt = $(item.table).DataTable({ lengthChange: false, info: false, pageLength: 5, searching: key in NOTES });
    });

    /** Note in the menu which sections have something recorded for this visit. */
    function mark(key, text) {
        $('#editModal a[data-footer="' + key + '"]').attr('data-mark', text || null);
    }

    function show(item, rows) {
        item.dt.clear().rows.add(rows).columns.adjust().draw();
    }

    /** The inputs of a note or list, to mark them as saved. */
    function inputs(item) {
        return $.map(item.fields, function (input) { return input; }).join(',');
    }

    // Show in the menu where something typed is not saved yet.
    $(document).on('denx:unsaved', function () {
        $('#editModal .visit-nav a').each(function () {
            var unsaved = $($(this).attr('href')).find('.is-unsaved').length > 0;
            $(this).toggleClass('has-unsaved', unsaved).attr('title', unsaved ? 'Not saved yet' : null);
        });
    });

    /** Ignore answers that arrive after another visit was opened. */
    function forThisVisit(callback) {
        var asked = visit;
        return function (response) {
            if (visit === asked) {
                callback(response);
            }
        };
    }

    function loadNote(key, fillFields) {
        var note = NOTES[key];
        return DenX.post('api/notes/list.php', { kind: note.kind, patientId: visit.pid }).done(forThisVisit(function (rows) {
            var own = rows.filter(function (row) { return row[row.length - 1] === visit.id; })[0];
            show(note, rows);
            mark(key, own ? '\u2713' : '');
            if (!fillFields) {
                return;
            }
            // Show what is already recorded for this visit, so that saving
            // again edits it instead of blanking the other fields.
            Object.keys(note.fields).forEach(function (field, i) {
                $(note.fields[field]).val(own ? own[i + 1] : '');
            });
            loaded[key] = true;
        }));
    }

    function loadList(key) {
        return DenX.post('api/items/list.php', { kind: LISTS[key].kind, visitId: visit.id }).done(forThisVisit(function (rows) {
            show(LISTS[key], rows);
            mark(key, rows.length);
        }));
    }

    function loadTotal() {
        DenX.post('api/visits/total.php', { visitId: visit.id }).done(forThisVisit(function (total) {
            $('#Epayment').val(total);
        }));
    }

    function readFields(item) {
        var fields = { kind: item.kind, visitId: visit.id };
        $.each(item.fields, function (field, input) { fields[field] = $.trim($(input).val()); });
        return fields;
    }

    function isEmpty(item) {
        return Object.keys(item.fields).every(function (field) { return $.trim($(item.fields[field]).val()) === ''; });
    }

    function saveNote(key) {
        if (isEmpty(NOTES[key])) {
            return DenX.toast('There is nothing to save.', 'danger');
        }
        if (!loaded[key]) {
            return DenX.toast('Still loading, please try again in a moment.', 'danger');
        }
        return DenX.post('api/notes/save.php', readFields(NOTES[key])).done(forThisVisit(function () {
            DenX.saved(inputs(NOTES[key]));
            loadNote(key, false);
            markDone();
            DenX.toast('Saved.');
        }));
    }

    function saveItem(key) {
        var list = LISTS[key];
        if (isEmpty(list)) {
            return DenX.toast('There is nothing to save.', 'danger');
        }
        return DenX.post('api/items/add.php', readFields(list)).done(forThisVisit(function () {
            $(inputs(list)).val('').data('initial', '');
            DenX.saved(inputs(list));
            DenX.focusOn(inputs(list).split(',')[0]); // ready for the next one
            loadList(key).done(loadTotal);
            markDone();
            DenX.toast('Saved.');
        }));
    }

    function clearList(key) {
        if (confirm('Delete every ' + LISTS[key].name + ' entry of this visit?')) {
            return DenX.post('api/items/clear.php', { kind: LISTS[key].kind, visitId: visit.id }).done(forThisVisit(function () {
                loadList(key).done(loadTotal);
            }));
        }
    }

    /** The server marks a visit as done as soon as anything is recorded. */
    function markDone() {
        visit.done = 1;
        $('#Edate, #Estart').prop('disabled', true);
        refresh();
    }

    function mayDelete() {
        if (locked) {
            DenX.toast('This visit is more than two days old and can no longer be changed.', 'danger');
        }
        return !locked;
    }

    $.each(LISTS, function (key, list) {
        DenX.onRightClick(list.dt, function (row) {
            if (mayDelete() && confirm('Delete "' + row[1] + '"?')) {
                DenX.post('api/items/delete.php', { kind: list.kind, id: row[row.length - 1] }).done(forThisVisit(function () {
                    loadList(key).done(loadTotal);
                }));
            }
        }, function () { return 'Delete'; });
    });
    DenX.onRightClick(NOTES.comp.dt, function (row) {
        if (row[4] !== visit.id) {
            return DenX.toast('This complaint belongs to another visit. Open that visit to delete it.', 'danger');
        }
        if (mayDelete() && confirm('Delete this complaint?')) {
            DenX.post('api/notes/delete-complaint.php', { visitId: row[4], complaint: row[1] }).done(forThisVisit(function () {
                loadNote('comp', true);
            }));
        }
    }, function (row) { return visit && row[4] === visit.id ? 'Delete' : ''; });

    // Visit dialog ------------------------------------------------------------------------

    function setLocked(value) {
        locked = value;
        // Printing stays possible.
        $('#editModal .modal-footer').not('#pres3, #pres4, #ap').find('button').prop('disabled', locked);
        $('#locked-note').toggle(locked);
    }

    function openVisit(event, tab) {
        if (!DenX.mayDiscard('#editModal')) {
            return;
        }
        var times = DenX.visitTimes(event);
        visit = event;
        loaded = {};
        $('#visit-title').text(event.patient);
        $('#visit-meta').text(event.start.format('ddd D MMM YYYY, HH:mm'));
        $('#ent').val(event.payment);
        $('#Edate').val(times.date);
        $('#Estart').val(times.start);
        $('#Eend').val(times.end);
        $('#EComment').val(event.comment);
        $('#Epayment').val('');
        $('#Edate, #Estart').prop('disabled', event.done !== 0);
        setLocked(moment().diff(DenX.localTime(event.start), 'days') >= 2);

        // Never leave the previous patient's details on screen.
        $('#editModal .tab-pane').not('#piz').find('input, textarea').val('');
        $('.patient-field').val('');
        $.each($.extend({}, NOTES, LISTS), function (key, item) {
            show(item, []);
            mark(key, '');
        });

        $('#editModal').modal('show');
        $('#editModal a[href="' + (tab || '#piz') + '"]').tab('show');

        DenX.post('api/patients/details.php', { patientId: event.pid }).done(forThisVisit(function (details) {
            ['name', 'phone', 'sex', 'birthdate', 'address', 'ssn', 'nationality', 'comment'].forEach(function (key) {
                $('#pp-' + key).val(details[key]);
            });
            var born = moment(details.birthdate, 'YYYY-MM-DD', true);
            $('#visit-meta').text([
                event.start.format('ddd D MMM YYYY, HH:mm'), born.isValid() ? moment().diff(born, 'years') + ' years old' : '', details.sex, details.phone
            ].filter(Boolean).join('  \u00b7  '));
        }));
        loadTotal();
        Object.keys(NOTES).forEach(function (key) { loadNote(key, true); });
        Object.keys(LISTS).forEach(loadList);
    }

    function saveVisit() {
        var date = $('#Edate').val(), start = $('#Estart').val();
        if (!date || !start) {
            return DenX.toast('Choose a date and a start time.', 'danger');
        }
        return DenX.post('api/visits/edit.php', {
            visitId: visit.id, start: date + ' ' + start, end: date + ' ' + $('#Eend').val(), comment: $('#EComment').val()
        }).done(function () {
            DenX.saved('#piz .is-unsaved');
            $('#editModal').modal('hide'); // asks first if another section is not saved
            refresh();
            if (listedPatient !== null) {
                showPatientVisits();
            }
            DenX.toast('Visit saved.');
        });
    }

    // Each tab has its own footer with buttons (data-footer).
    $('#editModal a[data-toggle="tab"]').on('shown.bs.tab', function () {
        var onShow = $(this).data('show'), footer = $(this).data('footer');
        $('#editModal .modal-footer').hide();
        if (footer) {
            $('#' + footer).show();
        }
        // Tables created while hidden have the wrong column widths.
        $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
        if (onShow) {
            documents[onShow]();
        } else if (NOTES[footer] || LISTS[footer]) {
            DenX.focusOn(inputs(NOTES[footer] || LISTS[footer]).split(',')[0]);
        }
    });

    $(document).on('keydown', function (event) {
        if (event.ctrlKey && event.keyCode === 81) {
            setLocked(false);
        }
    });

    // Printed documents ------------------------------------------------------------------------

    function rows(key) {
        return LISTS[key].dt.rows().data().toArray();
    }

    function names(key) {
        return rows(key).map(function (row) { return row[1]; }).join(' and ');
    }

    /** Text boxes with data-copy="#x" are shown in the document at #x. */
    function fill(input, value) {
        $(input).val(value).trigger('change');
    }

    $('[data-copy]').on('change input', function () {
        $($(this).data('copy')).text($(this).val());
    });

    function updateWords() {
        var sex = $('#slsex').val();
        $('#slfile .he').text(sex === 'Male' ? 'he' : sex === 'Female' ? 'she' : 'the patient');
        $('#slfile .him').text(sex === 'Male' ? 'him' : sex === 'Female' ? 'her' : 'the patient');
    }
    $('#slsex').on('change', updateWords);

    function updateSickLeaveEnd() {
        var days = parseInt($('#sld').val(), 10), start = moment($('#slstart').val(), 'YYYY-MM-DD', true);
        fill('#slend', days > 0 && start.isValid() ? start.add(days - 1, 'days').format('YYYY-MM-DD') : '');
    }
    $('#sld, #slstart').on('change input', updateSickLeaveEnd);

    function line(label, value) {
        return label + ': ' + esc(value) + '<br>';
    }

    var documents = {
        prescription: function () {
            var html = "<h4 style='margin-top: 10px'>Alkamil dental clinic</h4><h4>C.R no. :1268338</h4><h4>Prescription:</h4>"
                + '<table class="table table-bordered"><thead><tr><th>Medicine</th><th>Concentration</th><th>Dose</th></tr></thead><tbody>';
            rows('pres').forEach(function (row) {
                html += '<tr><td>' + esc(row[0]) + '</td><td>' + esc(row[1]) + '</td><td>' + esc(row[2]) + '</td></tr>';
            });
            $('#prpes').html(html + '</tbody></table><br><h4>clinic stamp</h4>');
        },
        sickLeave: function () {
            fill('#slname', $('#pp-name').val());
            fill('#slsex', $('#pp-sex').val());
            fill('#slstart', moment().format('YYYY-MM-DD'));
            fill('#sldiag', names('diag'));
            fill('#sldn', names('surg'));
        },
        attendance: function () {
            fill('#aname', $('#pp-name').val());
            fill('#astart', $('#Estart').val());
            fill('#aend', moment().format('HH:mm'));
            fill('#adate', moment().format('YYYY-MM-DD'));
        },
        report: function () {
            function atTooth(row) {
                return esc(row[1]) + (row[0] ? ' at tooth: ' + esc(row[0]) : '') + '<br>';
            }
            $('#visr').html('<h4><u>Patient data:</u></h4>' + line('Name', $('#pp-name').val()) + line('Phone', $('#pp-phone').val())
                + line('Sex', $('#pp-sex').val()) + line('Birthdate', $('#pp-birthdate').val()) + line('Address', $('#pp-address').val())
                + line('Nationality', $('#pp-nationality').val()) + line('SSN', $('#pp-ssn').val())
                + '<br><h4><u>Visit date:</u></h4>' + esc($('#Edate').val() + ' ' + $('#Estart').val()) + '<br>');
            $('#diar').html('<br><h4><u>Diagnosis:</u></h4>' + rows('diag').map(atTooth).join(''));
            $('#manr').html('<br><h4><u>Management:</u></h4>' + rows('surg').map(atTooth).join(''));
            $('#prer').html('<br><h4><u>Prescription:</u></h4>' + rows('pres').map(function (row) {
                return esc(row[0]) + ' ' + (row[1] ? esc(row[1]) + 'mg ' : '') + esc(row[2]) + '<br>';
            }).join(''));
        },
        earlierVisits: function () {
            DenX.post('api/visits/of-patient.php', { patientId: visit.pid }).done(forThisVisit(function (list) {
                DenX.showEvents($('#previous-visits-calendar'), list);
            }));
        }
    };

    function printPaymentReport() {
        var html = '<caption>Payment report</caption><thead><tr><th>Item</th><th>Price</th></tr></thead><tbody>'
            + '<tr><td>Entry fees</td><td>' + esc($('#ent').val()) + '</td></tr>';
        rows('surg').forEach(function (row) {
            html += '<tr><td>' + esc(row[1]) + (row[0] ? ' @ tooth: ' + esc(row[0]) : '') + '</td><td>' + esc(row[2]) + '</td></tr>';
        });
        $('#payrep').html(html + '</tbody>');
        printJS('payrep', 'html');
    }

    function printDocument(id) {
        printJS({ printable: id, type: 'html', css: 'assets/css/print_page.css' });
    }

    // Suggestions while typing ----------------------------------------------------------------------

    function suggest(kind, lists) {
        DenX.post('api/suggestions.php', { 'for': kind }).done(function (values) {
            $(lists).html(values.map(function (value) { return '<option value="' + esc(value) + '">'; }).join(''));
        });
    }
    suggest('medicine', '#medmed');
    suggest('diagnosis', '#diadia');
    suggest('management', '#sursur');
    suggest('tooth', '#toto1, #toto2');

    // New visit and patient list -----------------------------------------------------------------------

    var patientPicker = DenX.picker(DenX.serverTable('#patients', 'api/patients/table.php', DenX.patientSearch), function (row) {
        patient = row;
        $('#chosen-patient').text(row ? row[1] : 'none');
        showSummary();
    });

    function showSummary() {
        $('#booking-summary').text(patient ? patient[1] + ', ' + DenX.bookingTime() : 'Choose a patient.');
    }
    $('#addModal').on('show.bs.modal input change', showSummary);

    function addVisit() {
        var date = $('#date').val() || moment().format('YYYY-MM-DD');
        var start = $('#start').val() || moment().format('HH:mm');
        if (!patient) {
            return DenX.toast('Choose a patient first.', 'danger');
        }
        var what = $('#booking-summary').text();
        return DenX.post('api/visits/add.php', {
            patientId: patient[0], start: date + ' ' + start, end: date + ' 23:59:59', comment: $('#comment').val()
        }).done(function () {
            DenX.closeDialog('#addModal');
            refresh();
            if (listedPatient !== null) {
                showPatientVisits();
            }
            DenX.toast('Visit saved: ' + what + '.');
        });
    }

    $('#addModal').on('hidden.bs.modal', function () {
        patientPicker.clear();
        $('#date, #start, #comment').val('');
    });

    var listTable = DenX.serverTable('#disp-patients', 'api/patients/table.php', DenX.patientSearch);

    $('#disp-patients tbody').on('click', 'tr', function () {
        var row = listTable.row(this).data();
        if (row) {
            listedPatient = row[0];
            listedRow = row;
            $('#patients-title').text('Visits of ' + row[1]);
            showPatientVisits();
        }
    });

    function showPatientVisits() {
        return DenX.post('api/visits/of-patient.php', { patientId: listedPatient }).done(function (list) {
            $('#pt').hide();
            $('#patient-visits, #patient-back, #patient-book').show();
            DenX.showEvents($('#disp-patient-calendar'), list);
        });
    }

    function showPatientList() {
        listedPatient = null;
        $('#patients-title').text('Patients');
        $('#pt').show();
        $('#patient-visits, #patient-back, #patient-book').hide();
    }
    $('#pModal').on('hidden.bs.modal', showPatientList);

    // Calendars --------------------------------------------------------------------------------------------

    var ALL_VISITS = { listAllYears: { type: 'list', buttonText: 'All visits', visibleRange: { start: '1980-01-01', end: '2230-01-01' } } };

    function openRecord(event) {
        openVisit(event, '#piz2');
    }

    $('#disp-patient-calendar').fullCalendar(DenX.calendarOptions({
        defaultView: 'listAllYears',
        header: { left: 'prev,next,today', center: 'title', right: 'listAllYears,month,list' },
        views: ALL_VISITS,
        eventClick: openRecord,
        eventRender: null
    }));

    $('#previous-visits-calendar').fullCalendar(DenX.calendarOptions({
        defaultView: 'listAllYears',
        header: false,
        views: ALL_VISITS,
        listDayFormat: false,
        listDayAltFormat: false,
        eventClick: openRecord,
        // One line per visit: the date and what was done.
        eventRender: function (event, element) {
            var done = event.surgeries.map(function (surgery) {
                return '<tr><td>' + esc(surgery.tooth || 'Unknown') + '</td><td>' + esc(surgery.surgery) + '</td><td>' + esc(surgery.comment) + '</td></tr>';
            }).join('');
            element.html('<td>' + event.start.format('ddd DD/MM/YYYY') + '</td><td>'
                + (done ? '<table class="earlier-visits"><tbody>' + done + '</tbody></table>' : 'No treatments recorded') + '</td>');
        }
    }));

    var openDay = DenX.dayDialog({ events: DenX.events('api/visits/calendar.php'), eventClick: function (event) { openVisit(event); } });

    $('#calendar').fullCalendar(DenX.mainCalendarOptions({
        events: DenX.events('api/visits/calendar.php'),
        dayClick: openDay,
        eventClick: function (event) { openVisit(event); }
    }));

    var loadToday = DenX.todayPanel('api/visits/calendar.php', function (event) { openVisit(event); }, false);

    function refresh() {
        loadToday();
        $('#calendar').fullCalendar('refetchEvents');
        if ($('#myModal').hasClass('in')) {
            $('#modal-calendar').fullCalendar('refetchEvents');
        }
    }

    // Buttons ---------------------------------------------------------------------------------------------------

    DenX.actions({
        'add-visit': addVisit,
        'patient-list': showPatientList,
        'book-listed': function () {
            patientPicker.choose(listedRow);
            $('#addModal').modal('show');
        },
        'save-visit': saveVisit,
        'save-note': function () { return saveNote($(this).closest('.modal-footer').attr('id')); },
        'save-item': function () { return saveItem($(this).closest('.modal-footer').attr('id')); },
        'clear-items': function () { return clearList($(this).closest('.modal-footer').attr('id')); },
        'print-prescription': function () { documents.prescription(); printDocument('prpes'); },
        'print-sick-leave': function () { printDocument('slfile'); },
        'print-attendance': function () { printDocument('afile'); },
        'print-report': function () { printDocument('viz4'); },
        'print-payment': printPaymentReport,
        'clear-sick-leave': function () {
            $('#viz3 input').each(function () { fill(this, ''); });
        },
        'clear-attendance': function () {
            $('#viz5 input').each(function () { fill(this, ''); });
        }
    });
    loadToday();
    DenX.keepFresh(refresh);
});
