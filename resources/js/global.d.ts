interface Window {
    Messages: { [p: string]: string };
    maxInputVars: number;
    mysqlDocTemplate: string;
    themeImagePath: string;
    firstDayOfCalendar: string;
    opera: any;
    zxcvbnts: any;
    msCrypto: any;
    u2f: any;
    variableNames: string[];
    DateTimePickers: Record<string, DateTimePickerInstance>;
    initDateTimePickers: (options?: DateTimePickerOptions) => void;
    getDateTimePicker: (id: string) => DateTimePickerInstance | null;
    destroyDateTimePicker: (id: string) => void;
}

interface JQuery {
    sortableTable: (method: any) => any;

    menuResizer: (method: string|(() => number)) => any;

    filterByValue: (value: any) => any;

    tablesorter: any;
}

interface JQueryStatic {
    tablesorter: any;
    uiTableFilter: any;
}

interface DateTimePickerOptions {
    mode?: 'inline' | 'input' | 'button';
    appendTo?: HTMLElement | null;
    anchorElement?: HTMLElement | null;
    placement?: 'auto' | 'above' | 'below';
    initialValue?: Date | string;
    dateOnly?: boolean;
    timeOnly?: boolean;
    timeOnlyControl?: 'slider' | 'number';
    duration?: boolean;
    hourMax?: number;
    fractionalDigits?: number;
    showCalendar?: boolean;
    showDaysOfWeek?: boolean;
    showSliders?: boolean;
    showSliderValues?: boolean;
    showFractionSliderValues?: boolean;
    showTimezoneSelect?: boolean;
    timezoneOffset?: number;
    showUtcToggle?: boolean;
    showSelectedDatetime?: boolean;
    showNowButton?: boolean;
    showCloseButton?: boolean;
    closeOnClickOutside?: boolean;
    sliders?: string[];
    defaultToUTC?: boolean;
    inputTimeZone?: 'local' | 'utc';
    firstDayOfWeek?: number;
    language?: string;
    useBootstrap?: boolean;
    themeClass?: string;
    labels?: Record<string, string>;
    onSelect?: (date: Date, fraction: string) => void;
    onChange?: (date: Date, fraction: string) => void;
    onTimePartsChange?: (parts: DateTimePickerTimeParts) => void;
}

interface DateTimePickerTimeParts {
    negative: boolean;
    hours: number;
    minutes: number;
    seconds: number;
    fractionalSeconds: string;
}

interface DateTimePickerInstance {
    getSelectedDate: () => Date | null;
    setDate: (date: Date | string, fraction?: string) => boolean;
    getTimeParts: () => DateTimePickerTimeParts;
    setTimeParts: (parts: DateTimePickerTimeParts) => boolean;
    getTimezoneOffset: () => number | null;
    setTimezoneOffset: (minutes: number) => boolean;
    getZonedDate: () => Date | null;
    getFractionalSeconds: () => string;
    isPickerVisible: () => boolean;
    openPicker: () => void;
    closePicker: () => void;
    destroy: () => void;
}
