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

    describe('Testing createViewModal', function () {
        let modalMock;
        let postMock;

        beforeEach(() => {
            document.body.innerHTML =
                '<a href="index.php?route=/view/create" class="create_view ajax">Create view</a>' +
                '<div class="result_query"></div>' +
                '<div class="modal fade" id="createViewModal">' +
                '  <div class="modal-body"></div>' +
                '  <button type="button" id="createViewModalGoButton">Go</button>' +
                '</div>';

            CommonParams.set('arg_separator', '&');
            global.Navigation = { reload: jest.fn() };
            jest.spyOn(Functions, 'ajaxShowMessage').mockImplementation(() => null);
            jest.spyOn(Functions, 'ajaxRemoveMessage').mockImplementation(() => undefined);

            $.fn.getPostData = jest.fn().mockReturnValue('');
            modalMock = jest.fn(function (action) {
                if (action === 'hide') {
                    this.trigger('hidden.bs.modal');
                }
                return this;
            });
            $.fn.modal = modalMock;

            postMock = jest.fn((url, _data, callback) => {
                if (url === 'index.php?route=/view/create') {
                    callback({
                        success: true,
                        message: '<form><input type="text" name="view[name]" value="v1"><textarea name="view[as]"></textarea></form>',
                    });
                }
            });
            $.post = postMock;
        });

        afterEach(() => {
            jest.restoreAllMocks();
            delete global.Navigation;
            document.body.innerHTML = '';
        });

        test('sends only one create request per submission across consecutive modal openings', () => {
            const $link = $('a.create_view.ajax');

            Functions.createViewModal($link);
            $('#createViewModalGoButton').trigger('click');

            Functions.createViewModal($link);
            $('#createViewModalGoButton').trigger('click');

            const createCalls = postMock.mock.calls.filter(
                (call) => call[0] === 'index.php?route=/view/create' && typeof call[1] === 'string' && ! call[1].includes('ajax_dialog=1')
            );
            expect(createCalls).toHaveLength(2);
        });

        test('unbinds go button click handler when modal is hidden', () => {
            const $link = $('a.create_view.ajax');

            Functions.createViewModal($link);
            $('#createViewModal').trigger('hidden.bs.modal');

            postMock.mockClear();
            $('#createViewModalGoButton').trigger('click');

            expect(postMock).not.toHaveBeenCalled();
        });

        test('allows retrying submission after a validation error while modal stays open', () => {
            let submitAttempts = 0;
            postMock.mockImplementation((url, data, callback) => {
                if (typeof data === 'string' && data.includes('ajax_dialog=1')) {
                    callback({
                        success: true,
                        message: '<form><input type="text" name="view[name]" value=""><textarea name="view[as]"></textarea></form>',
                    });
                    return;
                }

                submitAttempts += 1;
                if (submitAttempts === 1) {
                    callback({ success: false, error: 'Invalid view name' });
                } else {
                    callback({ success: true, message: 'View created' });
                }
            });

            const $link = $('a.create_view.ajax');
            Functions.createViewModal($link);

            $('#createViewModalGoButton').trigger('click');
            $('#createViewModalGoButton').trigger('click');

            expect(submitAttempts).toBe(2);
            expect(modalMock).toHaveBeenCalledWith('hide');
        });
    });
});
