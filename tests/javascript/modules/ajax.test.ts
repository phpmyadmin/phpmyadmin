/* eslint-env node, jest */

import { AJAX } from '../../../resources/js/modules/ajax.ts';
import { ajaxShowMessage } from '../../../resources/js/modules/ajax-message.ts';

jest.mock('../../../resources/js/modules/ajax-message.ts', () => ({
    ajaxShowMessage: jest.fn(),
    ajaxRemoveMessage: jest.fn(),
}));

describe('AJAX.getFatalErrorHandler', () => {
    beforeEach(() => {
        window.Messages = {
            strErrorCode: 'Error code: %s',
            strErrorText: 'Error text: %s',
            strErrorConnection: 'It seems that the connection to server has been lost.',
            strErrorProcessingRequest: 'Error in processing request',
        };

        AJAX.active = true;
        AJAX.xhr = {} as JQuery.jqXHR;
    });

    afterEach(() => {
        jest.clearAllMocks();
    });

    test.each([
        undefined,
        null,
        'non-object',
        {},
        { isErrorResponse: false },
    ])('falls back to generic error message when responseJSON is %p', (responseJSON) => {
        const handler = AJAX.getFatalErrorHandler();
        const request = {
            status: 500,
            statusText: 'Internal Server Error',
            state: () => 'rejected',
            responseJSON,
        } as unknown as JQuery.jqXHR;

        expect(() => handler({} as JQuery.Event, request, { url: 'index.php?route=/sql' })).not.toThrow();
        expect(ajaxShowMessage).toHaveBeenCalledTimes(1);
        expect(ajaxShowMessage).toHaveBeenCalledWith(
            expect.stringContaining('Error in processing request'),
            false,
            'error',
        );

        expect(AJAX.active).toBe(false);
        expect(AJAX.xhr).toBeNull();
    });

    test('falls back to generic error message when request has no responseJSON property', () => {
        const handler = AJAX.getFatalErrorHandler();
        const request = {
            status: 500,
            statusText: 'Internal Server Error',
            state: () => 'rejected',
        } as unknown as JQuery.jqXHR;

        expect(() => handler({} as JQuery.Event, request, { url: 'index.php?route=/sql' })).not.toThrow();
        expect(ajaxShowMessage).toHaveBeenCalledTimes(1);
        expect(ajaxShowMessage).toHaveBeenCalledWith(
            expect.stringContaining('Error in processing request'),
            false,
            'error',
        );

        expect(AJAX.active).toBe(false);
        expect(AJAX.xhr).toBeNull();
    });

    test('displays escaped error message when responseJSON has isErrorResponse', () => {
        const handler = AJAX.getFatalErrorHandler();
        const request = {
            status: 500,
            statusText: 'Internal Server Error',
            state: () => 'rejected',
            responseJSON: {
                isErrorResponse: true,
                error: '<b>Server failure</b>',
            },
        } as unknown as JQuery.jqXHR;

        handler({} as JQuery.Event, request, { url: 'index.php?route=/sql' });

        expect(ajaxShowMessage).toHaveBeenCalledTimes(1);
        expect(ajaxShowMessage).toHaveBeenCalledWith(
            '&lt;b&gt;Server failure&lt;/b&gt;',
            false,
            'error',
        );

        expect(AJAX.active).toBe(false);
        expect(AJAX.xhr).toBeNull();
    });
});
