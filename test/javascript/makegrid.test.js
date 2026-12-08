/* eslint-env node, jest */

const $ = require('jquery');
const makeGrid = require('phpmyadmin/makegrid');

test('preserves Ctrl+Left and Ctrl+Right in editable grid fields', () => {
    window.Messages = {};
    document.body.innerHTML = '<table class="ajax"><tbody><tr><td class="data">two words</td></tr></tbody></table>';
    const table = document.querySelector('table');
    const tooltip = jest.spyOn(Functions, 'tooltip').mockImplementation(() => {});
    makeGrid(table, false, false, false);
    tooltip.mockRestore();

    const grid = $(table).data('pmaGrid');
    grid.isEditCellTextEditable = true;
    grid.moveLeft = jest.fn();
    grid.moveRight = jest.fn();

    for (const editor of [grid.cEditStd, grid.cEditTextarea]) {
        const $field = $(editor).find('.edit_box');
        for (const which of [37, 39]) {
            const event = new $.Event('keydown', { ctrlKey: true, which });
            $field.trigger(event);
            expect(event.isDefaultPrevented()).toBe(false);
        }
    }

    expect(grid.moveLeft).not.toHaveBeenCalled();
    expect(grid.moveRight).not.toHaveBeenCalled();

    const $input = $(grid.cEditStd).find('input');
    $input.trigger(new $.Event('keydown', { altKey: true, which: 37 }));
    $input.trigger(new $.Event('keydown', { altKey: true, which: 39 }));
    expect(grid.moveLeft).toHaveBeenCalledTimes(1);
    expect(grid.moveRight).toHaveBeenCalledTimes(1);
});
