/**
 * @mentions: autocomplete + linkification for Tickets3.
 */
(function () {
    'use strict';

    function config() {
        return (typeof window !== 'undefined' && window.Tickets3Config) ? window.Tickets3Config : {};
    }

    function mentionsEnabled() {
        return !!(config().mentions);
    }

    function fetchUsers(query, cb) {
        const cfg = config();
        if (!cfg.actionUrl) return cb([]);
        const body = new FormData();
        body.append('action', 'Tickets3\\Processors\\Web\\User\\Search');
        if (cfg.csrfToken) body.append('csrf_token', cfg.csrfToken);
        body.append('query', query);
        fetch(cfg.actionUrl, { method: 'POST', body: body, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                var users = [];
                if (Array.isArray(data && data.results)) users = data.results;
                else if (Array.isArray(data && data.object)) users = data.object;
                else if (Array.isArray(data && data.object && data.object.results)) users = data.object.results;
                else if (Array.isArray(data && data.data)) users = data.data;
                cb(users);
            })
            .catch(function () { cb([]); });
    }

    /**
     * Returns viewport coordinates of the caret inside a textarea using a
     * mirrored div, so the dropdown appears right under the typed @query
     * instead of at the bottom of a tall editor.
     */
    function caretCoords(textarea, position) {
        const style = window.getComputedStyle(textarea);
        const mirror = document.createElement('div');
        const props = [
            'boxSizing', 'width', 'fontFamily', 'fontSize', 'fontWeight',
            'fontStyle', 'letterSpacing', 'lineHeight', 'textTransform',
            'paddingTop', 'paddingRight', 'paddingBottom', 'paddingLeft',
            'borderTopWidth', 'borderRightWidth', 'borderBottomWidth',
            'borderLeftWidth', 'whiteSpace', 'wordWrap', 'overflowWrap', 'tabSize'
        ];
        props.forEach(function (p) { mirror.style[p] = style[p]; });
        mirror.style.position = 'absolute';
        mirror.style.visibility = 'hidden';
        mirror.style.top = '0';
        mirror.style.left = '-9999px';
        mirror.style.height = 'auto';
        mirror.style.whiteSpace = 'pre-wrap';
        mirror.style.wordWrap = 'break-word';
        mirror.textContent = textarea.value.slice(0, position);
        const marker = document.createElement('span');
        marker.textContent = '.';
        mirror.appendChild(marker);
        document.body.appendChild(mirror);
        const x = marker.offsetLeft - textarea.scrollLeft;
        const y = marker.offsetTop + marker.offsetHeight - textarea.scrollTop;
        mirror.remove();
        return { x: x, y: y };
    }

    function initAutocomplete(textarea) {
        if (!mentionsEnabled() || !textarea) return;
        if (textarea.dataset && textarea.dataset.mentionsInit === '1') return;
        if (textarea.dataset) textarea.dataset.mentionsInit = '1';
        let dropdown = null;
        let currentQuery = '';
        let debounceTimer = null;
        let requestId = 0;
        let lastCaretPos = 0;

        function closeDropdown() {
            if (dropdown) { dropdown.remove(); dropdown = null; }
        }

        function positionDropdown() {
            if (!dropdown) return;
            const rect = textarea.getBoundingClientRect();
            const caret = caretCoords(textarea, lastCaretPos);
            const left = Math.min(rect.left + caret.x, window.innerWidth - dropdown.offsetWidth - 8);
            const top = rect.top + caret.y + 4;
            dropdown.style.left = Math.max(8, left) + 'px';
            // Flip above the caret line if there is not enough space below.
            if (top + dropdown.offsetHeight > window.innerHeight - 8 && rect.top > dropdown.offsetHeight + 8) {
                dropdown.style.top = (rect.top + caret.y - dropdown.offsetHeight - markerLineHeight(textarea)) + 'px';
            } else {
                dropdown.style.top = Math.max(8, top) + 'px';
            }
        }

        function markerLineHeight(el) {
            const lh = parseFloat(window.getComputedStyle(el).lineHeight);
            return isNaN(lh) ? parseFloat(window.getComputedStyle(el).fontSize) || 18 : lh;
        }

        window.addEventListener('scroll', positionDropdown, true);
        window.addEventListener('resize', positionDropdown);
        textarea.addEventListener('input', function () {
            const pos = textarea.selectionStart;
            const text = textarea.value.slice(0, pos);
            const m = text.match(/@([a-zA-Z0-9_]{1,30})$/);
            if (!m) {
                closeDropdown();
                return;
            }
            currentQuery = m[1];
            lastCaretPos = pos;
            const queryAtFetch = currentQuery;
            const posAtFetch = pos;
            const thisRequestId = ++requestId;
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(function () {
                fetchUsers(queryAtFetch, function (users) {
                    if (thisRequestId !== requestId) return;
                    if (queryAtFetch !== currentQuery) return;
                    if (!dropdown) {
                        dropdown = document.createElement('ul');
                        dropdown.className = 'tickets-mentions-dropdown';
                        dropdown.setAttribute('role', 'listbox');
                        dropdown.style.cssText = 'position:fixed;z-index:9999;background:#fff;border:1px solid #ccc;list-style:none;padding:0;margin:0;max-height:200px;overflow:auto;';
                        document.body.appendChild(dropdown);
                    }
                    dropdown.innerHTML = '';
                    users.forEach(function (u) {
                        const li = document.createElement('li');
                        li.setAttribute('role', 'option');
                        li.textContent = u.username + (u.fullname ? ' (' + u.fullname + ')' : '');
                        li.style.cssText = 'padding:4px 8px;cursor:pointer;';
                        li.addEventListener('click', function (e) {
                            e.preventDefault();
                            const before = textarea.value.slice(0, posAtFetch - queryAtFetch.length - 1);
                            const after = textarea.value.slice(posAtFetch);
                            textarea.value = before + '@' + u.username + ' ' + after;
                            textarea.selectionStart = textarea.selectionEnd = before.length + u.username.length + 2;
                            closeDropdown();
                            textarea.focus();
                        });
                        dropdown.appendChild(li);
                    });
                    if (!users.length) { closeDropdown(); return; }
                    positionDropdown();
                });
            }, 200);
        });
        textarea.addEventListener('keydown', function (e) {
            if (!dropdown) return;
            const items = Array.prototype.slice.call(dropdown.querySelectorAll('li'));
            if (!items.length) return;
            if (e.key === 'Escape') { closeDropdown(); e.preventDefault(); return; }
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                let idx = items.indexOf(dropdown.querySelector('li.is-active'));
                if (e.key === 'ArrowDown') idx = (idx + 1) % items.length;
                else idx = (idx - 1 + items.length) % items.length;
                items.forEach(function (li) {
                    li.classList.remove('is-active');
                    li.removeAttribute('aria-selected');
                    li.style.background = '';
                });
                items[idx].classList.add('is-active');
                items[idx].setAttribute('aria-selected', 'true');
                items[idx].style.background = '#eee';
            }
            if (e.key === 'Enter') {
                const active = dropdown.querySelector('li.is-active') || items[0];
                if (active) { active.click(); e.preventDefault(); }
            }
        });
        textarea.addEventListener('blur', function () {
            setTimeout(closeDropdown, 200);
        });
    }

    function linkify(root) {
        if (!mentionsEnabled() || !root) return;
        if (root.dataset && root.dataset.mentionsLinked === '1') return;
        if (root.dataset) root.dataset.mentionsLinked = '1';
        const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, null, false);
        const nodes = [];
        let n;
        while (n = walker.nextNode()) nodes.push(n);
        nodes.forEach(function (textNode) {
            if (textNode.parentNode && textNode.parentNode.closest && textNode.parentNode.closest('.tickets-mention')) {
                return;
            }
            const text = textNode.nodeValue;
            if (!/(?<![a-zA-Z0-9_])@[a-zA-Z0-9_]{1,30}/.test(text)) return;
            const frag = document.createDocumentFragment();
            let last = 0;
            let hasMatch = false;
            const re = /(?<![a-zA-Z0-9_])@([a-zA-Z0-9_]{1,30})/g;
            let m;
            while ((m = re.exec(text)) !== null) {
                hasMatch = true;
                if (m.index > last) frag.appendChild(document.createTextNode(text.slice(last, m.index)));
                const a = document.createElement('span');
                a.className = 'tickets-mention';
                a.textContent = '@' + m[1];
                a.dataset.username = m[1];
                frag.appendChild(a);
                last = re.lastIndex;
            }
            if (!hasMatch) return;
            if (last < text.length) frag.appendChild(document.createTextNode(text.slice(last)));
            if (frag.childNodes.length && textNode.parentNode) textNode.parentNode.replaceChild(frag, textNode);
        });
    }

    if (typeof Tickets3 !== 'undefined') {
        Tickets3.mentions = { initAutocomplete: initAutocomplete, linkify: linkify };
    }

    document.addEventListener('DOMContentLoaded', function () {
        if (!mentionsEnabled()) return;
        document.querySelectorAll('[data-comment-editor],[data-ticket-editor]').forEach(initAutocomplete);
        document.querySelectorAll('[data-comments-list],[data-ticket-content]').forEach(linkify);
    });
})();
