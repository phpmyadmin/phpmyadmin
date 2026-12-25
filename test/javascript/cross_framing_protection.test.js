/* eslint-env node, jest */

describe('cross_framing_protection', () => {
    let selfSpy;
    let topSpy;

    afterEach(() => {
        if (selfSpy) {
            selfSpy.mockRestore();
            selfSpy = null;
        }
        if (topSpy) {
            topSpy.mockRestore();
            topSpy = null;
        }
        document.head.innerHTML = '';
        document.body.innerHTML = '';
        jest.resetModules();
    });

    test('removes #cfs-style when running in top-level window', () => {
        document.head.innerHTML = '<style id="cfs-style">html{display: none;}</style>';

        require('phpmyadmin/cross_framing_protection');

        expect(document.getElementById('cfs-style')).toBeNull();
    });

    test('does not bust top frame when running inside same-origin import_upload_iframe', () => {
        document.head.innerHTML = '<style id="cfs-style">html{display: none;}</style>';
        const topMock = { location: 'https://pma.example/index.php?route=/database/import&db=test' };
        const iframe = document.createElement('iframe');
        iframe.id = 'import_upload_iframe';
        iframe.name = 'import_upload_iframe';
        const selfMock = {
            parent: topMock,
            frameElement: iframe,
            name: 'import_upload_iframe',
            location: 'https://pma.example/index.php?route=/import',
        };

        selfSpy = jest.spyOn(window, 'self', 'get').mockReturnValue(selfMock);
        topSpy = jest.spyOn(window, 'top', 'get').mockReturnValue(topMock);

        require('phpmyadmin/cross_framing_protection');

        expect(topMock.location).toBe('https://pma.example/index.php?route=/database/import&db=test');
    });

    test('busts top frame when cross-origin parent spoofs window.name as import_upload_iframe', () => {
        const topMock = { location: 'https://attacker.example/clickjack.html' };
        const selfMock = {
            parent: topMock,
            frameElement: null,
            name: 'import_upload_iframe',
            location: 'https://pma.example/index.php?route=/import',
        };

        selfSpy = jest.spyOn(window, 'self', 'get').mockReturnValue(selfMock);
        topSpy = jest.spyOn(window, 'top', 'get').mockReturnValue(topMock);

        require('phpmyadmin/cross_framing_protection');

        expect(topMock.location).toBe('https://pma.example/index.php?route=/import');
    });

    test('busts top frame for unrelated same-origin iframes or nested frames', () => {
        const topMock = { location: 'https://pma.example/other.html' };
        const otherIframe = document.createElement('iframe');
        otherIframe.id = 'other_iframe';
        otherIframe.name = 'other_iframe';
        const selfMock = {
            parent: topMock,
            frameElement: otherIframe,
            name: 'other_iframe',
            location: 'https://pma.example/index.php',
        };

        selfSpy = jest.spyOn(window, 'self', 'get').mockReturnValue(selfMock);
        topSpy = jest.spyOn(window, 'top', 'get').mockReturnValue(topMock);

        require('phpmyadmin/cross_framing_protection');

        expect(topMock.location).toBe('https://pma.example/index.php');
    });

    test('busts top frame when frameElement getter throws a cross-origin SecurityError', () => {
        const topMock = { location: 'https://attacker.example/outer.html' };
        const selfMock = {
            parent: topMock,
            name: 'import_upload_iframe',
            location: 'https://pma.example/index.php?route=/import',
        };
        Object.defineProperty(selfMock, 'frameElement', {
            get: function () {
                throw new Error('SecurityError');
            },
        });

        selfSpy = jest.spyOn(window, 'self', 'get').mockReturnValue(selfMock);
        topSpy = jest.spyOn(window, 'top', 'get').mockReturnValue(topMock);

        require('phpmyadmin/cross_framing_protection');

        expect(topMock.location).toBe('https://pma.example/index.php?route=/import');
    });
});
