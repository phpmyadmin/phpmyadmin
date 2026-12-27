export type DateTimeFieldType = 'date' | 'time' | 'datetime' | 'timestamp';

let triggerId = 0;
const pickerInputs = new Set<HTMLInputElement>();

function createLocalDate (
    year: number,
    month: number,
    day: number,
    hour = 0,
    minute = 0,
    second = 0,
    millisecond = 0
): Date | null {
    const date = new Date(0);
    date.setFullYear(year, month - 1, day);
    date.setHours(hour, minute, second, millisecond);

    if (date.getFullYear() !== year || date.getMonth() !== month - 1 || date.getDate() !== day) {
        return null;
    }

    return date;
}

function parseTimeParts (value: string): DateTimePickerTimeParts | null {
    const match = value.match(/^([-+]?)(\d{1,3}):([0-5]\d)(?::([0-5]\d)(?:\.(\d{1,6}))?)?$/);
    if (! match || Number(match[2]) > 838) {
        return null;
    }

    return {
        negative: match[1] === '-',
        hours: Number(match[2]),
        minutes: Number(match[3]),
        seconds: Number(match[4] ?? 0),
        fractionalSeconds: (match[5] ?? '').padEnd(9, '0'),
    };
}

function formatTimeParts (parts: DateTimePickerTimeParts, precision: number): string {
    const time = [parts.hours, parts.minutes, parts.seconds].map(value => String(value).padStart(2, '0')).join(':');

    return (parts.negative ? '-' : '') + time + (precision > 0 ? '.' + parts.fractionalSeconds.slice(0, precision) : '');
}

function notifyInputValueChanged (input: HTMLInputElement): void {
    input.dispatchEvent(new Event('input', { bubbles: true }));
    input.dispatchEvent(new Event('change', { bubbles: true }));
}

export function parseDateTimePickerValue (value: string, type: DateTimeFieldType): Date | null {
    if (type === 'time') {
        const parts = parseTimeParts(value);
        if (! parts) {
            return null;
        }

        const elapsed = ((parts.hours * 60 + parts.minutes) * 60 + parts.seconds) * 1000 +
            Number(parts.fractionalSeconds.slice(0, 3));

        return new Date(Date.UTC(1970, 0, 1) + (parts.negative ? -elapsed : elapsed));
    }

    const match = value.match(/^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}):(\d{2})(?::(\d{2})(?:\.(\d{1,6}))?)?)?$/);
    if (! match) {
        return null;
    }

    const year = Number(match[1]);
    const month = Number(match[2]);
    const day = Number(match[3]);
    const hour = Number(match[4] ?? 0);
    const minute = Number(match[5] ?? 0);
    const second = Number(match[6] ?? 0);
    const millisecond = Number((match[7] ?? '').padEnd(3, '0').slice(0, 3));

    if (month < 1 || month > 12 || hour > 23 || minute > 59 || second > 59) {
        return null;
    }

    return createLocalDate(year, month, day, hour, minute, second, millisecond);
}

export function formatDateTimePickerValue (
    date: Date,
    type: DateTimeFieldType,
    precision = 0,
    previousValue = '',
    fractionOverride?: string,
    timeNegative?: boolean
): string {
    const digits = Math.max(0, Math.min(6, Math.floor(precision)));
    let hour: number;
    let minute: number;
    let second: number;
    let millisecond: number;

    if (type === 'time') {
        const elapsed = date.getTime() - Date.UTC(1970, 0, 1);
        const absolute = Math.abs(elapsed);
        hour = Math.floor(absolute / 3_600_000);
        minute = Math.floor((absolute % 3_600_000) / 60_000);
        second = Math.floor((absolute % 60_000) / 1_000);
        millisecond = Math.floor(absolute % 1_000);
        const negative = timeNegative ?? (elapsed < 0 || (elapsed === 0 && previousValue.trim().startsWith('-')));
        const sign = negative ? '-' : '';

        return `${sign}${String(hour).padStart(2, '0')}:${String(minute).padStart(2, '0')}:${String(second).padStart(2, '0')}${formatFraction(millisecond, digits, previousValue, fractionOverride)}`;
    }

    const year = date.getFullYear();
    const month = date.getMonth() + 1;
    const day = date.getDate();
    hour = date.getHours();
    minute = date.getMinutes();
    second = date.getSeconds();
    millisecond = date.getMilliseconds();

    const dateString = `${String(year).padStart(4, '0')}-${String(month).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
    if (type === 'date') {
        return dateString;
    }

    return `${dateString} ${String(hour).padStart(2, '0')}:${String(minute).padStart(2, '0')}:${String(second).padStart(2, '0')}${formatFraction(millisecond, digits, previousValue, fractionOverride)}`;
}

function formatFraction (
    millisecond: number,
    precision: number,
    previousValue: string,
    fractionOverride?: string
): string {
    if (precision === 0) {
        return '';
    }

    if (fractionOverride !== undefined) {
        return `.${fractionOverride.padEnd(precision, '0').slice(0, precision)}`;
    }

    const oldFraction = previousValue.match(/\.(\d+)/)?.[1] ?? '';
    const digits = String(millisecond).padStart(3, '0');
    const fraction = precision <= 3
        ? digits.slice(0, precision)
        : digits + oldFraction.slice(3).padEnd(precision - 3, '0').slice(0, precision - 3);

    return `.${fraction}`;
}

function getPicker (input: HTMLInputElement): DateTimePickerInstance | null {
    const id = input.dataset.datepickerTriggerId;

    return id ? window.getDateTimePicker(id) : null;
}

export function formatDateTimePickerAxisValue (value: number, type: string, language: string): string {
    const date = new Date(value);

    return /^time(?:\(\d+\))?$/i.test(type)
        ? formatDateTimePickerValue(date, 'time')
        : date.toLocaleString(language);
}

export function getDateTimePickerLanguage (language: string): string {
    const tag = language.replace(/@latin$/i, '-Latn').replace(/_/g, '-');
    try {
        return Intl.DateTimeFormat.supportedLocalesOf([tag])[0] ?? 'en';
    } catch (error) {
        if (! (error instanceof RangeError)) {
            throw error;
        }

        return 'en';
    }
}

export function addDateTimePicker (
    input: HTMLInputElement,
    type: DateTimeFieldType,
    precision = 0,
    firstDayOfWeek?: number
): DateTimePickerInstance {
    if (typeof window.initDateTimePickers !== 'function' || typeof window.getDateTimePicker !== 'function') {
        throw new Error('DateTimePicker library is not loaded');
    }

    const existing = getPicker(input);
    if (existing) {
        return existing;
    }

    const decimals = Math.max(0, Math.min(6, Math.floor(precision)));
    const timeParts = type === 'time' ? parseTimeParts(input.value) : null;
    const configuredFirstDay = Number(firstDayOfWeek ?? window.firstDayOfCalendar);
    const trigger = document.createElement('button');
    const id = `pma-datetimepicker-${triggerId++}`;
    trigger.type = 'button';
    trigger.id = id;
    trigger.className = 'ui-datepicker-trigger datetimepicker-trigger';
    trigger.title = window.Messages.strCalendarOpen;
    trigger.setAttribute('aria-label', window.Messages.strCalendarOpen);
    trigger.style.cssText = 'background:transparent;border:0;cursor:pointer;padding:0';
    const image = document.createElement('img');
    image.src = window.themeImagePath + 'b_calendar.png';
    image.alt = '';
    trigger.append(image);
    input.insertAdjacentElement('afterend', trigger);

    let initialized = false;
    let synchronizing = false;
    const syncFromInput = (picker: DateTimePickerInstance): void => {
        synchronizing = true;
        try {
            if (type === 'time') {
                const parts = parseTimeParts(input.value);
                if (parts) {
                    picker.setTimeParts(parts);
                }
            } else {
                const date = parseDateTimePickerValue(input.value, type);
                if (date) {
                    const fraction = (input.value.match(/\.(\d+)$/)?.[1] ?? '').padEnd(9, '0');
                    picker.setDate(date, fraction);
                }
            }
        } finally {
            synchronizing = false;
        }
    };

    trigger.addEventListener('click', () => {
        const picker = window.getDateTimePicker(id);
        if (picker) {
            syncFromInput(picker);
        }
    });

    const inlineEditor = input.closest<HTMLElement>('.cEdit');
    const options: DateTimePickerOptions = {
        mode: 'button',
        appendTo: input.closest<HTMLElement>('.modal, .ui-dialog') ?? document.body,
        anchorElement: inlineEditor,
        placement: inlineEditor ? 'below' : 'auto',
        initialValue: type === 'time'
            ? (timeParts ? formatTimeParts(timeParts, decimals) : '00:00:00')
            : parseDateTimePickerValue(input.value, type) ?? new Date(),
        dateOnly: type === 'date',
        timeOnly: type === 'time',
        timeOnlyControl: 'slider',
        duration: type === 'time',
        hourMax: type === 'time' ? 838 : 23,
        fractionalDigits: type === 'date' ? 0 : decimals,
        showUtcToggle: false,
        showSliderValues: false,
        showFractionSliderValues: false,
        showTimezoneSelect: type === 'datetime' || type === 'timestamp',
        timezoneOffset: -new Date().getTimezoneOffset(),
        showSelectedDatetime: type !== 'date',
        showNowButton: false,
        showCloseButton: false,
        closeOnClickOutside: true,
        sliders: type === 'date' ? [] : ['hours', 'minutes', 'seconds'],
        firstDayOfWeek: Number.isInteger(configuredFirstDay) && configuredFirstDay >= 1 && configuredFirstDay <= 7
            ? configuredFirstDay % 7
            : 0,
        language: getDateTimePickerLanguage(document.documentElement.lang),
        useBootstrap: true,
        themeClass: 'dtp-theme-bootstrap dtp-phpmyadmin',
        labels: {
            prevMonth: window.Messages.strCalendarPrevious,
            nextMonth: window.Messages.strCalendarNext,
            close: window.Messages.strCalendarClose,
            hours: window.Messages.strCalendarHour,
            minutes: window.Messages.strCalendarMinute,
            seconds: window.Messages.strCalendarSecond,
            milliseconds: window.Messages.strCalendarMillisecond,
            microseconds: window.Messages.strCalendarMicrosecond,
            fractionalSeconds: window.Messages.strCalendarFractionalSecond,
            negative: window.Messages.strCalendarNegative,
            timezone: window.Messages.strCalendarTimezone,
        },
        onSelect: () => undefined,
        onChange: (date: Date, fraction: string) => {
            if (! initialized || synchronizing || type === 'time') {
                return;
            }

            input.value = formatDateTimePickerValue(date, type, decimals, input.value, fraction);
            notifyInputValueChanged(input);
        },
        onTimePartsChange: (parts: DateTimePickerTimeParts) => {
            if (! initialized || synchronizing) {
                return;
            }

            input.value = formatTimeParts(parts, decimals);
            notifyInputValueChanged(input);
        },
    };

    trigger.classList.add('datepick');
    try {
        window.initDateTimePickers(options);
    } catch (error) {
        window.destroyDateTimePicker(id);
        trigger.remove();
        throw error;
    } finally {
        trigger.classList.remove('datepick');
    }

    const picker = window.getDateTimePicker(id);
    if (! picker) {
        trigger.remove();
        throw new Error('DateTimePicker failed to initialize');
    }

    syncFromInput(picker);
    initialized = true;
    input.dataset.datepickerTriggerId = id;
    input.classList.add('hasDatepicker');
    pickerInputs.add(input);

    return picker;
}

export function destroyDateTimePicker (element: HTMLElement | null | undefined): void {
    if (! (element instanceof HTMLInputElement)) {
        return;
    }

    const id = element.dataset.datepickerTriggerId;
    if (id) {
        window.destroyDateTimePicker(id);
        document.getElementById(id)?.remove();
        delete element.dataset.datepickerTriggerId;
        element.classList.remove('hasDatepicker');
    }

    pickerInputs.delete(element);
}

export function destroyDateTimePickers (root?: Node): void {
    pickerInputs.forEach(input => {
        if (! root || root.contains(input)) {
            destroyDateTimePicker(input);
        }
    });
}

export function openDateTimePicker (element: HTMLElement | null | undefined): void {
    if (! (element instanceof HTMLInputElement)) {
        return;
    }

    const picker = getPicker(element);
    const id = element.dataset.datepickerTriggerId;
    if (picker && id && ! picker.isPickerVisible()) {
        document.getElementById(id)?.click();
    }
}

export function closeDateTimePicker (element: HTMLElement | null | undefined): void {
    if (element instanceof HTMLInputElement) {
        getPicker(element)?.closePicker();
    }
}

export function setDateTimePickerDate (element: HTMLElement | null | undefined, date: Date): boolean {
    return element instanceof HTMLInputElement ? getPicker(element)?.setDate(date) ?? false : false;
}

export function getDateTimePickerDate (element: HTMLElement | null | undefined): Date | null {
    return element instanceof HTMLInputElement ? getPicker(element)?.getSelectedDate() ?? null : null;
}
