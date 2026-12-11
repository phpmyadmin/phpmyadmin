/**
 * Conditionally included if framing is not allowed
 */
(function () {
    if (self === top) {
        var styleElement = document.getElementById('cfs-style');
        // check if styleElement has already been removed
        // to avoid frequently reported js error
        if (typeof(styleElement) !== 'undefined' && styleElement !== null) {
            styleElement.parentNode.removeChild(styleElement);
        }
        return;
    }

    try {
        if (
            self.parent === top &&
            self.frameElement !== null &&
            self.frameElement.tagName === 'IFRAME' &&
            self.frameElement.id === 'import_upload_iframe' &&
            self.name === 'import_upload_iframe'
        ) {
            return;
        }
    } catch (e) {
        // Cross-origin frame access error; fall through to frame busting.
    }

    top.location = self.location;
}());
