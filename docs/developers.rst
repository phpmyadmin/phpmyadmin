.. _developers:

Developers Information
======================

phpMyAdmin is Open Source, so you're invited to contribute to it. Many
great features have been written by other people and you too can help
to make phpMyAdmin a useful tool.

You can check out all the possibilities to contribute in the
`contribute section on our website
<https://www.phpmyadmin.net/contribute/>`_.

Date and time controls
----------------------

The date/time editor uses ``datetimepicker.js`` through
``resources/js/modules/functions/dateTimePicker.ts``. SQL ``TIME`` values use
the library's time-only duration mode with native sliders; calendar values use
local wall-clock dates, without converting SQL values to UTC. Fractional seconds
are transferred separately from JavaScript ``Date`` to retain the column's
precision, up to six digits. Millisecond and microsecond controls are provided
by the library rather than appended by phpMyAdmin.

The adapter disables the library's Done button and duplicate slider readouts,
including the millisecond and microsecond readouts.
The shared theme partial
``public/themes/bootstrap/scss/_datetimepicker.scss`` keeps the picker compact
across the bundled themes without changing the library's defaults.
The selected-time display remains visible; choosing a day keeps the picker
open for time adjustments, and clicking outside closes it.
Popups are mounted outside scrollable edit tables, in the document body or the
owning modal/dialog's focus container. Positioning follows the calendar button
on scroll and resize, and destroying a field also removes its popup.
Inline grid pickers anchor below the entire cell editor, keeping its NULL
checkbox above the calendar instead of overlapping it.

Datetime and timestamp pickers offer fixed-offset timezone selection. The
selection interprets the displayed clock value; it does not add a timezone
suffix to SQL values or change the database session's timezone. Consumers that
need the corresponding instant can explicitly use the library's
``getZonedDate()`` API. Existing ``Date`` callbacks retain their previous
semantics. SQL ``TIME`` durations and calendar-only fields do not offer
timezone selection.

Keep calendar values that JavaScript cannot represent, including MySQL zero
dates, available for manual entry. When changing the adapter or dependency,
check row forms and inline editing, signed durations and fractional seconds,
localization, and AJAX cleanup. The focused JavaScript tests are in
``tests/javascript/functions.test.ts``.
