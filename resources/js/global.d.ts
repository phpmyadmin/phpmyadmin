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
    initialValue?: Date | string;
    dateOnly?: boolean;
    showCalendar?: boolean;
    showDaysOfWeek?: boolean;
    showSliders?: boolean;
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
    labels?: Record<string, string>;
    onSelect?: (date: Date) => void;
    onChange?: (date: Date) => void;
}

interface DateTimePickerInstance {
    getSelectedDate: () => Date;
    setDate: (date: Date | string) => boolean;
    isPickerVisible: () => boolean;
    openPicker: () => void;
    closePicker: () => void;
    destroy: () => void;
}
