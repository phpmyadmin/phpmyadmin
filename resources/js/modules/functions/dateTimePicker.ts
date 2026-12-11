export type DateTimeFieldType = 'date' | 'time' | 'datetime' | 'timestamp';

interface MySqlTimeValue {
    negative: boolean;
    hours: number;
    minutes: number;
    seconds: number;
    fraction: string;
}

interface MySqlTimeControls {
    hours: HTMLInputElement;
    minutes: HTMLInputElement;
    seconds: HTMLInputElement;
    fraction: HTMLInputElement | null;
    negative: HTMLInputElement;
}

let triggerId = 0;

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

function parseMySqlTimeValue (value: string): MySqlTimeValue | null {
    const match = value.match(/^(-?)(\d{1,3}):([0-5]\d)(?::([0-5]\d)(?:\.(\d{1,6}))?)?$/);
    if (! match) {
        return null;
    }

    const hours = Number(match[2]);
    if (hours > 838) {
        return null;
    }

    return {
        negative: match[1] === '-',
        hours,
        minutes: Number(match[3]),
        seconds: Number(match[4] ?? 0),
        fraction: match[5] ?? '',
    };
}

function createTimeDate (value: MySqlTimeValue): Date {
    const milliseconds = Number(value.fraction.padEnd(3, '0').slice(0, 3));

    return new Date(Date.UTC(1970, 0, 1, value.hours, value.minutes, value.seconds, milliseconds));
}

function addNumberControl (
    container: HTMLElement,
    id: string,
    labelText: string,
    value: number,
    max: number
): HTMLInputElement {
    const column = document.createElement('div');
    column.className = 'col-6';

    const label = document.createElement('label');
    label.className = 'form-label';
    label.htmlFor = id;
    label.textContent = labelText;

    const input = document.createElement('input');
    input.id = id;
    input.className = 'form-control form-control-sm';
    input.type = 'number';
    input.min = '0';
    input.max = String(max);
    input.step = '1';
    input.value = String(value);

    column.append(label, input);
    container.append(column);

    return input;
}

function addFractionControl (
    container: HTMLElement,
    id: string,
    labelText: string,
    precision: number,
    value: string
): HTMLInputElement {
    const column = document.createElement('div');
    column.className = 'col-12';

    const label = document.createElement('label');
    label.className = 'form-label';
    label.htmlFor = id;
    label.textContent = labelText;

    const input = document.createElement('input');
    input.id = id;
    input.className = 'form-control form-control-sm';
    input.type = 'text';
    input.inputMode = 'numeric';
    input.maxLength = precision;
    input.pattern = `\\d{0,${precision}}`;
    input.value = value;

    column.append(label, input);
    container.append(column);

    return input;
}

function parseControlNumber (input: HTMLInputElement, max: number): number | null {
    if (input.value === '') {
        return null;
    }

    const value = Number(input.value);

    return Number.isInteger(value) && value >= 0 && value <= max ? value : null;
}

function normalizeFractionControl (input: HTMLInputElement, precision: number): string | null {
    if (! new RegExp(`^\\d{0,${precision}}$`).test(input.value)) {
        return null;
    }

    return input.value.padEnd(precision, '0');
}

function notifyInputValueChanged (input: HTMLInputElement): void {
    input.dispatchEvent(new Event('input', { bubbles: true }));
    input.dispatchEvent(new Event('change', { bubbles: true }));
}

export function parseDateTimePickerValue (value: string, type: DateTimeFieldType): Date | null {
    if (type === 'time') {
        const time = parseMySqlTimeValue(value);
        if (! time) {
            return null;
        }

        const epoch = Date.UTC(1970, 0, 1);
        const elapsed = createTimeDate(time).getTime() - epoch;

        return new Date(epoch + (time.negative ? -elapsed : elapsed));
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

function getFractionFromValue (value: string, precision: number): string {
    const fraction = value.match(/\.(\d+)$/)?.[1] ?? '';

    return fraction.padEnd(precision, '0').slice(0, precision);
}

function syncFractionControl (value: string, control: HTMLInputElement | null, precision: number): void {
    if (control) {
        control.value = getFractionFromValue(value, precision);
    }
}

function syncTimeControls (value: string, controls: MySqlTimeControls | null, precision: number): void {
    const time = parseMySqlTimeValue(value);
    if (! time || ! controls) {
        return;
    }

    controls.hours.value = String(time.hours);
    controls.minutes.value = String(time.minutes);
    controls.seconds.value = String(time.seconds);
    controls.negative.checked = time.negative;
    if (controls.fraction) {
        controls.fraction.value = time.fraction.padEnd(precision, '0').slice(0, precision);
    }
}

function getTimeControlsValue (controls: MySqlTimeControls, precision: number): MySqlTimeValue | null {
    const hours = parseControlNumber(controls.hours, 838);
    const minutes = parseControlNumber(controls.minutes, 59);
    const seconds = parseControlNumber(controls.seconds, 59);
    const fraction = controls.fraction ? normalizeFractionControl(controls.fraction, precision) : '';
    if (hours === null || minutes === null || seconds === null || fraction === null) {
        return null;
    }

    return { negative: controls.negative.checked, hours, minutes, seconds, fraction };
}

function getPicker (input: HTMLInputElement): DateTimePickerInstance | null {
    const id = input.dataset.datepickerTriggerId;

    return id ? window.getDateTimePicker(id) : null;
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
    const parsedTime = type === 'time' ? parseMySqlTimeValue(input.value) : null;
    const initialValue = type === 'time'
        ? (parsedTime ? createTimeDate(parsedTime) : new Date(Date.UTC(1970, 0, 1)))
        : parseDateTimePickerValue(input.value, type) ?? new Date();
    const trigger = document.createElement('button');
    const id = `pma-datetimepicker-${triggerId++}`;
    const language = document.documentElement.lang.replace('_', '-');
    const configuredFirstDay = Number(firstDayOfWeek ?? window.firstDayOfCalendar);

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
    let synchronizingFromInput = false;
    let synchronizingFromControls = false;
    let timeControls: MySqlTimeControls | null = null;
    let fractionControl: HTMLInputElement | null = null;

    trigger.addEventListener('click', () => {
        const selectedDate = parseDateTimePickerValue(input.value, type);
        const activePicker = window.getDateTimePicker(id);
        if (selectedDate && activePicker) {
            synchronizingFromInput = true;
            try {
                if (type === 'time') {
                    syncTimeControls(input.value, timeControls, decimals);
                    const time = parseMySqlTimeValue(input.value);
                    if (time) {
                        activePicker.setDate(createTimeDate(time));
                    }
                } else {
                    syncFractionControl(input.value, fractionControl, decimals);
                    activePicker.setDate(selectedDate);
                }
            } finally {
                synchronizingFromInput = false;
            }
        }
    });

    const options: DateTimePickerOptions = {
        mode: 'button',
        initialValue,
        dateOnly: type === 'date',
        showCalendar: type !== 'time',
        showDaysOfWeek: type !== 'time',
        showUtcToggle: false,
        showSelectedDatetime: false,
        showNowButton: false,
        showCloseButton: true,
        closeOnClickOutside: true,
        sliders: type === 'date' || type === 'time' ? [] : ['hours', 'minutes', 'seconds'],
        defaultToUTC: type === 'time',
        inputTimeZone: type === 'time' ? 'utc' : 'local',
        firstDayOfWeek: Number.isInteger(configuredFirstDay) && configuredFirstDay >= 1 && configuredFirstDay <= 7
            ? configuredFirstDay % 7
            : 0,
        language: language || 'en',
        useBootstrap: true,
        labels: {
            prevMonth: window.Messages.strCalendarPrevious,
            nextMonth: window.Messages.strCalendarNext,
            close: window.Messages.strCalendarClose,
        },
        onSelect: () => undefined,
        onChange: (date: Date) => {
            if (! initialized || synchronizingFromInput || synchronizingFromControls || type === 'time') {
                return;
            }

            const fraction = fractionControl ? normalizeFractionControl(fractionControl, decimals) : undefined;
            if (fraction === null) {
                return;
            }

            input.value = formatDateTimePickerValue(date, type, decimals, input.value, fraction);
            notifyInputValueChanged(input);
        },
    };

    trigger.classList.add('datepick');
    try {
        window.initDateTimePickers(options);
    } finally {
        trigger.classList.remove('datepick');
    }

    const picker = window.getDateTimePicker(id);
    if (! picker) {
        trigger.remove();
        throw new Error('DateTimePicker failed to initialize');
    }

    const pickerElement = trigger.nextElementSibling?.querySelector<HTMLElement>('.datetime-picker');
    if (! pickerElement) {
        window.destroyDateTimePicker(id);
        trigger.remove();
        throw new Error('DateTimePicker container was not created');
    }

    initialized = true;
    input.dataset.datepickerTriggerId = id;
    input.classList.add('hasDatepicker');

    if (type === 'time') {
        pickerElement?.querySelector<HTMLElement>('.dtp-nav-section')?.style.setProperty('display', 'none');
        pickerElement?.querySelector<HTMLElement>('.dtp-calendar-section')?.style.setProperty('display', 'none');
        pickerElement.querySelector<HTMLElement>('.sliders-container')?.remove();

        const controls = document.createElement('div');
        controls.className = 'row g-2 p-2 dtp-sql-time-controls';
        const initialTime = parseMySqlTimeValue(input.value);
        const hours = addNumberControl(controls, `${id}-hours`, window.Messages.strCalendarHour, initialTime?.hours ?? 0, 838);
        const minutes = addNumberControl(controls, `${id}-minutes`, window.Messages.strCalendarMinute, initialTime?.minutes ?? 0, 59);
        const seconds = addNumberControl(controls, `${id}-seconds`, window.Messages.strCalendarSecond, initialTime?.seconds ?? 0, 59);
        const fraction = decimals > 0
            ? addFractionControl(
                controls,
                `${id}-fraction`,
                window.Messages.strCalendarFractionalSecond,
                decimals,
                initialTime?.fraction.padEnd(decimals, '0') ?? '0'.repeat(decimals)
            )
            : null;
        const signColumn = document.createElement('div');
        signColumn.className = 'col-12';
        const signLabel = document.createElement('div');
        signLabel.className = 'form-check';
        const negative = document.createElement('input');
        negative.id = `${id}-negative`;
        negative.className = 'form-check-input';
        negative.type = 'checkbox';
        negative.checked = initialTime?.negative ?? false;
        const signText = document.createElement('label');
        signText.className = 'form-check-label';
        signText.htmlFor = negative.id;
        signText.textContent = window.Messages.strCalendarNegative;
        signLabel.append(negative, signText);
        signColumn.append(signLabel);
        controls.append(signColumn);
        pickerElement.append(controls);
        timeControls = { hours, minutes, seconds, fraction, negative };

        const updateTimeValue = () => {
            const time = getTimeControlsValue(timeControls, decimals);
            if (! time) {
                return;
            }

            const date = createTimeDate(time);
            synchronizingFromControls = true;
            try {
                picker.setDate(date);
            } finally {
                synchronizingFromControls = false;
            }

            input.value = formatDateTimePickerValue(
                date,
                'time',
                decimals,
                input.value,
                time.fraction,
                time.negative
            );

            notifyInputValueChanged(input);
        };

        controls.addEventListener('input', updateTimeValue);
    }

    if (type === 'date' || type === 'time') {
        const note = document.createElement('p');
        note.className = 'note';
        note.textContent = type === 'time'
            ? window.Messages.strMysqlAllowedValuesTipTime
            : window.Messages.strMysqlAllowedValuesTipDate;

        pickerElement.append(note);
    }

    if (decimals > 0 && type !== 'time') {
        const controls = document.createElement('div');
        controls.className = 'row g-2 p-2 dtp-sql-fraction-controls';
        const fractionalSecondInput = addFractionControl(
            controls,
            `${id}-fraction`,
            window.Messages.strCalendarFractionalSecond,
            decimals,
            getFractionFromValue(input.value, decimals)
        );
        fractionControl = fractionalSecondInput;

        pickerElement.append(controls);

        fractionalSecondInput.addEventListener('input', () => {
            const fraction = normalizeFractionControl(fractionalSecondInput, decimals);
            if (fraction === null) {
                return;
            }

            const date = picker.getSelectedDate();
            date.setMilliseconds(Number(fraction.padEnd(3, '0').slice(0, 3)));
            synchronizingFromControls = true;
            try {
                picker.setDate(date);
            } finally {
                synchronizingFromControls = false;
            }

            input.value = formatDateTimePickerValue(date, type, decimals, input.value, fraction);
            notifyInputValueChanged(input);
        });

        syncFractionControl(input.value, fractionalSecondInput, decimals);
    }

    if (type === 'time') {
        // SQL TIME permits signed durations up to 838 hours, not the library's 0-23 hour slider range.
        const time = parseMySqlTimeValue(input.value);
        if (timeControls && time) {
            syncTimeControls(input.value, timeControls, decimals);
        }
    }

    return picker;
}

export function destroyDateTimePicker (element: HTMLElement | null | undefined): void {
    if (! (element instanceof HTMLInputElement)) {
        return;
    }

    const input = element;
    const id = input.dataset.datepickerTriggerId;
    if (! id) {
        return;
    }

    window.destroyDateTimePicker(id);
    document.getElementById(id)?.remove();
    delete input.dataset.datepickerTriggerId;
    input.classList.remove('hasDatepicker');
}

export function openDateTimePicker (element: HTMLElement | null | undefined): void {
    if (! (element instanceof HTMLInputElement)) {
        return;
    }

    const input = element;
    const picker = getPicker(input);
    const id = input.dataset.datepickerTriggerId;
    const trigger = id ? document.getElementById(id) : null;
    if (picker && trigger && trigger.offsetParent && ! picker.isPickerVisible()) {
        trigger.click();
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
