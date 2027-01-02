/* eslint-env node, jest */

import $ from 'jquery';
import 'phpmyadmin/makegrid';

describe('Grid selection', () => {
    test('copies column names with and without sort links', () => {
        document.body.innerHTML = '<table class="table_results">' +
            '<thead><tr>' +
            '<th class="draggable" data-column="City">City<span>Comment</span></th>' +
            '<th class="draggable" data-column="Count"><a href="#">Count<span>1</span></a></th>' +
            '</tr></thead>' +
            '<tbody><tr><td class="data">Nantes</td><td class="data">4</td></tr></tbody>' +
            '</table>';

        window.Messages = {};
        window.makeGrid(document.querySelector('table'), false, false, false, false);
        $(document).trigger(new $.Event('keydown', { code: 'KeyA', ctrlKey: true }));

        const setData = jest.fn();
        const copy = new Event('copy', { cancelable: true });
        Object.defineProperty(copy, 'clipboardData', { value: { setData } });
        document.dispatchEvent(copy);

        expect(setData).toHaveBeenCalledWith('text/plain', 'City\tCount\nNantes\t4');
        expect(copy.defaultPrevented).toBe(true);
    });
});
