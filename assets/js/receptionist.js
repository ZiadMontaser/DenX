/* Reception: calendar of all visits, new visits, patient details. */
$(function () {
    'use strict';

    var PATIENT_KEYS = ['name', 'phone', 'sex', 'birthdate', 'address', 'ssn', 'nationality', 'comment'];
    var patient = null, dentist = null; // chosen in the "new visit" dialog
    var newPatient = false;             // or typed in as a new patient
    var listedPatient = null, listedRow = null, listedDentist = null;

    // New visit ------------------------------------------------------------------

    var patientTable = DenX.serverTable('#patients', 'api/patients/table.php', DenX.patientSearch);
    var dentistTable = DenX.serverTable('#dentists', 'api/staff/dentists.php');

    var patientPicker = DenX.picker(patientTable, function (row) {
        patient = row;
        showChoice();
    });
    var dentistPicker = DenX.picker(dentistTable, function (row) {
        dentist = row;
        showChoice();
    });

    function showChoice() {
        $('#chosen-patient').text(newPatient ? 'New patient' : (patient ? patient[1] : 'none'));
        $('#chosen-dentist').text(dentist ? dentist[1] : 'none');
        var name = newPatient ? $.trim($('#new-name').val()) : (patient ? patient[1] : '');
        var missing = [name ? '' : 'a patient', dentist ? '' : 'a dentist'].filter(Boolean).join(' and ');
        $('#booking-summary').text(missing ? 'Choose ' + missing + '.' : name + ' with ' + dentist[1] + ', ' + DenX.bookingTime());
    }
    $('#addModal').on('show.bs.modal input change', showChoice);

    // Nobody found: carry on as a new patient with what was typed.
    patientTable.on('draw', function () {
        var typed = $.trim(patientTable.search());
        if (typed && patientTable.page.info().recordsDisplay === 0) {
            $('#patients .dataTables_empty').empty().append(
                $('<p>').text('No patient matches \u201c' + typed + '\u201d.'),
                $('<button type="button" class="btn btn-primary">').text('Add as a new patient').on('click', function () {
                    setNewPatient(true);
                    $(/^[\d\s+()-]+$/.test(typed) ? '#new-phone' : '#new-name').val(typed).addClass('is-unsaved');
                    showChoice();
                })
            );
        }
    });

    /** A clinic with one dentist does not have to choose. */
    function chooseOnlyDentist() {
        if (!dentist && dentistTable.page.info().recordsTotal === 1 && dentistTable.row(0).data()) {
            dentistPicker.choose(dentistTable.row(0).data());
        }
    }
    dentistTable.on('draw', chooseOnlyDentist);

    function setNewPatient(on) {
        newPatient = on;
        $('#new-patient-form').toggle(on);
        $('#patient-list').toggle(!on);
        $('#toggle-new-patient').text(on ? 'Choose an existing patient' : 'New patient');
        showChoice();
        if (on) {
            DenX.focusOn('#new-name');
        }
    }

    function resetNewVisit() {
        setNewPatient(false);
        patientPicker.clear();
        dentistPicker.clear();
        DenX.fillForm('new', PATIENT_KEYS);
        $('#date, #start, #payment, #comment').val('');
        patientTable.search('').draw();
        dentistTable.search('').draw();
        chooseOnlyDentist();
    }

    function saveVisit() {
        var date = $('#date').val() || moment().format('YYYY-MM-DD');
        var start = $('#start').val() || moment().format('HH:mm');
        if (!newPatient && !patient) {
            return DenX.toast('Choose a patient first.', 'danger');
        }
        if (!dentist) {
            return DenX.toast('Choose a dentist first.', 'danger');
        }
        if (!newPatient) {
            return addVisit(patient[0]);
        }
        var fields = DenX.readForm('new', PATIENT_KEYS);
        return DenX.post('api/patients/add.php', fields).then(function (id) {
            patientTable.ajax.reload();
            // If saving the visit fails, trying again must not add the patient twice.
            var added = [id, fields.name];
            DenX.saved('#new-patient-form .is-unsaved');
            setNewPatient(false);
            patientPicker.choose(added);
            return addVisit(id);
        });

        function addVisit(patientId) {
            var what = $('#booking-summary').text();
            return DenX.post('api/visits/add.php', {
                patientId: patientId, dentistId: dentist[0],
                start: date + ' ' + start, end: date + ' 23:59:59',
                payment: $('#payment').val(), comment: $('#comment').val()
            }).done(function () {
                DenX.closeDialog('#addModal');
                refresh();
                if (listedPatient !== null) {
                    showPatientVisits();
                }
                DenX.toast('Visit saved: ' + what + '.');
            });
        }
    }

    $('#addModal').on('hidden.bs.modal', resetNewVisit);

    // Patient details ---------------------------------------------------------------

    var editedPatient = null;

    $('#patients tbody').on('dblclick', 'tr', function () {
        editPatient(patientTable.row(this).data());
    });
    DenX.rowButton(patientTable, function () { return 'Edit'; }, editPatient);

    function editPatient(row) {
        if (!row) {
            return;
        }
        editedPatient = row[0];
        DenX.fillForm('edit', PATIENT_KEYS, {
            name: row[1], phone: row[2], sex: row[3], birthdate: row[4],
            address: row[5], nationality: row[6], ssn: row[7], comment: row[8]
        });
        $('#patientModal').modal('show');
    }

    function savePatient() {
        var fields = DenX.readForm('edit', PATIENT_KEYS);
        fields.id = editedPatient;
        return DenX.post('api/patients/edit.php', fields).done(function () {
            patientTable.ajax.reload(null, false);
            listTable.ajax.reload(null, false);
            DenX.closeDialog('#patientModal');
            if (patient && patient[0] === editedPatient) {
                patientPicker.choose([patient[0], fields.name]); // the booking goes on
            }
            refresh();
            DenX.toast('Patient saved.');
        });
    }

    // Visits of one patient or dentist --------------------------------------------------

    var listTable = DenX.serverTable('#disp-patients', 'api/patients/table.php', DenX.patientSearch);
    var dentistListTable = DenX.serverTable('#disp-dentists', 'api/staff/dentists.php');

    function showPatientVisits() {
        return DenX.post('api/visits/of-patient.php', { patientId: listedPatient }).done(function (list) {
            $('#pt').hide();
            $('#patient-visits, #patient-back, #patient-book').show();
            DenX.showEvents($('#disp-patient-calendar'), list);
        });
    }

    function showDentistVisits() {
        return DenX.post('api/visits/calendar.php', { dentistId: listedDentist }).done(function (list) {
            $('#dt').hide();
            $('#dentist-visits, #dentist-back').show();
            DenX.showEvents($('#disp-dentist-calendar'), list);
        });
    }

    function showPatientList() {
        listedPatient = null;
        $('#patients-title').text('Patients');
        $('#pt').show();
        $('#patient-visits, #patient-back, #patient-book').hide();
    }

    function showDentistList() {
        listedDentist = null;
        $('#dentists-title').text('Dentists');
        $('#dt').show();
        $('#dentist-visits, #dentist-back').hide();
    }

    $('#disp-patients tbody').on('click', 'tr', function () {
        var row = listTable.row(this).data();
        if (row) {
            listedPatient = row[0];
            listedRow = row;
            $('#patients-title').text('Visits of ' + row[1]);
            showPatientVisits();
        }
    });
    $('#disp-dentists tbody').on('click', 'tr', function () {
        var row = dentistListTable.row(this).data();
        if (row) {
            listedDentist = row[0];
            $('#dentists-title').text('Visits of ' + row[1]);
            showDentistVisits();
        }
    });
    $('#pModal').on('hidden.bs.modal', showPatientList);
    $('#dModal').on('hidden.bs.modal', showDentistList);

    // Edit a visit ---------------------------------------------------------------------------

    var visit = null;

    function openVisit(event) {
        var times = DenX.visitTimes(event);
        visit = event;
        $('#visit-title').text(event.patient);
        $('#Edate').val(times.date);
        $('#Estart').val(times.start);
        $('#Eend').val(times.end);
        $('#EComment').val(event.comment);
        $('#ent').val(event.payment);
        $('#Epayment').val('');
        // Once the visit has taken place, its time and fee are fixed.
        $('#Edate, #Estart, #ent').prop('disabled', event.done !== 0);
        $('#editModal').modal('show');
        DenX.post('api/visits/total.php', { visitId: event.id }).done(function (total) {
            if (visit === event) {
                $('#Epayment').val(total);
            }
        });
    }

    var loadToday = DenX.todayPanel('api/visits/calendar.php', openVisit, true);

    function refresh() {
        loadToday();
        $('#calendar').fullCalendar('refetchEvents');
        if ($('#myModal').hasClass('in')) {
            $('#modal-calendar').fullCalendar('refetchEvents');
        }
    }

    function visitChanged(message) {
        DenX.closeDialog('#editModal');
        refresh();
        if (listedPatient !== null) {
            showPatientVisits();
        }
        if (listedDentist !== null) {
            showDentistVisits();
        }
        DenX.toast(message);
    }

    function saveEdit() {
        var date = $('#Edate').val(), start = $('#Estart').val();
        if (!date || !start) {
            return DenX.toast('Choose a date and a start time.', 'danger');
        }
        return DenX.post('api/visits/edit.php', {
            visitId: visit.id, start: date + ' ' + start, end: date + ' ' + $('#Eend').val(),
            payment: $('#ent').val(), comment: $('#EComment').val()
        }).done(function () { visitChanged('Visit saved.'); });
    }

    function deleteVisit() {
        var warning = 'Delete this visit of ' + visit.patient + '?';
        if (visit.done !== 0) {
            warning += '\n\nThis visit has taken place. Its diagnosis, treatments, prescriptions and notes will be deleted too.';
        }
        if (confirm(warning)) {
            return DenX.post('api/visits/delete.php', { visitId: visit.id }).done(function () { visitChanged('Visit deleted.'); });
        }
    }

    // Calendars -----------------------------------------------------------------------------------

    $('#disp-patient-calendar, #disp-dentist-calendar').each(function () {
        $(this).fullCalendar(DenX.calendarOptions({ eventClick: openVisit }));
    });
    var openDay = DenX.dayDialog({ events: DenX.events('api/visits/calendar.php'), eventClick: openVisit });

    $('#calendar').fullCalendar(DenX.mainCalendarOptions({
        events: DenX.events('api/visits/calendar.php'),
        dayClick: openDay,
        eventClick: openVisit
    }));

    DenX.actions({
        'toggle-new-patient': function () { setNewPatient(!newPatient); },
        'save-visit': saveVisit,
        'save-patient': savePatient,
        'patient-list': showPatientList,
        'book-listed': function () {
            patientPicker.choose(listedRow);
            $('#addModal').modal('show');
        },
        'dentist-list': showDentistList,
        'save-edit': saveEdit,
        'delete-visit': deleteVisit
    });
    resetNewVisit();
    loadToday();
    DenX.keepFresh(refresh);
});
