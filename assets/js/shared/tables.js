/* Searchable tables: picking, editing, deleting and printing rows. */
window.DenX = window.DenX || {};
(function ($, DenX) {
    'use strict';

    // Tables --------------------------------------------------------------------

    if ($.fn.dataTable) {
        // Everything in a table is text that somebody typed: never treat it as HTML.
        $.fn.dataTable.defaults.column.mRender = $.fn.dataTable.render.text();
        $.fn.dataTable.ext.errMode = 'none'; // ajaxError above reports problems
        $.extend(true, $.fn.dataTable.defaults, { language: { emptyTable: 'Nothing recorded yet', zeroRecords: 'Nothing found' } });
        // Page buttons are only useful when there is more than one page.
        $(document).on('draw.dt', function (event, settings) {
            var api = new $.fn.dataTable.Api(settings);
            $(api.table().container()).find('.dataTables_paginate').toggle(api.page.info().pages > 1);
        });
    }

    /** Searchable table filled by the server; the first column (id) is hidden. */
    function serverTable(selector, url, options) {
        return $(selector).DataTable($.extend({
            info: false, lengthChange: false, pageLength: 5, processing: true, serverSide: true, ajax: url,
            columnDefs: [{ targets: 0, visible: false }]
        }, options));
    }

    var PATIENT_SEARCH = { language: { searchPlaceholder: 'Name, phone or SSN' } };

    /**
     * Let people pick one row. The choice survives searching and paging, and
     * onPick receives the row, or null once the choice is cleared.
     */
    function picker(table, onPick) {
        var chosen = null;
        function show() {
            table.rows().every(function () {
                $(this.node()).toggleClass('selected', !!chosen && this.data()[0] === chosen[0]);
            });
        }
        function choose(row) {
            chosen = row;
            show();
            onPick(row);
        }
        $(table.table().body()).on('click', 'tr', function () {
            var row = table.row(this).data();
            if (row) {
                choose(row);
            }
        });
        table.on('draw', show);
        return { choose: choose, clear: function () { choose(null); } };
    }

    /**
     * Small button at the end of every row. label(row) returns its text, or
     * nothing for rows that do not get one.
     */
    function rowButton(table, label, handler) {
        function add() {
            table.rows({ page: 'current' }).every(function () {
                var row = this.data(), text = label(row), $cell = $(this.node()).children().last();
                if (!text || $cell.find('.row-button').filter(function () { return $(this).text() === text; }).length) {
                    return;
                }
                var $box = $cell.children('.row-buttons');
                if (!$box.length) {
                    $box = $('<span class="row-buttons">').appendTo($cell);
                }
                $('<button type="button" class="row-button">').text(text).on('click dblclick', function (event) {
                    event.stopPropagation(); // do not also choose or open the row
                    if (event.type === 'click') {
                        handler(row);
                    }
                }).appendTo($box);
            });
        }
        table.on('draw', add);
        add();
    }

    /** Right-click on a row, or its button. label: see rowButton. */
    function onRightClick(table, handler, label) {
        rowButton(table, label, handler);
        $(table.table().body()).on('contextmenu', 'tr', function (event) {
            var row = table.row(this).data();
            if (row) {
                event.preventDefault();
                handler(row);
            }
        });
    }

    /** Print every row of a paged table, not just the page on screen. */
    function printTable(id) {
        var table = $('#' + id).DataTable(), length = table.page.len(), page = table.page();
        table.page.len(-1).draw();
        printJS(id, 'html');
        table.page.len(length).page(page).draw('page');
    }

    $.extend(DenX, {
        onRightClick: onRightClick, patientSearch: PATIENT_SEARCH, picker: picker, printTable: printTable, rowButton: rowButton,
        serverTable: serverTable
    });
})(jQuery, window.DenX);
