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

    describe('Testing ajaxShowMessage and session expiry handling (#17405)', () => {
        afterEach(() => {
            jest.restoreAllMocks();
            document.body.innerHTML = '';
        });

        test.each([
            '',
            '   ',
            '\n\t ',
        ])('ajaxShowMessage ignores empty or whitespace-only message %p', (emptyMessage) => {
            document.body.innerHTML = '<div id="page_content"></div>';
            expect(Functions.ajaxShowMessage(emptyMessage, false)).toBe(true);
            expect($('span.ajax_notification').length).toBe(0);
        });

        test('handleRedirectAndReload appends session_expired=1 only once and reloads', () => {
            CommonParams.set('arg_separator', '&');
            const originalLocation = window.location;
            const reloadMock = jest.fn();
            delete window.location;
            window.location = {
                href: 'http://localhost/index.php?route=/sql&db=test',
                reload: reloadMock,
            };

            try {
                Functions.handleRedirectAndReload({ 'redirect_flag': '1' });
                expect(window.location.href).toBe('http://localhost/index.php?route=/sql&db=test&session_expired=1');
                expect(reloadMock).toHaveBeenCalledTimes(1);

                Functions.handleRedirectAndReload({ 'redirect_flag': '1' });
                expect(window.location.href).toBe('http://localhost/index.php?route=/sql&db=test&session_expired=1');
                expect(reloadMock).toHaveBeenCalledTimes(2);
            } finally {
                window.location = originalLocation;
            }
        });

        test('global ajaxSuccess handler redirects on failed AJAX responses', () => {
            global.Functions = Functions;
            require('phpmyadmin/ajax');

            const handleSpy = jest.spyOn(Functions, 'handleRedirectAndReload').mockImplementation(() => {});

            $(document).trigger('ajaxSuccess', [{}, {}, { success: true, 'redirect_flag': '1' }]);
            expect(handleSpy).not.toHaveBeenCalled();

            $(document).trigger('ajaxSuccess', [{}, {}, null]);
            expect(handleSpy).not.toHaveBeenCalled();

            const expiredPayload = { success: false, 'redirect_flag': '1' };
            $(document).trigger('ajaxSuccess', [{}, {}, expiredPayload]);
            expect(handleSpy).toHaveBeenCalledTimes(1);
            expect(handleSpy).toHaveBeenCalledWith(expiredPayload);
        });
    });
});
