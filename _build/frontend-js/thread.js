/**
 * CSS selector for the comments thread containing an element.
 * @param {Element|string} element
 * @returns {string} selector for the thread holder, or an empty string
 */
Tickets3.threadId = function (element) {
    if (typeof element === 'string') {
        element = document.querySelector(element);
    }
    const holder = element && element.closest ? element.closest('[data-thread]') : null;
    const id = holder ? holder.id : '';
    if (!id) {
        return '';
    }
    const raw = String(id).replace(/^#/, '');
    // A numeric thread name becomes id "9004". "#9004" is not a valid
    // CSS selector, so reply, edit and live insert throw in querySelector.
    if (window.CSS && typeof CSS.escape === 'function') {
        return '#' + CSS.escape(raw);
    }
    return '[id="' + raw.replace(/\\/g, '\\\\').replace(/"/g, '\\"') + '"]';
};
