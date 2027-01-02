/* eslint-env node, jest */

import $ from 'jquery';
import { CommonParams } from '../../../resources/js/modules/common.ts';
import { Indexes } from '../../../resources/js/modules/indexes.ts';

jest.mock('../../../resources/js/modules/ajax-message.ts', () => ({
    ajaxShowMessage: jest.fn(),
    ajaxRemoveMessage: jest.fn(),
}));

describe('Indexes modal event handling', () => {
    let postMock: jest.Mock;
    let modalMock: jest.Mock;

    beforeEach(() => {
        document.body.innerHTML =
            '<form>' +
            '  <input type="hidden" name="db" value="test_db">' +
            '  <input type="hidden" name="table" value="test_table">' +
            '  <input type="hidden" name="indexes" value="[]">' +
            '  <input type="text" name="field_name[0]" value="col1">' +
            '  <select name="field_type[0]"><option value="INT" selected>INT</option></select>' +
            '  <select name="field_key[0]" data-index=""><option value="none_0">---</option><option value="index_0" selected>INDEX</option></select>' +
            '  <input type="text" name="field_name[1]" value="col2">' +
            '  <select name="field_type[1]"><option value="INT" selected>INT</option></select>' +
            '  <select name="field_key[1]" data-index=""><option value="none_1">---</option><option value="index_1" selected>INDEX</option></select>' +
            '</form>';

        CommonParams.set('server', 1);
        window.Messages = {
            strLoading: 'Loading...',
            strClose: 'Close',
            strGo: 'Go',
            strCancel: 'Cancel',
            strAddIndex: 'Add index',
            strCreateSingleColumnIndex: 'Create single-column index',
            strCreateCompositeIndex: 'Create composite index',
            strMissingColumn: 'Missing column',
            strFormEmpty: 'Missing value in the form!',
        };

        modalMock = jest.fn(function (this: JQuery<HTMLElement>) {
            return this;
        });

        $.fn.modal = modalMock as unknown as JQuery['modal'];
        $.fn.sortable = jest.fn(function (this: JQuery<HTMLElement>) {
            return this;
        }) as unknown as JQuery['sortable'];

        postMock = jest.fn((_url: string, data: { columns?: string }, callback: (res: { success: boolean; message: string }) => void) => {
            const parsedColumns = JSON.parse(data.columns ?? '{}');
            const firstCol = Object.values(parsedColumns)[0] as [string, string];
            const colIdx = firstCol ? firstCol[1] : '0';

            callback({
                success: true,
                message:
                    '<form id="index_frm">' +
                    '  <input type="text" name="index[Key_name]" value="idx_' + colIdx + '">' +
                    '  <input type="text" name="index[Key_block_size]" value="16">' +
                    '  <input type="text" name="index[Index_comment]" value="">' +
                    '  <input type="text" name="index[Parser]" value="">' +
                    '  <select name="index[Index_type]"><option value="BTREE" selected>BTREE</option></select>' +
                    '  <table id="index_columns"><tbody><tr>' +
                    '    <td><select name="index[columns][names][]"><option value="' + colIdx + '" selected>col</option></select></td>' +
                    '    <td><input type="text" name="index[columns][sub_parts][]" value=""></td>' +
                    '  </tr></tbody></table>' +
                    '</form>',
            });
        });

        $.post = postMock as unknown as typeof $.post;
        Indexes.resetColumnLists();
    });

    afterEach(() => {
        jest.restoreAllMocks();
        document.body.innerHTML = '';
    });

    test('does not fire stale addIndexGo handler when confirming indexTypeSelectionDialog', () => {
        const sourceArray = Indexes.getIndexArray('index');

        Indexes.showAddIndexDialog(sourceArray, 0, ['0'], '0', {
            'Key_name': '',
            'Index_choice': 'INDEX',
        });

        $('#addIndexModalGoButton').trigger('click');

        expect(sourceArray).toHaveLength(1);
        expect(sourceArray[0].Key_name).toBe('idx_0');
        expect(sourceArray[0].Key_block_size).toBe('16');

        const addColumnSpy = jest.spyOn(Indexes, 'addColumnToIndex');

        Indexes.indexTypeSelectionDialog(sourceArray, 'index', '1');
        $('#addIndexModalGoButton').trigger('click');

        expect(addColumnSpy).not.toHaveBeenCalled();
        expect(sourceArray[0].Key_name).toBe('idx_0');
        expect(sourceArray[0].Key_block_size).toBe('16');

        $('#addIndexModalGoButton').trigger('click');

        expect(sourceArray).toHaveLength(2);
        expect(sourceArray[1].Key_name).toBe('idx_1');
        expect(sourceArray[1].Key_block_size).toBe('16');
    });
});
