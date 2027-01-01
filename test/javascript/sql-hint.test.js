/* eslint-env node, jest */

const CodeMirror = require('@vendor/codemirror/lib/codemirror');
require('@vendor/codemirror/addon/hint/sql-hint');
require('@vendor/codemirror/addon/hint/show-hint');

describe('SQL autocomplete', () => {
    beforeAll(() => {
        // jsdom does not implement the layout measurements used by CodeMirror.
        Range.prototype.getBoundingClientRect = () => ({ left: 0, right: 0, top: 0, bottom: 0 });
        Range.prototype.getClientRects = () => [];
    });

    afterEach(() => {
        document.body.innerHTML = '';
    });

    test.each([
        ['SELECT `Art', 'SELECT `Article Nr.`'],
        ['SELECT `articles`.`Art', 'SELECT `articles`.`Article Nr.`'],
    ])('completes %s with the dot inside the column quotes', (prefix, expected) => {
        const suffix = ' FROM articles';
        const column = { text: 'Article Nr.', displayText: 'Article Nr. | int', columnName: 'Article Nr.', columnHint: 'int' };
        const editor = new CodeMirror(document.body, {
            value: prefix + suffix,
            mode: 'text/x-mysql',
            hintOptions: {
                tables: [{ text: 'articles', columns: [column] }],
                defaultTable: 'articles',
                completeSingle: false,
                completeOnSingleClick: true
            }
        });
        editor.setCursor(0, prefix.length);

        CodeMirror.commands.autocomplete(editor);
        const hint = Array.from(document.querySelectorAll('.CodeMirror-hint'))
            .find(item => item.textContent === column.displayText);
        expect(hint).toBeDefined();
        hint.click();

        expect(editor.getValue()).toBe(expected + suffix);
    });
});
