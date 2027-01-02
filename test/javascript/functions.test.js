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

    describe('Testing undefined AJAX response handling (#18312)', () => {
        beforeEach(() => {
            global.Messages = {
                strErrorProcessingRequest: 'Error in processing request'
            };
        });

        afterEach(() => {
            jest.restoreAllMocks();
            document.body.innerHTML = '';
            delete global.Messages;
        });

        test('handleRedirectAndReload safely ignores undefined and null data', () => {
            expect(() => Functions.handleRedirectAndReload(undefined)).not.toThrow();
            expect(() => Functions.handleRedirectAndReload(null)).not.toThrow();
        });

        test('createViewModal falls back to strErrorProcessingRequest when data is undefined', () => {
            document.body.innerHTML = '<a href="index.php?route=/view/create" class="create_view ajax">Create view</a>';
            $.fn.getPostData = jest.fn().mockReturnValue('');
            jest.spyOn(Functions, 'ajaxShowMessage').mockImplementation(() => $());
            jest.spyOn($, 'post').mockImplementation((_url, _params, callback) => {
                callback(undefined);
            });

            expect(() => Functions.createViewModal($('a.create_view.ajax'))).not.toThrow();
            expect(Functions.ajaxShowMessage).toHaveBeenLastCalledWith('Error in processing request');
        });
    });
});
