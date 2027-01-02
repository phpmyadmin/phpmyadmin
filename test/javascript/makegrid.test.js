/* eslint-env node, jest */

const makeGrid = require('phpmyadmin/makegrid');

describe('makeGrid datetime Enter handling (#20323)', () => {
    let originalMessages;
    let originalSql;
    let originalFirstDay;
    let originalAjax;
    let originalAddDatepicker;
    let originalToggleDatepicker;
    let originalAjaxShowMessage;
    let originalDatepicker;
    let originalFnDatepicker;
    let originalFnUiTooltip;
    let ajaxSpy;
    let toggleDatepickerSpy;

    const buildTableDom = () => {
        document.body.innerHTML = [
            '<div class="sqlqueryresults">',
            '  <div class="common_hidden_inputs">',
            '    <input type="hidden" name="server" value="1">',
            '    <input type="hidden" name="db" value="test">',
            '    <input type="hidden" name="table" value="test">',
            '  </div>',
            '  <div class="table_results_wrapper">',
            '    <table class="table_results data ajax">',
            '      <thead>',
            '        <tr>',
            '          <th data-column="id">id</th>',
            '          <th data-column="dt">dt</th>',
            '        </tr>',
            '      </thead>',
            '      <tbody>',
            '        <tr>',
            '          <td class="data grid_edit click1" data-type="int">',
            '            <input type="hidden" class="where_clause" value="`test`.`id` = 1">',
            '            <input type="hidden" class="condition_array" value="{&quot;`test`.`id`&quot;:&quot;= 1&quot;}">',
            '            <span>1</span>',
            '          </td>',
            '          <td class="data grid_edit click1 datetimefield" data-type="datetime" data-decimals="0">',
            '            <span>2026-05-30 20:31:31</span>',
            '          </td>',
            '        </tr>',
            '      </tbody>',
            '    </table>',
            '  </div>',
            '  <form class="navigation">',
            '    <input type="hidden" name="server" value="1">',
            '    <input type="hidden" name="db" value="test">',
            '    <input type="hidden" name="table" value="test">',
            '  </form>',
            '</div>',
            '<div id="ui-datepicker-div"></div>',
        ].join('');

        return document.querySelector('table.table_results');
    };

    const simulateEnter = ($input, datepickerSwallowsKeydown) => {
        const keydownEvent = new $.Event('keydown', { which: 13, keyCode: 13 });
        if (!datepickerSwallowsKeydown) {
            $input.trigger(keydownEvent);
        }
        const keyupEvent = new $.Event('keyup', { which: 13, keyCode: 13 });
        $input.trigger(keyupEvent);
    };

    beforeEach(() => {
        originalMessages = global.Messages;
        originalSql = global.Sql;
        originalFirstDay = global.firstDayOfCalendar;
        originalAjax = $.ajax;
        originalAddDatepicker = Functions.addDatepicker;
        originalToggleDatepicker = Functions.toggleDatepickerIfInvalid;
        originalAjaxShowMessage = Functions.ajaxShowMessage;
        originalDatepicker = $.datepicker;
        originalFnDatepicker = $.fn.datepicker;
        originalFnUiTooltip = $.fn.uiTooltip;

        global.firstDayOfCalendar = 0;
        global.Messages = {
            strGridEditFeatureHint: '',
            strGoToLink: 'Go to link:',
            strAlertNonUnique: '',
            strSaveCellWarning: '',
            strEnterValidHex: '',
            strColOrderHint: '',
            strShowAllCol: '',
            strColVisibHint: '',
            strCopyColumnSuccess: '',
            strCopyColumnFailure: '',
            strGo: 'Go',
        };
        global.Sql = {
            getFieldName: ($table, $td) => ($td && $td.hasClass('datetimefield') ? 'dt' : 'id'),
            urlEncode: (s) => encodeURIComponent(s),
        };

        $.datepicker = {
            // eslint-disable-next-line no-underscore-dangle
            _checkExternalClick: jest.fn(),
        };
        $.fn.datepicker = jest.fn(function () {
            return this;
        });
        $.fn.uiTooltip = jest.fn(function () {
            return this;
        });

        Functions.addDatepicker = jest.fn(($el) => {
            $el.addClass('hasDatepicker');
        });
        toggleDatepickerSpy = jest.fn();
        Functions.toggleDatepickerIfInvalid = toggleDatepickerSpy;
        Functions.ajaxShowMessage = jest.fn();

        ajaxSpy = jest.fn((options) => {
            if (options && typeof options.success === 'function') {
                options.success({
                    success: true,
                    message: '1 row affected.',
                    value: '2026-05-30 20:31:31',
                });
            }
            return {
                done: (cb) => {
                    if (typeof cb === 'function') {
                        cb();
                    }
                },
            };
        });
        $.ajax = ajaxSpy;
    });

    afterEach(() => {
        global.Messages = originalMessages;
        global.Sql = originalSql;
        global.firstDayOfCalendar = originalFirstDay;
        $.ajax = originalAjax;
        Functions.addDatepicker = originalAddDatepicker;
        Functions.toggleDatepickerIfInvalid = originalToggleDatepicker;
        Functions.ajaxShowMessage = originalAjaxShowMessage;
        $.datepicker = originalDatepicker;
        $.fn.datepicker = originalFnDatepicker;
        $.fn.uiTooltip = originalFnUiTooltip;
        document.body.innerHTML = '';
    });

    test('pressing Enter a second time on an unchanged datetime cell does not post an empty replace request', () => {
        const table = buildTableDom();
        makeGrid(table, false, false, false, true);

        const $dtCell = $('td.datetimefield');
        const $editBox = $('.cEdit input.edit_box');

        // First edit: open datetime cell and press Enter (datepicker swallows keydown)
        $dtCell.trigger('click');
        simulateEnter($editBox, true);
        expect(ajaxSpy).not.toHaveBeenCalled();

        // Second edit: open datetime cell again and press Enter without modifying value
        $dtCell.trigger('click');
        simulateEnter($editBox, true);
        expect(ajaxSpy).not.toHaveBeenCalled();
    });

    test('pressing Enter saves when datetime value is modified while datepicker swallows keydown', () => {
        const table = buildTableDom();
        makeGrid(table, false, false, false, true);

        const $dtCell = $('td.datetimefield');
        const $editBox = $('.cEdit input.edit_box');

        $dtCell.trigger('click');
        $editBox.val('2026-06-01 12:00:00');
        simulateEnter($editBox, true);

        expect(ajaxSpy).toHaveBeenCalledTimes(1);
        expect(ajaxSpy.mock.calls[0][0].url).toBe('index.php?route=/table/replace');
    });

    test('pressing Enter when datepicker does not swallow keydown does not trigger duplicate save on keyup', () => {
        const table = buildTableDom();
        makeGrid(table, false, false, false, true);

        const $dtCell = $('td.datetimefield');
        const $editBox = $('.cEdit input.edit_box');

        // Simulate datepicker hidden (e.g. invalid date toggled off), so both keydown and keyup fire
        $dtCell.trigger('click');
        simulateEnter($editBox, false);

        expect(ajaxSpy).not.toHaveBeenCalled();
    });

    test('editing a non-datetime cell after a datetime cell does not fire stale datepicker keyup handler', () => {
        const table = buildTableDom();
        makeGrid(table, false, false, false, true);

        const $dtCell = $('td.datetimefield');
        const $intCell = $('td[data-type="int"]');
        const $editBox = $('.cEdit input.edit_box');

        // Edit datetime cell first
        $dtCell.trigger('click');
        simulateEnter($editBox, true);
        toggleDatepickerSpy.mockClear();

        // Now edit non-datetime cell and press a key + Enter
        $intCell.trigger('click');
        $editBox.trigger(new $.Event('keyup', { which: 65, keyCode: 65 }));
        expect(toggleDatepickerSpy).not.toHaveBeenCalled();

        simulateEnter($editBox, false);
        expect(ajaxSpy).not.toHaveBeenCalled();
    });
});
