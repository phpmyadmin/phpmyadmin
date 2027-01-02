/* eslint-env node, jest */

const Functions = require('phpmyadmin/functions');

describe('Functions', () => {
    describe('Testing stringifyJSON', function () {
        test('Should return the stringified JSON input', () => {
            const stringifiedJSON = Functions.stringifyJSON('{ "lang": "php"}', null, 4);
            expect(stringifiedJSON).toEqual('{\n    "lang": "php"\n}');
        });

        test('Should return the input as it is', () => {
            const stringifiedJSON = Functions.stringifyJSON('{ "name": "notvalid}');
            expect(stringifiedJSON).toEqual('{ "name": "notvalid}');
        });
    });

    describe('Testing view edit CodeMirror initialization (#18343)', function () {
        let fromTextAreaMock;

        beforeEach(() => {
            CommonParams.set('arg_separator', '&');
            jest.spyOn(Functions, 'ajaxShowMessage').mockImplementation(() => null);
            jest.spyOn(Functions, 'ajaxRemoveMessage').mockImplementation(() => undefined);

            fromTextAreaMock = jest.fn(() => ({
                getWrapperElement: () => document.createElement('div'),
                on: jest.fn(),
                isClean: () => true,
            }));
            global.CodeMirror = { fromTextArea: fromTextAreaMock };
            global.Cookies = { defaults: {} };
            $.fn.resizable = jest.fn(function () {
                return this;
            });
        });

        afterEach(() => {
            jest.restoreAllMocks();
            delete global.CodeMirror;
            delete global.Cookies;
            document.body.innerHTML = '';
        });

        test('attaches CodeMirror to #page_content textarea even if modal textarea exists earlier in DOM', () => {
            document.body.innerHTML =
                '<div id="pma_navigation">' +
                '  <div class="modal fade" id="createViewModal">' +
                '    <div class="modal-body"><textarea name="view[as]" id="view_as">modal query</textarea></div>' +
                '  </div>' +
                '</div>' +
                '<div id="page_content">' +
                '  <form><textarea name="view[as]" id="view_as">SELECT 1</textarea></form>' +
                '</div>';

            AJAX.fireOnload('functions.js');

            expect(fromTextAreaMock).toHaveBeenCalledTimes(1);
            const pageTextarea = document.querySelector('#page_content textarea[name="view[as]"]');
            expect(fromTextAreaMock.mock.calls[0][0]).toBe(pageTextarea);
        });

        test('closing createViewModal empties modal body so stale view[as] textarea is removed', () => {
            document.body.innerHTML =
                '<a href="index.php?route=/view/create" class="create_view ajax">New</a>' +
                '<div id="pma_navigation">' +
                '  <div class="modal fade" id="createViewModal">' +
                '    <div class="modal-body"></div>' +
                '    <button type="button" id="createViewModalGoButton">Go</button>' +
                '  </div>' +
                '</div>';

            $.fn.getPostData = jest.fn().mockReturnValue('');
            $.fn.modal = jest.fn(function () {
                return this;
            });
            $.post = jest.fn((_url, _params, callback) => {
                callback({
                    success: true,
                    message: '<form><textarea name="view[as]" id="view_as"></textarea></form>',
                });
            });

            Functions.createViewModal($('a.create_view.ajax'));
            expect($('#createViewModal textarea[name="view[as]"]')).toHaveLength(1);

            $('#createViewModal').trigger('hidden.bs.modal');
            expect($('#createViewModal textarea[name="view[as]"]')).toHaveLength(0);
        });
    });
});
