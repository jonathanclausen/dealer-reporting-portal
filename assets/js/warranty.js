/* STORM warranty claim form */
jQuery(function ($) {
    'use strict';

    var $form = $('#am-wc-form');
    if (!$form.length || typeof amWc === 'undefined') {
        return;
    }

    var $rows = $('#am-wc-parts');
    var $submit = $form.find('.am-dcf-submit-button');
    var $message = $('#am-wc-message');
    var submitLabel = $submit.text();
    var i18n = amWc.i18n;

    function currentSeries() {
        return $form.find('input[name="series"]:checked').val() || '';
    }

    function partsFor(series) {
        return amWc.parts[series] || [];
    }

    function findPart(series, id) {
        id = parseInt(id, 10);
        return partsFor(series).filter(function (p) { return p.id === id; })[0] || null;
    }

    function fillPartSelect($select) {
        var series = currentSeries();
        var selected = $select.val();
        $select.empty();
        if (!series) {
            $select.append($('<option value="">').text(i18n.selectSeries)).prop('disabled', true);
            return;
        }
        $select.prop('disabled', false).append($('<option value="">').text(i18n.selectPart));
        partsFor(series).forEach(function (p) {
            var label = p.name + (p.number ? ' (' + p.number + ')' : '');
            $select.append($('<option>').val(p.id).text(label));
        });
        if (selected && findPart(series, selected)) {
            $select.val(selected);
        }
    }

    function updateTime($row) {
        var part = findPart(currentSeries(), $row.find('.am-wc-part').val());
        var $time = $row.find('.am-wc-time-value');
        var $hint = $row.find('.am-wc-time-hint');
        if (!part) {
            $time.text('–').addClass('is-empty');
            $hint.text('');
            return;
        }
        $time.text(part.minutes + ' min').removeClass('is-empty');
        if (part.raw < amWc.minMinutes) {
            $hint.text(i18n.minApplied.replace('%s', String(part.raw).replace('.', ',')).replace('%s', amWc.minMinutes));
        } else {
            $hint.text('');
        }
    }

    function renumber() {
        $rows.children().each(function (i) {
            $(this).find('.am-wc-num').text(i + 1);
        });
        $rows.find('.am-wc-remove').prop('disabled', $rows.children().length < 2);
    }

    function addRow() {
        var $row = $('<div class="am-wc-part-row">');
        var $part = $('<select name="part_id[]" class="am-dcf-input am-wc-part" required>');
        var $stock = $('<select name="part_stock[]" class="am-dcf-input am-wc-stock" required>');
        $stock.append($('<option value="">').text(i18n.selectStock));
        $.each(amWc.stockOptions, function (value, label) {
            $stock.append($('<option>').val(value).text(label));
        });

        $row.append($('<span class="am-wc-num">'));
        $row.append($('<div class="am-wc-select">').append($part));
        $row.append($('<div class="am-wc-select">').append($stock));
        $row.append(
            $('<div class="am-wc-time">')
                .append($('<span class="am-wc-time-value is-empty">').text('–'))
                .append($('<small class="am-wc-time-hint">'))
        );
        $row.append($('<button type="button" class="am-wc-remove" aria-label="Remove">').html('&times;'));

        fillPartSelect($part);
        $rows.append($row);
        renumber();
        return $row;
    }

    $('#am-wc-add-part').on('click', function () {
        addRow().find('.am-wc-part').trigger('focus');
    });

    $rows.on('click', '.am-wc-remove', function () {
        if ($rows.children().length > 1) {
            $(this).closest('.am-wc-part-row').remove();
            renumber();
        }
    });

    $rows.on('change', '.am-wc-part', function () {
        updateTime($(this).closest('.am-wc-part-row'));
    });

    $form.on('change', 'input[name="series"]', function () {
        $rows.find('.am-wc-part').each(function () {
            fillPartSelect($(this));
            updateTime($(this).closest('.am-wc-part-row'));
        });
    });

    addRow();

    function clearErrors() {
        $form.find('.am-dcf-error').text('');
        $form.find('.has-error').removeClass('has-error');
        $message.removeClass('success error').empty();
    }

    function showErrors(errors) {
        var first = null;
        $.each(errors, function (field, text) {
            var $el = $form.find('[data-error="' + field + '"]');
            $el.text(text);
            $el.closest('.am-dcf-field-group').addClass('has-error');
            first = first || $el;
        });
        if (first && first.length) {
            $('html, body').animate({ scrollTop: first.offset().top - 160 }, 300);
        }
    }

    $form.on('submit', function (e) {
        e.preventDefault();
        clearErrors();

        if (!$rows.find('.am-wc-part').filter(function () { return $(this).val(); }).length) {
            showErrors({ parts: i18n.needOnePart });
            return;
        }

        $submit.prop('disabled', true).text(i18n.submitting);

        var data = new FormData(this);
        data.append('action', 'am_wc_submit_claim');
        data.append('nonce', amWc.nonce);

        $.ajax({
            url: amWc.ajaxurl,
            type: 'POST',
            data: data,
            processData: false,
            contentType: false
        }).done(function (res) {
            if (res && res.success) {
                var $container = $form.closest('.am-wc');
                $container.html(res.data.html);
                $('html, body').animate({ scrollTop: $container.offset().top - 160 }, 400);
                return;
            }
            var d = (res && res.data) || {};
            if (d.errors) {
                showErrors(d.errors);
            }
            $message.addClass('error').text(d.message || i18n.error);
        }).fail(function (xhr) {
            var d = xhr.responseJSON && xhr.responseJSON.data;
            $message.addClass('error').text((d && d.message) || i18n.error);
        }).always(function () {
            $submit.prop('disabled', false).text(submitLabel);
        });
    });
});
