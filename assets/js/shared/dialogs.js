/* Dialogs and forms: buttons, unsaved text, keyboard, date boxes. */
window.DenX = window.DenX || {};
(function ($, DenX) {
    'use strict';

    // Typed but not saved ------------------------------------------------------------

    // Fields that differ from what was there get the class is-unsaved. Searches
    // and printed documents ([data-no-save]) have nothing to save.
    var FIELDS = 'input, select, textarea';

    $(document).on('focusin', '.modal', function (event) {
        var $field = $(event.target);
        if ($field.is(FIELDS) && !$field.hasClass('is-unsaved')) {
            $field.data('initial', $field.val());
        }
    });
    $(document).on('input change', '.modal', function (event) {
        var $field = $(event.target);
        if ($field.is(FIELDS) && !$field.closest('.dataTables_wrapper, [data-no-save]').length) {
            $field.toggleClass('is-unsaved', $field.val() !== ($field.data('initial') || ''));
            $(document).trigger('denx:unsaved');
        }
    });

    /** Forget that these fields were changed, because they have been saved. */
    function saved(fields) {
        $(fields).removeClass('is-unsaved');
        $(document).trigger('denx:unsaved');
    }

    /** Ask before typed text in a dialog is thrown away. */
    function mayDiscard(dialog) {
        var $unsaved = $(dialog).find('.is-unsaved');
        if ($unsaved.length && !confirm('Something you typed is not saved yet. Discard it?')) {
            return false;
        }
        saved($unsaved);
        return true;
    }

    /** Close a dialog whose contents have been saved. */
    function closeDialog(dialog) {
        saved($(dialog).find('.is-unsaved'));
        $(dialog).modal('hide');
    }

    window.onbeforeunload = function () {
        if (!DenX.isLeaving() && $('.modal.in .is-unsaved').length) {
            return 'Something you typed is not saved yet.';
        }
    };

    // Keyboard and dialogs --------------------------------------------------------------

    /** Put the cursor there, except on touch screens where a keyboard would pop up. */
    function focusOn(field) {
        if (window.matchMedia('(pointer: fine)').matches) {
            $(field).first().trigger('focus');
        }
    }

    /**
     * Enter goes to the next field and saves on the last one. In a search box
     * it picks the only match.
     */
    $(document).on('keydown', '.modal input', function (event) {
        var $field = $(this), $dialog = $field.closest('.modal');
        if (event.which !== 13 || $field.closest('[data-no-save]').length) {
            return;
        }
        event.preventDefault();
        var $wrapper = $field.closest('.dataTables_wrapper');
        if ($wrapper.length) {
            var $rows = $wrapper.find('tbody tr[role="row"]');
            if ($rows.length === 1) {
                $rows.trigger('click');
            }
            return;
        }
        var $all = $dialog.find(FIELDS).filter(':visible:enabled').not('.dataTables_wrapper *'), $next = $all.eq($all.index(this) + 1);
        if ($next.length) {
            $next.trigger('focus');
        } else {
            $dialog.find('.modal-footer:visible .btn-primary:enabled').last().trigger('focus').trigger('click');
        }
    });

    $(document).on('hide.bs.modal', '.modal', function (event) {
        if (!mayDiscard(this)) {
            event.preventDefault();
        }
    });
    // A dialog opened from another one goes on top of it.
    $(document).on('show.bs.modal', '.modal', function () {
        var level = 10 * $('.modal.in').length;
        $(this).css('z-index', 1050 + level);
        setTimeout(function () {
            $('.modal-backdrop').not('.is-placed').addClass('is-placed').css('z-index', 1045 + level);
        });
    });
    $(document).on('shown.bs.modal', '.modal', function () {
        focusOn($(this).find('.dataTables_filter input:visible'));
    });

    /**
     * Connect <button data-action="name"> to functions. When a function returns
     * a request, further clicks are ignored until it finishes, so a double
     * click cannot save twice.
     */
    function actions(map) {
        $(document).on('click', '[data-action]', function () {
            var $button = $(this), action = map[$button.data('action')];
            if (!action || $button.data('busy')) {
                return;
            }
            var request = action.call(this);
            if (request && request.always) {
                $button.data('busy', true).addClass('is-busy');
                request.always(function () { $button.data('busy', false).removeClass('is-busy'); });
            }
        });
    }

    /** Read #prefix-key inputs into an object, or fill them from one. */
    function readForm(prefix, keys) {
        var fields = {};
        keys.forEach(function (key) { fields[key] = $('#' + prefix + '-' + key).val(); });
        return fields;
    }

    function fillForm(prefix, keys, values) {
        keys.forEach(function (key) {
            var fallback = key === 'sex' ? 'Male' : '';
            $('#' + prefix + '-' + key).val(values && values[key] !== undefined ? values[key] : fallback);
        });
    }


    $(function () {
        if ($.fn.datepicker) {
            $('.date').datepicker({ changeMonth: true, changeYear: true, dateFormat: 'yy-mm-dd', yearRange: '1900:+10', showOn: 'focus' });
        }
        // Closing a dialog that was opened on top of another one.
        $(document).on('hidden.bs.modal', '.modal', function () {
            if ($('.modal.in').length) {
                $('body').addClass('modal-open');
            }
        });
    });

    $.extend(DenX, {
        actions: actions, closeDialog: closeDialog, fillForm: fillForm, focusOn: focusOn, mayDiscard: mayDiscard,
        readForm: readForm, saved: saved
    });
})(jQuery, window.DenX);
