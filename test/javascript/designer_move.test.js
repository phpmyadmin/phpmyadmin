/* eslint-env node, jest */

const DesignerMove = require('phpmyadmin/designer/move');

describe('DesignerMove.updateSideMenuHeight (#20158)', () => {
    let originalInnerHeight;

    beforeEach(() => {
        originalInnerHeight = window.innerHeight;
        document.body.innerHTML = [
            '<div id="page_content">',
            '  <div class="designer_header side-menu" id="side_menu"></div>',
            '</div>',
            '<div id="pma_console_container"></div>',
        ].join('');

        Object.defineProperty(window, 'innerHeight', {
            writable: true,
            configurable: true,
            value: 500,
        });
        Object.defineProperty(document, 'fullscreenElement', {
            writable: true,
            configurable: true,
            value: null,
        });
    });

    afterEach(() => {
        Object.defineProperty(window, 'innerHeight', {
            writable: true,
            configurable: true,
            value: originalInnerHeight,
        });
        Object.defineProperty(document, 'fullscreenElement', {
            writable: true,
            configurable: true,
            value: null,
        });
        $(window).off('resize.designerSideMenu');
        document.body.innerHTML = '';
    });

    test('sets maxHeight based on viewport height, menu top offset, and console bar height', () => {
        const sideMenu = document.getElementById('side_menu');
        const consoleBar = document.getElementById('pma_console_container');

        sideMenu.getBoundingClientRect = () => ({ top: 125, height: 570 });
        consoleBar.getBoundingClientRect = () => ({ height: 25 });

        DesignerMove.updateSideMenuHeight();

        expect(sideMenu.style.maxHeight).toBe('350px');
    });

    test('updates maxHeight when viewport is resized smaller', () => {
        const sideMenu = document.getElementById('side_menu');
        const consoleBar = document.getElementById('pma_console_container');

        sideMenu.getBoundingClientRect = () => ({ top: 125, height: 570 });
        consoleBar.getBoundingClientRect = () => ({ height: 25 });

        $(window).on('resize.designerSideMenu', DesignerMove.updateSideMenuHeight);

        window.innerHeight = 320;
        $(window).trigger('resize');

        expect(sideMenu.style.maxHeight).toBe('170px');
    });

    test('ignores console bar height when in fullscreen mode', () => {
        const sideMenu = document.getElementById('side_menu');
        const consoleBar = document.getElementById('pma_console_container');

        sideMenu.getBoundingClientRect = () => ({ top: 40, height: 570 });
        consoleBar.getBoundingClientRect = () => ({ height: 25 });
        Object.defineProperty(document, 'fullscreenElement', {
            writable: true,
            configurable: true,
            value: document.getElementById('page_content'),
        });

        DesignerMove.updateSideMenuHeight();

        expect(sideMenu.style.maxHeight).toBe('460px');
    });

    test('does nothing when side_menu element is missing', () => {
        document.body.innerHTML = '';

        expect(() => DesignerMove.updateSideMenuHeight()).not.toThrow();
    });
});
