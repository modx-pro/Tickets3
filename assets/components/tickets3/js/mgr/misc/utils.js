Tickets3.utils.formatDate = function (string) {
    if (string && string != '0000-00-00 00:00:00' && string != '-1-11-30 00:00:00' && string != 0) {
        const date = /^[0-9]+$/.test(string)
            ? new Date(string * 1000)
            : new Date(string.replace(/(\d+)-(\d+)-(\d+)/, '$2/$3/$1'));

        return date.strftime(MODx.config['tickets3.date_format']);
    }
    else {
        return '&nbsp;';
    }
};

Tickets3.utils.userLink = function (value, id) {
    if (!value) {
        return '';
    }
    const text = Ext.util.Format.htmlEncode(String(value));
    const uid = parseInt(id, 10);
    if (!uid) {
        return text;
    }
    const url = 'index.php?a=security/user/update&id=' + uid;

    return '<a href="' + url + '" target="_blank" class="tickets3-link">' + text + '</a>';
};

Tickets3.utils.ticketLink = function (value, id, blank) {
    if (!value) {
        return '';
    }
    const text = Ext.util.Format.htmlEncode(String(value));
    const rid = parseInt(id, 10);
    if (!rid) {
        return text;
    }
    const url = 'index.php?a=resource/update&id=' + rid;

    return blank
        ? '<a href="' + url + '" class="tickets3-link" target="_blank">' + text + '</a>'
        : '<a href="' + url + '" class="tickets3-link">' + text + '</a>';
};

Tickets3.utils.getMenu = function (actions, grid, selected) {
    const menu = [];
    let cls, icon, title, action;

    let has_delete = false;
    for (const i in actions) {
        if (!actions.hasOwnProperty(i)) {
            continue;
        }

        const a = actions[i];
        if (!a['menu']) {
            if (a == '-') {
                menu.push('-');
            }
            continue;
        }
        else if (menu.length > 0 && !has_delete && (/^remove/i.test(a['action']) || /^delete/i.test(a['action']))) {
            menu.push('-');
            has_delete = true;
        }

        if (selected.length > 1) {
            if (!a['multiple']) {
                continue;
            }
            else if (typeof(a['multiple']) == 'string') {
                a['title'] = a['multiple'];
            }
        }

        cls = a['cls'] ? a['cls'] : '';
        icon = a['icon'] ? a['icon'] : '';
        title = a['title'] ? a['title'] : '';
        action = a['action'] ? grid[a['action']] : '';

        menu.push({
            handler: action,
            text: String.format(
                '<span class="{0}"><i class="x-menu-item-icon {1}"></i>{2}</span>',
                cls, icon, Ext.util.Format.htmlEncode(title)
            ),
        });
    }

    return menu;
};


Tickets3.utils.renderActions = function (value, props, row) {
    const res = [];
    let cls, icon, title, action, item;
    for (const i in row.data.actions) {
        if (!row.data.actions.hasOwnProperty(i)) {
            continue;
        }
        const a = row.data.actions[i];
        if (!a['button']) {
            continue;
        }

        cls = a['cls'] ? a['cls'] : '';
        icon = a['icon'] ? a['icon'] : '';
        action = a['action'] ? a['action'] : '';
        title = a['title'] ? a['title'] : '';

        //noinspection HtmlUnknownAttribute
        item = String.format(
            '<li class="{0}"><button class="btn btn-default {1}" action="{2}" title="{3}"></button></li>',
            cls, icon, action, Ext.util.Format.htmlEncode(title)
        );

        res.push(item);
    }

    return String.format(
        '<ul class="tickets3-row-actions">{0}</ul>',
        res.join('')
    );
};