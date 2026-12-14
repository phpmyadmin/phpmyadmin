/* eslint-env node, jest */

import $ from 'jquery';
import 'datetimepicker.js';
import {
    addDatepicker,
    addDateTimePicker as initializeDateTimeFields,
    stringifyJSON,
    toggleDatepickerIfInvalid,
} from '../../resources/js/modules/functions.ts';
import * as ajaxMessages from '../../resources/js/modules/ajax-message.ts';
import {
    addDateTimePicker,
    destroyDateTimePicker,
    destroyDateTimePickers,
    formatDateTimePickerAxisValue,
    formatDateTimePickerValue,
    getDateTimePickerLanguage,
    parseDateTimePickerValue,
} from '../../resources/js/modules/functions/dateTimePicker.ts';

function setupDateTimePicker (value: string): HTMLInputElement {
    document.body.replaceChildren();
    window.Messages = {
        strCalendarOpen: 'Open calendar',
        strCalendarPrevious: 'Prev',
        strCalendarNext: 'Next',
        strCalendarClose: 'Done',
        strCalendarHour: 'Hour',
        strCalendarMinute: 'Minute',
        strCalendarSecond: 'Second',
        strCalendarMillisecond: 'Millisecond',
        strCalendarMicrosecond: 'Microsecond',
        strCalendarTimezone: 'Time zone',
        strCalendarFractionalSecond: 'Fractional second',
        strCalendarNegative: 'Negative',
        strDateTimePickerUnavailable: 'The date/time picker could not be loaded.',
        strMysqlAllowedValuesTipTime: 'Allowed time values',
        strMysqlAllowedValuesTipDate: 'Allowed date values',
    };

    window.themeImagePath = '';
    window.firstDayOfCalendar = '1';
    window.DateTimePickers = {};

    const input = document.createElement('input');
    input.value = value;
    document.body.append(input);

    return input;
}

describe('Functions', () => {
    afterEach(() => {
        destroyDateTimePickers();
        document.body.replaceChildren();
    });

    describe('Testing stringifyJSON', function () {
        test('Should return the stringified JSON input', () => {
            const stringifiedJSON = stringifyJSON('{ "lang": "php"}', null, 4);
            expect(stringifiedJSON).toEqual('{\n    "lang": "php"\n}');
        });

        test('Should return the input as it is', () => {
            const stringifiedJSON = stringifyJSON('{ "name": "notvalid}');
            expect(stringifiedJSON).toEqual('{ "name": "notvalid}');
        });

        describe('Testing DateTimePicker SQL value conversion', () => {
            test('preserves MySQL datetime formatting and sub-millisecond precision', () => {
                const value = '2025-01-02 03:04:05.123456';
                const date = parseDateTimePickerValue(value, 'datetime');

                expect(date).not.toBeNull();
                expect(formatDateTimePickerValue(date as Date, 'datetime', 6, value))
                    .toBe('2025-01-02 03:04:05.123456');

                date?.setMilliseconds(789);
                expect(formatDateTimePickerValue(date as Date, 'datetime', 6, value))
                    .toBe('2025-01-02 03:04:05.789456');
            });

            test('supports MySQL TIME values longer than a day', () => {
                const value = '838:59:59.999999';
                const date = parseDateTimePickerValue(value, 'time');

                expect(date).not.toBeNull();
                expect(formatDateTimePickerValue(date as Date, 'time', 6, value))
                    .toBe(value);

                expect(parseDateTimePickerValue('839:00:00', 'time')).toBeNull();
                expect(parseDateTimePickerValue('838:60:00', 'time')).toBeNull();
            });

            test.each(['02:03:04', '-123:45:56'])('formats TIME chart labels without a timezone shift: %s', value => {
                const date = parseDateTimePickerValue(value, 'time');
                if (! date) {
                    throw new Error('Expected a valid TIME value');
                }

                expect(formatDateTimePickerAxisValue(date.getTime(), 'time(6)', 'en')).toBe(value);
            });

            test('keeps negative MySQL TIME values and all fractional digits editable', () => {
                const input = setupDateTimePicker('-838:59:59.123456');
                const picker = addDateTimePicker(input, 'time', 6);

                expect(picker.getTimeParts()).toEqual({
                    negative: true, hours: 838, minutes: 59, seconds: 59, fractionalSeconds: '123456000',
                });

                expect(document.querySelector('.dtp-sql-time-controls')).toBeNull();

                expect(picker.setTimeParts({ ...picker.getTimeParts(), fractionalSeconds: '654321000' })).toBe(true);

                expect(input.value).toBe('-838:59:59.654321');

                expect(picker.setTimeParts({ ...picker.getTimeParts(), hours: 839 })).toBe(false);
                expect(input.value).toBe('-838:59:59.654321');

                input.value = '025:15:05.001234';
                const trigger = document.querySelector<HTMLButtonElement>('.datetimepicker-trigger');
                if (! trigger) {
                    throw new Error('Expected the picker trigger to be rendered');
                }

                Object.defineProperty(trigger, 'offsetParent', { value: document.body });

                trigger.click();

                expect(document.querySelector('.datetime-picker')?.getAttribute('aria-hidden')).toBe('false');
                expect(picker.getTimeParts()).toEqual({
                    negative: false, hours: 25, minutes: 15, seconds: 5, fractionalSeconds: '001234000',
                });

                expect(input.value).toBe('025:15:05.001234');

                picker.setTimeParts({ ...picker.getTimeParts(), negative: true });
                expect(input.value).toBe('-25:15:05.001234');
            });

            test('edits fractional seconds beyond JavaScript Date millisecond precision', () => {
                const input = setupDateTimePicker('2025-01-02 03:04:05.123456');
                const picker = addDateTimePicker(input, 'datetime', 6);
                expect(document.querySelector('.dtp-sql-fraction-controls')).toBeNull();
                picker.setDate(new Date(2025, 0, 2, 3, 4, 5, 654), '654321000');
                expect(input.value).toBe('2025-01-02 03:04:05.654321');

                picker.setDate(new Date(2025, 0, 3, 4, 5, 6, 789), '789321000');
                expect(input.value).toBe('2025-01-03 04:05:06.789321');
            });

            test('updates SQL datetime through native millisecond and microsecond sliders', () => {
                const input = setupDateTimePicker('2025-01-02 03:04:05.123456');
                addDateTimePicker(input, 'datetime', 6);
                const milliseconds = document.querySelector<HTMLInputElement>('input[data-dtp-unit="milliseconds"]');
                const microseconds = document.querySelector<HTMLInputElement>('input[data-dtp-unit="microseconds"]');
                if (! milliseconds || ! microseconds) {
                    throw new Error('Expected native fractional sliders');
                }

                expect(milliseconds.type).toBe('range');
                expect(microseconds.type).toBe('range');
                milliseconds.value = '654';
                milliseconds.dispatchEvent(new Event('input', { bubbles: true }));
                microseconds.value = '321';
                microseconds.dispatchEvent(new Event('input', { bubbles: true }));
                expect(input.value).toBe('2025-01-02 03:04:05.654321');
            });

            test('keeps the popup outside the scrolling edit form and cleans it up with its input', () => {
                const input = setupDateTimePicker('2025-01-02 03:04:05.123456');
                const scroller = document.createElement('div');
                scroller.className = 'table-responsive-lg';
                scroller.style.overflow = 'auto';
                document.body.append(scroller);
                scroller.append(input);
                addDateTimePicker(input, 'datetime', 6);

                const portal = document.querySelector('.dtp-popup-portal');
                expect(portal?.parentElement).toBe(document.body);
                expect(scroller.contains(input)).toBe(true);
                expect(scroller.querySelector('.datetimepicker-trigger')).not.toBeNull();
                expect(scroller.querySelector('.datetime-picker')).toBeNull();
                expect(input.value).toBe('2025-01-02 03:04:05.123456');

                destroyDateTimePickers(scroller);
                expect(document.querySelector('.dtp-popup-portal')).toBeNull();
            });

            test.each(['modal', 'ui-dialog'])('keeps the popup in its %s focus container', className => {
                const input = setupDateTimePicker('2025-01-02 03:04:05.123456');
                const modal = document.createElement('div');
                modal.className = className;
                const scroller = document.createElement('div');
                scroller.style.overflow = 'auto';
                document.body.append(modal);
                modal.append(scroller);
                scroller.append(input);
                addDateTimePicker(input, 'datetime', 6);

                expect(modal.querySelector('.dtp-popup-portal')?.parentElement).toBe(modal);
                expect(scroller.querySelector('.datetime-picker')).toBeNull();
                expect(scroller.contains(input)).toBe(true);
                destroyDateTimePickers(modal);
                expect(document.querySelector('.dtp-popup-portal')).toBeNull();
            });

            test('positions the inline picker below the whole editor including its NULL checkbox', () => {
                const input = setupDateTimePicker('-123:45:56.123456');
                const editor = document.createElement('div');
                editor.className = 'cEdit';
                const nullBox = document.createElement('input');
                nullBox.type = 'checkbox';
                document.body.append(editor);
                editor.append(input, nullBox);
                jest.spyOn(editor, 'getBoundingClientRect').mockReturnValue({
                    x: 20, y: 100, left: 20, top: 100, right: 220, bottom: 200,
                    width: 200, height: 100, toJSON: () => ({}),
                });

                const picker = addDateTimePicker(input, 'time', 6);
                picker.openPicker();

                const portal = document.querySelector<HTMLElement>('.dtp-popup-portal');
                expect(portal).not.toBeNull();
                expect(Number.parseFloat(portal?.style.top ?? '')).toBeGreaterThanOrEqual(200);
                expect(input.value).toBe('-123:45:56.123456');
                expect(nullBox.checked).toBe(false);
            });

            test('shows the selected time without duplicate slider values or a Done footer', () => {
                const input = setupDateTimePicker('2025-01-02 03:04:05.123456');
                addDateTimePicker(input, 'datetime', 6);
                expect(document.querySelector('.datetime-picker.dtp-phpmyadmin')).not.toBeNull();
                expect(document.querySelector('#close-button')).toBeNull();
                expect(document.querySelector('.dtp-footer')).toBeNull();
                for (const unit of ['hours', 'minutes', 'seconds', 'milliseconds', 'microseconds']) {
                    expect(document.querySelector(`[data-dtp-value="${unit}"]`)).toBeNull();
                }

                const hours = document.querySelector<HTMLInputElement>('input[data-dtp-unit="hours"]');
                if (! hours) {
                    throw new Error('Expected the hour slider');
                }

                hours.value = '19';
                hours.dispatchEvent(new Event('input', { bubbles: true }));
                expect(document.querySelector<HTMLInputElement>('#selected-datetime')?.value).toContain('19:04:05.123456');
                expect(input.value).toBe('2025-01-02 19:04:05.123456');
            });

            test.each(['date', 'datetime'] as const)(
                'keeps the %s picker open after selecting a day until an outside click',
                type => {
                    const input = setupDateTimePicker(type === 'date' ? '2025-01-02' : '2025-01-02 03:04:05.123456');
                    const picker = addDateTimePicker(input, type, 6);
                    picker.openPicker();
                    const day = document.querySelector<HTMLElement>('.day-cell[data-date="2025-01-15"]');
                    if (! day) {
                        throw new Error('Expected the fifteenth day');
                    }

                    day.click();
                    expect(input.value).toBe(type === 'date' ? '2025-01-15' : '2025-01-15 03:04:05.123456');
                    expect(picker.isPickerVisible()).toBe(true);

                    if (type === 'datetime') {
                        const hours = document.querySelector<HTMLInputElement>('input[data-dtp-unit="hours"]');
                        if (! hours) {
                            throw new Error('Expected the hour slider');
                        }

                        hours.value = '19';
                        hours.dispatchEvent(new Event('input', { bubbles: true }));
                        expect(input.value).toBe('2025-01-15 19:04:05.123456');
                        expect(picker.isPickerVisible()).toBe(true);
                    }

                    document.body.click();
                    expect(picker.isPickerVisible()).toBe(false);
                }
            );

            test('selects a timezone without shifting SQL wall-clock values or losing fractions', () => {
                const input = setupDateTimePicker('2025-01-02 03:04:05.123456');
                const picker = addDateTimePicker(input, 'datetime', 6);
                const select = document.querySelector<HTMLSelectElement>('select[data-dtp-unit="timezone"]');
                if (! select) {
                    throw new Error('Expected the native timezone selector');
                }

                select.value = '330';
                select.dispatchEvent(new Event('change', { bubbles: true }));
                expect(picker.getTimezoneOffset()).toBe(330);
                expect(picker.getZonedDate()?.toISOString()).toBe('2025-01-01T21:34:05.123Z');
                expect(picker.getFractionalSeconds()).toBe('123456000');
                expect(input.value).toBe('2025-01-02 03:04:05.123456');

                const trigger = document.querySelector<HTMLButtonElement>('.datetimepicker-trigger');
                if (! trigger) {
                    throw new Error('Expected the picker trigger');
                }

                Object.defineProperty(trigger, 'offsetParent', { value: document.body });
                trigger.click();
                expect(select.value).toBe('330');
                expect(input.value).toBe('2025-01-02 03:04:05.123456');
            });

            test.each(['date', 'time'] as const)('does not offer an irrelevant timezone selector for SQL %s', type => {
                const input = setupDateTimePicker(type === 'date' ? '2025-01-02' : '-123:45:56.123456');
                addDateTimePicker(input, type, 6);
                expect(document.querySelector('[data-dtp-unit="timezone"]')).toBeNull();
            });

            test('updates signed SQL durations through native sliders without Date rollover', () => {
                const input = setupDateTimePicker('-123:45:56.123456');
                addDateTimePicker(input, 'time', 6);
                const hours = document.querySelector<HTMLInputElement>('input[data-dtp-unit="hours"]');
                if (! hours) {
                    throw new Error('Expected the native hour control');
                }

                for (const unit of ['hours', 'minutes', 'seconds']) {
                    expect(document.querySelector<HTMLInputElement>(`input[data-dtp-unit="${unit}"]`)?.type).toBe('range');
                }

                expect(document.querySelectorAll('[data-dtp-value]')).toHaveLength(0);
                expect(hours.max).toBe('838');
                hours.value = '837';
                hours.dispatchEvent(new Event('input', { bubbles: true }));
                expect(input.value).toBe('-837:45:56.123456');
            });

            test.each([0, 1, 2, 3, 4, 5, 6])('keeps exactly %i SQL fractional digits', precision => {
                const input = setupDateTimePicker('2025-01-02 03:04:05');
                const picker = addDateTimePicker(input, 'datetime', precision);
                picker.setDate(new Date(2025, 0, 2, 3, 4, 5, 123), '123456789');
                expect(input.value).toBe('2025-01-02 03:04:05' + (precision > 0 ? '.' + '123456789'.slice(0, precision) : ''));
            });

            test('initializes timestamp fields with a precision suffix', () => {
                const input = setupDateTimePicker('2025-01-02 03:04:05.123456');
                addDatepicker($(input), 'timestamp(6)', { precision: 6 });
                expect(input.classList.contains('hasDatepicker')).toBe(true);
                expect(input.value).toBe('2025-01-02 03:04:05.123456');
            });

            test('keeps the inline picker open for signed extended-hour durations', () => {
                const input = setupDateTimePicker('-123:45:56.123456');
                const picker = addDateTimePicker(input, 'time', 6);
                const trigger = document.querySelector<HTMLButtonElement>('.datetimepicker-trigger');
                if (! trigger) {
                    throw new Error('Expected the picker trigger');
                }

                Object.defineProperty(trigger, 'offsetParent', { value: document.body });
                const cell = $('<td data-type="time"></td>');

                toggleDatepickerIfInvalid(cell, $(input));
                expect(picker.isPickerVisible()).toBe(true);
                expect(input.value).toBe('-123:45:56.123456');
            });

            test.each(['time', 'date', 'datetime'] as const)(
                'opens the inline picker for an empty %s field without changing its value',
                type => {
                    const input = setupDateTimePicker('');
                    const picker = addDateTimePicker(input, type, 6);
                    const trigger = document.querySelector<HTMLButtonElement>('.datetimepicker-trigger');
                    if (! trigger) {
                        throw new Error('Expected the picker trigger');
                    }

                    Object.defineProperty(trigger, 'offsetParent', { value: document.body });
                    const onChange = jest.fn();
                    input.addEventListener('change', onChange);
                    toggleDatepickerIfInvalid($(`<td data-type="${type}"></td>`), $(input));
                    expect(picker.isPickerVisible()).toBe(true);
                    expect(input.value).toBe('');
                    expect(onChange).not.toHaveBeenCalled();
                }
            );

            test('destroys pickers even after their input is removed by an AJAX dialog', () => {
                const input = setupDateTimePicker('2025-01-02');
                addDateTimePicker(input, 'date');
                input.remove();
                destroyDateTimePickers();
                expect(Object.keys(window.DateTimePickers)).toHaveLength(0);
                expect(document.querySelector('.datetime-picker')).toBeNull();
                destroyDateTimePicker(input);
            });

            test('cleans up a closed dialog without destroying pickers elsewhere', () => {
                const input = setupDateTimePicker('2025-01-02');
                const modal = document.createElement('div');
                document.body.append(modal);
                modal.append(input);
                addDateTimePicker(input, 'date');
                const otherInput = document.createElement('input');
                otherInput.value = '2025-01-03';
                document.body.append(otherInput);
                addDateTimePicker(otherInput, 'date');
                destroyDateTimePickers(modal);
                expect(Object.keys(window.DateTimePickers)).toHaveLength(1);
                expect(input.classList.contains('hasDatepicker')).toBe(false);
                expect(otherInput.classList.contains('hasDatepicker')).toBe(true);
            });

            test.each(['sr@latin', 'be@latin', 'uz@latin', 'sr_Latn', 'invalid@locale'])(
                'uses a valid Intl locale for %s',
                language => {
                    const locale = getDateTimePickerLanguage(language);
                    expect(() => new Intl.DateTimeFormat(locale)).not.toThrow();
                }
            );

            test('keeps zero dates available for manual entry without a popup warning', () => {
                const input = setupDateTimePicker('0000-00-00');
                addDateTimePicker(input, 'date');
                expect(input.value).toBe('0000-00-00');
                expect(document.querySelector('.datetime-picker .note')).toBeNull();
            });

            test('reports a missing picker asset without aborting page initialization', () => {
                const input = setupDateTimePicker('2025-01-02');
                input.className = 'datefield';
                const original = window.initDateTimePickers;
                const showMessage = jest.spyOn(ajaxMessages, 'ajaxShowMessage').mockReturnValue($('<div>'));
                Object.defineProperty(window, 'initDateTimePickers', { configurable: true, writable: true, value: undefined });
                try {
                    expect(() => initializeDateTimeFields()).not.toThrow();
                    expect(showMessage).toHaveBeenCalledWith(window.Messages.strDateTimePickerUnavailable, false);
                    expect(input.value).toBe('2025-01-02');
                } finally {
                    window.initDateTimePickers = original;
                    showMessage.mockRestore();
                }
            });

            test('rejects invalid calendar dates', () => {
                expect(parseDateTimePickerValue('2025-02-30', 'date')).toBeNull();
            });
        });
    });
});
