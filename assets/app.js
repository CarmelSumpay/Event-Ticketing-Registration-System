(function ($) {
    'use strict';

    if (!$) {
        return;
    }

    function formatPeso(amount) {
        return 'PHP ' + Number(amount || 0).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function updateLiveTotal() {
        var $total = $('#live-total');
        if (!$total.length) {
            return;
        }

        var $selectedTier = $('#tier-id option:selected');
        var price = $selectedTier.length
            ? (Number($selectedTier.data('price')) || 0)
            : (Number($('input[name="tier_id"]:checked, input[name="tier"]:checked').data('price')) || 0);
        var qty = Number($('[name="qty"]').val()) || 0;
        $total.text('Estimated total: ' + formatPeso(price * qty));
    }

    $('#tier-id, input[name="tier_id"], input[name="tier"], [name="qty"]').on('change input', updateLiveTotal);
    updateLiveTotal();

    var badgePreviewUrl = null;
    $('#badge-photo').on('change', function () {
        var file = this.files && this.files[0];
        var $preview = $('#badge-photo-preview');
        if (!$preview.length) {
            return;
        }

        if (badgePreviewUrl) {
            URL.revokeObjectURL(badgePreviewUrl);
            badgePreviewUrl = null;
        }
        if (!file) {
            $preview.attr('src', '').prop('hidden', true);
            return;
        }

        badgePreviewUrl = URL.createObjectURL(file);
        $preview.attr('src', badgePreviewUrl).prop('hidden', false);
    });

    $('select[name="event"], select[name="event_id"]').on('change', function () {
        var selectedEvent = this.value;
        $('[data-event-date-group]').each(function () {
            var isSelectedEvent = this.getAttribute('data-event-date-group') === selectedEvent;
            $(this).prop('hidden', !isSelectedEvent);
            if (!isSelectedEvent) {
                $(this).find('input[name="schedule_id"], input[name="event_date"]').prop('checked', false);
            }
        });
    });

    var attendeeRequest = null;
    var attendeeSearchTimer = null;
    var attendeeRequestNumber = 0;

    function renderAttendees(rows) {
        var $body = $('#attendeeTableBody');
        if (!$body.length) {
            return;
        }

        $body.empty();
        if (!rows.length) {
            $('<tr>').append(
                $('<td>', { colspan: 12 }).text('No attendees found.')
            ).appendTo($body);
            return;
        }

        rows.forEach(function (attendee, index) {
            var $row = $('<tr>').attr('data-reg-id', attendee.reg_id);

            // 1. Row Number
            $('<td>').text(index + 1).appendTo($row);

            // 2. Badge Photo Thumbnail
            var $photoCell = $('<td>');
            if (attendee.photo) {
                $('<img>', {
                    src: '../uploads/' + encodeURIComponent(attendee.photo),
                    alt: (attendee.full_name || 'Attendee') + ' badge photo',
                    class: 'badge-thumb',
                    width: 44,
                    height: 44
                }).appendTo($photoCell);
            } else {
                $photoCell.text('—');
            }
            $row.append($photoCell);

            // 3. Attendee Name + Email
            var $nameCell = $('<td>').text(attendee.full_name || '');
            $('<br>').appendTo($nameCell);
            $('<small>').text(attendee.email || '').appendTo($nameCell);
            $row.append($nameCell);

            // 4. GAD Gender & Pronouns
            var gadText = attendee.gender || 'Unspecified';
            if (attendee.pronouns) {
                gadText += ' (' + attendee.pronouns + ')';
            }
            $('<td>').text(gadText).appendTo($row);

            // 5. Event Name
            $('<td>').text(attendee.event_name || '').appendTo($row);

            // 6. Schedule Day & Date
            $('<td>').text((attendee.day_label || '') + ' - ' + (attendee.event_date || '')).appendTo($row);

            // 7. Tier & Quantity
            $('<td>').text((attendee.tier_label || '') + ' × ' + (attendee.qty || 0)).appendTo($row);

            // 8. Ticket Code
            $('<td>').text(attendee.ticket_code || '').appendTo($row);

            // 9. Formatted Total
            $('<td>').text(attendee.formatted_total || '').appendTo($row);

            // 10. Spend Level
            $('<td>').text(attendee.spend_level || '').appendTo($row);

            // 11. Group Type
            $('<td>').text(attendee.group_type || '').appendTo($row);

            // 12. Status Badge & Interactive Select
            var $statusCell = $('<td>');
            $('<span>', {
                class: 'status-badge',
                'data-status-badge': '',
                text: (attendee.status || '').replace('_', ' ')
            }).appendTo($statusCell);

            var $statusSelect = $('<select>', {
                class: 'status-select',
                'data-reg-id': attendee.reg_id,
                'aria-label': 'Update status for ' + (attendee.full_name || 'attendee')
            });
            [
                ['confirmed', 'Confirmed'],
                ['checked_in', 'Checked in'],
                ['cancelled', 'Cancelled']
            ].forEach(function (option) {
                $('<option>', {
                    value: option[0],
                    text: option[1],
                    selected: option[0] === attendee.status
                }).appendTo($statusSelect);
            });
            $statusCell.append($statusSelect);
            $row.append($statusCell);

            $body.append($row);
        });
    }

    function filterAttendees() {
        var $body = $('#attendeeTableBody');
        if (!$body.length) {
            return;
        }

        if (attendeeRequest) {
            attendeeRequest.abort();
        }

        var requestNumber = ++attendeeRequestNumber;
        attendeeRequest = $.ajax({
            url: '../api/filter_attendees.php',
            method: 'GET',
            dataType: 'json',
            data: {
                sort: $('#adminSort').val() || 'DESC',
                search: $('#adminSearch').val() || '',
                event_id: $('#adminEventFilter').val() || ''
            }
        }).done(function (response) {
            if (requestNumber !== attendeeRequestNumber) {
                return;
            }
            if (!response || response.success !== true || !Array.isArray(response.attendees)) {
                $body.empty().append(
                    $('<tr>').append($('<td>', { colspan: 12 }).text('Unable to load attendees.'))
                );
                return;
            }

            renderAttendees(response.attendees);
            $('.attendee-count, #attendeeCount').text(response.count);
        }).fail(function (xhr, status) {
            if (status === 'abort' || requestNumber !== attendeeRequestNumber) {
                return;
            }
            $body.empty().append(
                $('<tr>').append($('<td>', { colspan: 12 }).text('Unable to load attendees.'))
            );
        });
    }

    $('#adminSearch').on('input', function () {
        window.clearTimeout(attendeeSearchTimer);
        attendeeSearchTimer = window.setTimeout(filterAttendees, 250);
    });
    $('#adminEventFilter, #adminSort').on('change', filterAttendees);

    $(document).on('focus', '.status-select', function () {
        $(this).data('previous-status', $(this).val());
    });
    $(document).on('change', '.status-select', function () {
        var $select = $(this);
        var $row = $select.closest('tr');
        var $badge = $row.find('.status-badge, [data-status-badge]').first();
        var previousStatus = $select.data('previous-status');
        var status = $select.val();
        var regId = $select.data('reg-id') || $row.data('reg-id');

        if (previousStatus === undefined) {
            previousStatus = status;
        }

        $select.prop('disabled', true);
        $.ajax({
            url: '../api/update_status.php',
            method: 'POST',
            dataType: 'json',
            data: { reg_id: regId, status: status }
        }).done(function (response) {
            if (!response || response.success !== true) {
                $select.val(previousStatus);
                $badge.text('Update failed').addClass('status-error');
                return;
            }

            $select.data('previous-status', status);
            $badge.text(status.replace('_', ' ')).removeClass('status-error').addClass('status-success');
        }).fail(function () {
            $select.val(previousStatus);
            $badge.text('Update failed').addClass('status-error');
        }).always(function () {
            $select.prop('disabled', false);
        });
    });

    if ($('#attendeeTableBody').length) {
        filterAttendees();
    }
}(window.jQuery));