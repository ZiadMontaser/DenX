/* Admin pages: sections, backup, staff, clinic information, finance. */
$(function () {
    'use strict';

    var STAFF_KEYS = ['name', 'password', 'sex', 'birthdate', 'address', 'nationality', 'phone', 'ssn'];

    // Sections: buttons with data-section show one part of the page --------------

    $('[data-section]').on('click', function () {
        $('.admin-section').hide();
        $('#' + $(this).data('section')).show();
        $('[data-section]').removeClass('active');
        $(this).addClass('active');
        $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
    });

    var patientsTable = DenX.serverTable('#patients', 'api/patients/table.php', $.extend({ pageLength: 10 }, DenX.patientSearch));

    // Backup and restore --------------------------------------------------------------

    function backup() {
        DenX.toast('Preparing the backup. The download starts in a moment.');
        window.location.href = 'api/backup/download.php';
    }

    function restore() {
        var file = $('#sql_backup').prop('files')[0], form = new FormData();
        if (!file) {
            return DenX.toast('Choose a backup file first.', 'danger');
        }
        if (!confirm('Replace ALL current data with "' + file.name + '"?\n\nEverything entered since that backup was made will disappear. '
            + 'A copy of the current data is saved on the server first.')) {
            return;
        }
        form.append('backup', file);
        DenX.toast('Restoring. Please wait and do not close this page.');
        return $.ajax({ url: 'api/backup/restore.php', type: 'POST', data: form, processData: false, contentType: false, dataType: 'json' })
            .done(function (result) {
                alert('The backup was restored. The previous data was saved as ' + result.safety + '.');
                DenX.leave('index.php');
            });
    }

    // Staff (super admin only) -------------------------------------------------------------

    var staffTable = $('#staff').length ? DenX.serverTable('#staff', 'api/staff/table.php', { pageLength: 10 }) : null;
    var editedStaff = null;

    if (staffTable) {
        var editStaff = function (row) {
            if (!row) {
                return;
            }
            editedStaff = row[0];
            DenX.fillForm('edit', STAFF_KEYS, {
                name: row[1], sex: row[3], birthdate: row[4], address: row[5], nationality: row[6], phone: row[7], ssn: row[8]
            });
            $('#staffModal').modal('show');
        };
        $('#staff tbody').on('dblclick', 'tr', function () { editStaff(staffTable.row(this).data()); });
        DenX.rowButton(staffTable, function () { return 'Edit'; }, editStaff);
        DenX.onRightClick(staffTable, function (row) {
            var block = row[9] === 'active';
            if (confirm((block ? 'Block ' : 'Unblock ') + row[1] + '?')) {
                DenX.post('api/staff/block.php', { id: row[0], blocked: block ? 1 : 0 }).done(function () {
                    staffTable.ajax.reload(null, false);
                });
            }
        }, function (row) { return row[9] === 'active' ? 'Block' : 'Unblock'; });
    }

    function saveStaff() {
        var fields = DenX.readForm('edit', STAFF_KEYS);
        fields.id = editedStaff;
        return DenX.post('api/staff/edit.php', fields).done(function () {
            staffTable.ajax.reload(null, false);
            DenX.closeDialog('#staffModal');
            DenX.toast('Saved.');
        });
    }

    function addStaff() {
        var prefix = $(this).data('prefix'), fields = DenX.readForm(prefix, STAFF_KEYS);
        fields.type = $(this).data('type');
        return DenX.post('api/staff/add.php', fields).done(function () {
            DenX.fillForm(prefix, STAFF_KEYS);
            staffTable.ajax.reload();
            DenX.toast(fields.name + ' was added.');
        });
    }

    // Clinic information and finance (super admin only) ----------------------------------------

    var CLINIC_KEYS = ['cr', 'code', 'box', 'name'];
    var phonesTable = null;

    if ($('#phones').length) {
        DenX.post('api/clinic/details.php').done(function (clinic) { DenX.fillForm('clinic', CLINIC_KEYS, clinic); });
        phonesTable = DenX.serverTable('#phones', 'api/clinic/phones.php', { columnDefs: [] });
        DenX.onRightClick(phonesTable, function (row) {
            if (confirm('Delete ' + row[0] + '?')) {
                DenX.post('api/clinic/delete-phone.php', { id: row[2] }).done(function () { phonesTable.ajax.reload(null, false); });
            }
        }, function () { return 'Delete'; });
    }

    // Buttons that fill in the two dates of a report.
    $('[data-range]').on('click', function () {
        var month = moment().startOf('month'), dates = {
            month: [month, moment(month).endOf('month')],
            'last-month': [moment(month).subtract(1, 'month'), moment(month).subtract(1, 'day')],
            year: [moment().startOf('year'), moment().endOf('year')]
        }[$(this).data('range')];
        $($(this).data('start')).val(dates ? dates[0].format('YYYY-MM-DD') : '');
        $($(this).data('end')).val(dates ? dates[1].format('YYYY-MM-DD') : '').trigger('change');
        $('#tab-finance.active [data-action="calc"]').trigger('click');
    });

    // Never show a result next to dates it does not belong to.
    $('#start, #end').on('change input', function () { $('#profit').val(''); });

    DenX.actions({
        'print-table': function () { DenX.printTable($(this).data('table')); },
        backup: backup,
        restore: restore,
        'save-staff': saveStaff,
        'add-staff': addStaff,
        'save-clinic': function () {
            return DenX.post('api/clinic/edit.php', DenX.readForm('clinic', CLINIC_KEYS)).done(function () { DenX.toast('Saved.'); });
        },
        'add-phone': function () {
            return DenX.post('api/clinic/add-phone.php', { phone: $('#phone').val(), description: $('#desc').val() }).done(function () {
                $('#phone, #desc').val('');
                phonesTable.ajax.reload();
            });
        },
        calc: function () {
            return DenX.post('api/reports/income.php', { start: $('#start').val() || '1900-01-01', end: $('#end').val() || '2999-12-31' }).done(function (total) {
                // The rial has 1000 baisa.
                $('#profit').val(Number(total).toLocaleString('en', { minimumFractionDigits: 3, maximumFractionDigits: 3 }));
            });
        }
    });
});
