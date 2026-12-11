/* eslint-env node, jest */

import 'datetimepicker.js';
import $ from 'jquery';
import { stringifyJSON, toggleDatepickerIfInvalid } from '../../resources/js/modules/functions.ts';
import {
    addDateTimePicker,
    formatDateTimePickerValue,
    openDateTimePicker,
    parseDateTimePickerValue,
} from '../../resources/js/modules/functions/dateTimePicker.ts';

afterEach(() => {
    Object.keys(window.DateTimePickers).forEach((id) => {
        window.destroyDateTimePicker(id);
    });

    document.body.replaceChildren();
});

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
        strCalendarFractionalSecond: 'Fractional second',
        strCalendarNegative: 'Negative',
        strMysqlAllowedValuesTipTime: 'Allowed time values',
        strMysqlAllowedValuesTipDate: 'Allowed date values',
    };

    window.themeImagePath = '';
    window.firstDayOfCalendar = '1';

    const input = document.createElement('input');
    input.value = value;
    document.body.append(input);

    return input;
}

describe('Functions', () => {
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

            test('keeps negative MySQL TIME values and all fractional digits editable', () => {
                const input = setupDateTimePicker('-838:59:59.123456');
                addDateTimePicker(input, 'time', 6);

                const hours = document.querySelector<HTMLInputElement>('.dtp-sql-time-controls input[type="number"]');
                const fraction = document.querySelector<HTMLInputElement>('.dtp-sql-time-controls input[type="text"]');
                const negative = document.querySelector<HTMLInputElement>('.dtp-sql-time-controls input[type="checkbox"]');
                expect(hours?.max).toBe('838');
                expect(fraction?.value).toBe('123456');
                expect(negative?.checked).toBe(true);

                if (! hours || ! fraction || ! negative) {
                    throw new Error('Expected the SQL TIME controls to be rendered');
                }

                hours.value = '838';
                fraction.value = '654321';
                hours.dispatchEvent(new Event('input', { bubbles: true }));
                expect(input.value).toBe('-838:59:59.654321');

                hours.value = '839';
                hours.dispatchEvent(new Event('input', { bubbles: true }));
                expect(input.value).toBe('-838:59:59.654321');
            });

            test('edits fractional seconds beyond JavaScript Date millisecond precision', () => {
                const input = setupDateTimePicker('2025-01-02 03:04:05.123456');
                const picker = addDateTimePicker(input, 'datetime', 6);
                const fraction = document.querySelector<HTMLInputElement>('.dtp-sql-fraction-controls input');

                expect(fraction?.value).toBe('123456');
                if (! fraction) {
                    throw new Error('Expected the fractional seconds control to be rendered');
                }

                fraction.value = '654321';
                fraction.dispatchEvent(new Event('input', { bubbles: true }));
                expect(input.value).toBe('2025-01-02 03:04:05.654321');

                picker.setDate(new Date(2025, 0, 3, 4, 5, 6, 789));
                expect(input.value).toBe('2025-01-03 04:05:06.654321');
            });

            test('opens the actual picker only after its trigger has a visible offset parent', () => {
                const input = setupDateTimePicker('2025-01-02 03:04:05');
                const picker = addDateTimePicker(input, 'datetime');
                const trigger = document.getElementById(input.dataset.datepickerTriggerId ?? '');

                expect(() => openDateTimePicker(input)).not.toThrow();
                expect(picker.isPickerVisible()).toBe(false);

                if (! trigger) {
                    throw new Error('Expected the picker trigger to be rendered');
                }

                Object.defineProperty(trigger, 'offsetParent', { configurable: true, value: document.body });
                openDateTimePicker(input);
                expect(picker.isPickerVisible()).toBe(true);
            });

            test('resynchronizes signed extended TIME input before opening the actual picker', () => {
                const input = setupDateTimePicker('01:02:03.123456');
                addDateTimePicker(input, 'time', 6);
                const trigger = document.getElementById(input.dataset.datepickerTriggerId ?? '');
                input.value = '-838:59:58.654321';

                if (! trigger) {
                    throw new Error('Expected the picker trigger to be rendered');
                }

                Object.defineProperty(trigger, 'offsetParent', { configurable: true, value: document.body });
                openDateTimePicker(input);

                expect(document.querySelector<HTMLInputElement>('.dtp-sql-time-controls input[type="number"]')?.value)
                    .toBe('838');

                expect(document.querySelector<HTMLInputElement>('.dtp-sql-time-controls input[type="text"]')?.value)
                    .toBe('654321');

                expect(document.querySelector<HTMLInputElement>('.dtp-sql-time-controls input[type="checkbox"]')?.checked)
                    .toBe(true);

                expect(input.value).toBe('-838:59:58.654321');
                const cell = document.createElement('td');
                cell.dataset.type = 'time';
                toggleDatepickerIfInvalid($(cell), $(input));
                expect(window.getDateTimePicker(input.dataset.datepickerTriggerId ?? '')?.isPickerVisible()).toBe(true);
                input.value = '839:00:00';
                toggleDatepickerIfInvalid($(cell), $(input));
                expect(window.getDateTimePicker(input.dataset.datepickerTriggerId ?? '')?.isPickerVisible()).toBe(false);
            });

            test('rejects invalid calendar dates', () => {
                expect(parseDateTimePickerValue('2025-02-30', 'date')).toBeNull();
            });
        });
    });
});
