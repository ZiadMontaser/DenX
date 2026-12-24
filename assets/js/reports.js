/* Diagnosis, treatment and visits reports (admin and super admin). */
$(function () {
    'use strict';

    // The clinic's teal and purple, tested to stay distinct for color-blind readers.
    var TEAL = '#0d9488', PURPLE = '#6b46b0', MOST_FREQUENT = 12;
    var charts = {};

    Chart.defaults.font.family = $('body').css('font-family');
    Chart.defaults.color = '#5b6b78';
    Chart.defaults.borderColor = '#edf1f3';

    function series(label, data, color, stack) {
        return {
            label: label, data: data, backgroundColor: color, stack: stack,
            borderColor: '#fff', borderWidth: 1, borderRadius: 4, maxBarThickness: 24
        };
    }

    /** Draw a bar chart, replacing the one already there. */
    function draw(id, labels, datasets, options) {
        if (charts[id]) {
            charts[id].destroy();
        }
        charts[id] = new Chart(document.getElementById(id), {
            type: 'bar',
            data: { labels: labels, datasets: datasets },
            options: $.extend(true, {
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false, axis: options.indexAxis === 'y' ? 'y' : 'x' },
                plugins: { legend: { display: datasets.length > 1, position: 'top', align: 'start', labels: { boxWidth: 12, boxHeight: 12 } } }
            }, options)
        });
    }

    /** Long names would squeeze the bars; the tooltip shows them in full. */
    function shorten(value) {
        var label = this.getLabelForValue(value);
        return label.length > 34 ? label.slice(0, 33) + '\u2026' : label;
    }

    function sideways(stacked) {
        return {
            indexAxis: 'y',
            scales: {
                x: { beginAtZero: true, stacked: stacked, ticks: { precision: 0 } },
                y: { stacked: stacked, grid: { display: false }, ticks: { callback: shorten } }
            }
        };
    }

    function sum(list) {
        return list.reduce(function (total, count) { return total + count; }, 0);
    }

    function first(rows) {
        return rows.slice().sort(function (a, b) { return b[b.length - 1] - a[a.length - 1]; }).slice(0, MOST_FREQUENT);
    }

    function names(rows) {
        return rows.map(function (row) { return row[0]; });
    }

    function visitCharts(rows) {
        function counts(category) {
            return rows.filter(function (row) { return row[0].indexOf(category) === 0; }).map(function (row) { return Number(row[1]) || 0; });
        }
        function negative(count) { return -count; }

        var omaniMale = counts('Omani Male'), omaniFemale = counts('Omani Female');
        var otherMale = counts('Non-Omani Male'), otherFemale = counts('Non-Omani Female');
        var total = sum(omaniMale.concat(omaniFemale, otherMale, otherFemale));

        var $tiles = $('#visit-tiles').empty();
        $.each({
            'All visits': total, 'Omani': sum(omaniMale.concat(omaniFemale)), 'Non-Omani': sum(otherMale.concat(otherFemale)),
            'Male': sum(omaniMale.concat(otherMale)), 'Female': sum(omaniFemale.concat(otherFemale))
        }, function (label, count) {
            var share = label !== 'All visits' && total ? Math.round(count / total * 100) + '%' : '';
            $('<div class="tile">').append($('<div class="tile-label">').text(label), $('<div class="tile-value">').text(count.toLocaleString()),
                $('<div class="tile-note">').text(share)).appendTo($tiles);
        });

        // Male visits are negative numbers, so that their bars grow to the left.
        draw('populationPyramidChart', ['0-4', '5-14', '15-59', '60+'], [
            series('Male, Omani', omaniMale.map(negative), TEAL, 'visits'), series('Male, non-Omani', otherMale.map(negative), PURPLE, 'visits'),
            series('Female, Omani', omaniFemale, TEAL, 'visits'), series('Female, non-Omani', otherFemale, PURPLE, 'visits')
        ], {
            indexAxis: 'y',
            plugins: {
                // The color means nationality and the side means sex: two entries are enough.
                legend: { onClick: null, labels: { filter: function (item) { return item.datasetIndex < 2; }, generateLabels: function (chart) {
                    return Chart.defaults.plugins.legend.labels.generateLabels(chart).map(function (item) {
                        item.text = item.datasetIndex % 2 ? 'Non-Omani' : 'Omani';
                        return item;
                    });
                } } },
                tooltip: { callbacks: { label: function (item) { return item.dataset.label + ': ' + Math.abs(item.raw); } } }
            },
            scales: {
                x: { stacked: true, title: { display: true, text: '\u2190 Male      Female \u2192' }, ticks: { precision: 0, callback: function (value) { return Math.abs(value); } } },
                y: { stacked: true, grid: { display: false }, title: { display: true, text: 'Age' } }
            }
        });
        draw('groupedBarChart', ['Male 0-4', 'Male 5-14', 'Male 15-59', 'Male 60+', 'Female 0-4', 'Female 5-14', 'Female 15-59', 'Female 60+'], [
            series('Omani', omaniMale.concat(omaniFemale), TEAL), series('Non-Omani', otherMale.concat(otherFemale), PURPLE)
        ], { scales: { y: { beginAtZero: true, ticks: { precision: 0 } }, x: { grid: { display: false } } } });
    }

    // Tables ---------------------------------------------------------------------

    var diagnosisTable = $('#diagnosis').DataTable({
        order: [[9, 'desc']],
        lengthMenu: [[10, 25, 50, -1], [10, 25, 50, 'All']],
        columnDefs: [{ className: 'text-center', targets: [1, 2, 3, 4, 5, 6, 7, 8, 9] }]
    });
    var treatmentTable = $('#treatment').DataTable({ order: [[1, 'desc']] });
    var visitsTable = $('#visits').DataTable({ ordering: false, paging: false, searching: false, info: false });

    /** Dates chosen for a report; an empty box means no limit. */
    function range(name) {
        return { start: $('#' + name + '_start').val() || '1900-01-01', end: $('#' + name + '_end').val() || '2999-12-31' };
    }

    function load(url, name, show) {
        return $.ajax({ url: url, data: range(name), dataType: 'json' }).done(show);
    }

    var reports = {
        diagnose: function () {
            load('api/reports/diagnoses.php', 'diagnose', function (data) {
                var rows = data.map(function (row) { return row.concat(sum(row.slice(1))); });
                diagnosisTable.clear().rows.add(rows).draw();
                rows = first(rows);
                draw('diagnosisChart', names(rows), [
                    series('Omani', rows.map(function (row) { return sum(row.slice(1, 5)); }), TEAL, 'all'),
                    series('Non-Omani', rows.map(function (row) { return sum(row.slice(5, 9)); }), PURPLE, 'all')
                ], sideways(true));
            });
        },
        treatment: function () {
            load('api/reports/treatments.php', 'treatment', function (data) {
                treatmentTable.clear().rows.add(data).draw();
                var rows = first(data);
                draw('treatmentChart', names(rows), [series('Treatments', rows.map(function (row) { return Number(row[1]); }), TEAL)], sideways(false));
            });
        },
        visits: function () {
            load('api/reports/visits.php', 'visits', function (data) {
                if (!$('#visits_start').val() && !$('#visits_end').val()) {
                    data[0][0] = 'All dates';
                }
                visitsTable.clear().rows.add(data).draw();
                visitCharts(data);
            });
        }
    };

    $.each(reports, function (name, show) {
        $('#' + name + '_start, #' + name + '_end').on('change', show);
    });

    // Charts can only be measured while visible, so each report loads with its tab.
    $('a[data-toggle="tab"]').on('shown.bs.tab', function () {
        var report = { '#tab-diagnosis': 'diagnose', '#tab-treatment': 'treatment', '#tab-visits': 'visits' }[$(this).attr('href')];
        if (report) {
            reports[report]();
        }
    });
});
