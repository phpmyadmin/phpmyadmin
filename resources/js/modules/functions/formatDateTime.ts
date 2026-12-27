/**
 * Formats timestamp for display
 *
 * @param {Date} date
 * @param {boolean} seconds
 * @return {string}
 */
export default function formatDateTime (date, seconds = false) {
    const result = [
        String(date.getFullYear()).padStart(4, '0'),
        String(date.getMonth() + 1).padStart(2, '0'),
        String(date.getDate()).padStart(2, '0'),
    ].join('-');
    const time = [
        String(date.getHours()).padStart(2, '0'),
        String(date.getMinutes()).padStart(2, '0'),
    ];
    if (seconds) {
        time.push(String(date.getSeconds()).padStart(2, '0'));
    }

    return result + ' ' + time.join(':');
}
