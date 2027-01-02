/* eslint-env node, jest */

require('@vendor/jquery/jquery.validate.min.js');
require('phpmyadmin/table/change');

describe('Insert row validation', () => {
    beforeEach(() => {
        document.body.innerHTML = '<form id="insertForm">' +
            '<table class="insertRowTable"><tr><td>' +
            '<input id="first" name="fields[multi_edit][0][field]" min="0" max="100" value="10">' +
            '</td></tr></table>' +
            '<input type="checkbox" name="insert_ignore_1" id="insert_ignore_1">' +
            '<table class="insertRowTable"><tr><td>' +
            '<input id="second" name="fields[multi_edit][1][field]" min="0" max="100" value="200">' +
            '</td></tr></table>' +
            '</form>';

        // jsdom does not calculate layout; the two text fields are visible in the UI.
        $('#first, #second').each(function () {
            Object.defineProperty(this, 'offsetWidth', { value: 100 });
        });
        global.extendingValidatorMessages = jest.fn();
        $.datepicker = {};
        AJAX.fireOnload('table/change.js');
    });

    afterEach(() => {
        AJAX.fireTeardown('table/change.js');
        $('#insertForm').remove();
    });

    test('ignoring an invalid row allows valid rows to be submitted', () => {
        expect($('#insertForm').valid()).toBe(false);
        $('#insert_ignore_1').trigger('click');
        expect($('#insertForm').valid()).toBe(true);
        $('#insert_ignore_1').trigger('click');
        expect($('#insertForm').valid()).toBe(false);
    });

    test('an invalid non-ignored row still prevents submission', () => {
        $('#insert_ignore_1').prop('checked', true);
        $('#first').val('200');
        expect($('#insertForm').valid()).toBe(false);
        $('#first').val('10');
        expect($('#insertForm').valid()).toBe(true);
    });

    test('a hidden field remains excluded from validation', () => {
        $('#second').val('50');
        $('#insertForm').append('<input type="hidden" name="fields[multi_edit][0][hidden]" min="0" max="100" value="200">');
        expect($('#insertForm').valid()).toBe(true);
    });

    test('a row without an ignore checkbox is validated normally', () => {
        $('#insert_ignore_1').remove();
        expect($('#insertForm').valid()).toBe(false);
        $('#second').val('50');
        expect($('#insertForm').valid()).toBe(true);
    });

    test('a dynamically added row uses its own ignore checkbox', () => {
        $('#second').val('50');
        $('#insertForm').append('<input type="checkbox" name="insert_ignore_10" id="insert_ignore_10" checked>' +
            '<table class="insertRowTable"><tr><td>' +
            '<input id="third" name="fields[multi_edit][10][field]" min="0" max="100" value="200">' +
            '</td></tr></table>');
        Object.defineProperty($('#third')[0], 'offsetWidth', { value: 100 });
        expect($('#insertForm').valid()).toBe(true);
        $('#insert_ignore_10').trigger('click');
        expect($('#insertForm').valid()).toBe(false);
    });
});
