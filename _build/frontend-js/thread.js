/**
 * CSS selector for the comments thread containing an element.
 * @param {Element} element
 * @returns {string} `#thread-id` or an empty string
 */
Tickets.threadId = function (element) {
    if (typeof element === 'string') {
        element = document.querySelector(element);
    }
    const holder = element && element.closest ? element.closest('[data-thread]') : null;
    const id = holder ? holder.id : '';
    if (!id) {
        return '';
    }
    return '#' + String(id).replace(/^#/, '');
};
