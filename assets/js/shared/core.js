/* Every page: messages and requests to the server. */
window.DenX = window.DenX || {};
(function ($, DenX) {
    'use strict';

    var leaving = false;

    // Messages ---------------------------------------------------------------

    /** Show a short message in the corner. kind: 'success' or 'danger'. */
    function toast(message, kind) {
        var $box = $('#toasts');
        if (!$box.length) {
            $box = $('<div id="toasts" role="status" aria-live="polite">').appendTo('body');
        }
        var $toast = $('<div class="alert">').addClass('alert-' + (kind || 'success')).text(message).appendTo($box);
        $toast.on('click', function () { $toast.remove(); });
        setTimeout(function () { $toast.fadeOut(300, function () { $toast.remove(); }); }, kind === 'danger' ? 8000 : 3000);
    }

    /** Banner shown for as long as the server cannot be reached. */
    function offline(isOffline) {
        $('#offline').remove();
        if (isOffline) {
            $('<div id="offline" class="alert-danger" role="alert">')
                .text('No connection to the server. The calendar may be out of date.').appendTo('body');
        }
    }

    function escapeHtml(text) {
        return String(text === null || text === undefined ? '' : text).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    // Server -------------------------------------------------------------------

    $.ajaxSetup({ headers: { 'X-CSRF-Token': $('meta[name="csrf-token"]').attr('content') } });

    $(document).ajaxError(function (event, xhr, settings) {
        if (leaving || xhr.statusText === 'abort') {
            return;
        }
        if (xhr.status === 401) {
            leave('login.php');
        } else if (settings.quiet) {
            offline(true);
        } else {
            var known = xhr.responseJSON && xhr.responseJSON.error;
            toast(known || 'Could not reach the server. Nothing was saved, please try again.', 'danger');
        }
    });

    $(document).ajaxSuccess(function () {
        offline(false);
    });

    /** Send fields to an endpoint. Failures are reported automatically. */
    function post(url, fields) {
        return $.ajax({ url: url, type: 'POST', data: fields, dataType: 'json' });
    }

    /** Leave the page without the "are you sure" question. */
    function leave(url) {
        leaving = true;
        window.location.href = url;
    }

    function isLeaving() {
        return leaving;
    }

    $.extend(DenX, {
        escapeHtml: escapeHtml, isLeaving: isLeaving, leave: leave, post: post, toast: toast
    });
})(jQuery, window.DenX);
