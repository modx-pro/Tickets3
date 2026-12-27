Tickets3.window.CreateComment = function (config) {
    config = config || {};

    // Merge RTE listeners into any caller-provided ones (the
    // grids pass a success listener; applyIf would not merge).
    config.listeners = Ext.applyIf(config.listeners || {}, {
        show: function () {
            if (MODx.config && MODx.config.use_editor && MODx.loadRTE) {
                try {
                    MODx.loadRTE('tickets3-comment-text');
                } catch (e) {}
            }
        },
        beforehide: function () {
            if (MODx.unloadRTE) {
                try {
                    MODx.unloadRTE('tickets3-comment-text');
                } catch (e) {}
            }
        },
    });
    Ext.applyIf(config, {
        title: _('ticket_comment_create'),
        url: Tickets3.config.connector_url,
        action: 'Tickets3\\Processors\\Mgr\\Comment\\Create',
        fields: this.getFields(config),
        keys: this.getKeys(config),
        width: 700,
        height: 550,
        layout: 'anchor',
        autoHeight: false,
        cls: 'tickets3-window tickets3',
    });
    Tickets3.window.CreateComment.superclass.constructor.call(this, config);
};
Ext.extend(Tickets3.window.CreateComment, MODx.Window, {

    getKeys: function () {
        return [{
            key: Ext.EventObject.ENTER,
            shift: true,
            fn: this.submit,
            scope: this
        }];
    },

    getFields: function (config) {
        const is_reply = config.record.reply_to != undefined;
        return [{
            xtype: 'hidden',
            name: 'thread',
        }, {
            xtype: 'hidden',
            name: 'parent',
        }, {
            xtype: 'textarea',
            fieldLabel: _('comment'),
            name: 'text',
            id: 'tickets3-comment-text',
            cls: 'richtext',
            height: 120,
            anchor: is_reply
                ? '99% -140'
                : '99%',
        }, {
            xtype: is_reply
                ? 'textarea'
                : 'hidden',
            fieldLabel: _('ticket_comment_reply_to'),
            name: 'reply_to',
            height: 100,
            disabled: true,
            cls: 'reply_to',
            anchor: '99%'
        }];
    },
});
Ext.reg('tickets3-window-comment-create', Tickets3.window.CreateComment);


Tickets3.window.UpdateComment = function (config) {
    config = config || {};

    Ext.applyIf(config, {
        title: _('ticket_comment_update'),
        action: 'Tickets3\\Processors\\Mgr\\Comment\\Update',
        height: 620,
        autoScroll: true
    });
    Tickets3.window.UpdateComment.superclass.constructor.call(this, config);
};
Ext.extend(Tickets3.window.UpdateComment, Tickets3.window.CreateComment, {

    getFields: function (config) {
        return [{
            xtype: 'hidden',
            name: 'id',
        }, {
            xtype: 'textarea',
            fieldLabel: _('comment'),
            name: 'text',
            id: 'tickets3-comment-text',
            cls: 'richtext',
            height: 120,
            anchor: '99%'
        }, {
            items: [{
                layout: 'form',
                cls: 'modx-panel',
                items: [{
                    layout: 'column',
                    border: false,
                    items: [{
                        columnWidth: .5,
                        border: false,
                        layout: 'form',
                        items: this.getLeftFields(config),
                    }, {
                        columnWidth: .5,
                        border: false,
                        layout: 'form',
                        cls: 'right-column',
                        items: this.getRightFields(config),
                    }]
                }, {
                    xtype: 'fieldset',
                    title: _('ticket_comment_extra_fields'),
                    autoHeight: true,
                    hidden: this.getPropertiesFields(config).length === 0,
                    items: this.getPropertiesFields(config)
                }]
            }]
        }];
    },

    /**
     * Builds editable controls for additional comment fields declared in
     * the snippet/system settings and stored in comment.properties.
     */
    getPropertiesFields: function (config) {
        const raw = config.record && config.record.fields;
        if (!raw) {
            return [];
        }
        let fields;
        try {
            fields = typeof raw === 'string' ? JSON.parse(raw) : raw;
        } catch (e) {
            return [];
        }
        if (!Array.isArray(fields)) {
            return [];
        }
        const values = (config.record && config.record.properties) || {};
        const items = [];
        fields.forEach(function (field) {
            if (!field || !field.name) {
                return;
            }
            const name = String(field.name);
            const value = values[name];
            const base = {
                fieldLabel: field.label || name,
                name: 'properties[' + name + ']',
                anchor: '100%',
                allowBlank: !field.required
            };
            if (field.type === 'checkbox') {
                items.push(Ext.apply({
                    xtype: 'xcheckbox',
                    boxLabel: field.label || name,
                    hideLabel: true,
                    checked: value === true || value === 1 || value === '1',
                    inputValue: 1
                }, base));
            } else if (field.type === 'textarea') {
                items.push(Ext.apply({
                    xtype: 'textarea',
                    value: value == null ? '' : String(value)
                }, base));
            } else if (field.type === 'number' || field.type === 'rating') {
                items.push(Ext.apply({
                    xtype: 'numberfield',
                    minValue: field.min !== undefined ? Number(field.min) : undefined,
                    maxValue: field.max !== undefined ? Number(field.max) : undefined,
                    value: value == null ? '' : Number(value)
                }, base));
            } else {
                items.push(Ext.apply({
                    xtype: 'textfield',
                    value: value == null ? '' : String(value)
                }, base));
            }
        });
        return items;
    },

    getLeftFields: function (config) {
        return [{
            xtype: 'textfield',
            fieldLabel: _('ticket_comment_name'),
            name: 'name',
            anchor: '99%',
            disabled: config.record.createdby != 0
        }, {
            xtype: 'numberfield',
            fieldLabel: _('ticket_comment_parent'),
            name: 'parent',
            anchor: '75%'
        }, {
            xtype: 'tickets3-combo-thread',
            fieldLabel: _('ticket_thread'),
            name: 'thread',
            anchor: '75%'
        }];
    },

    getRightFields: function (config) {
        return [{
            xtype: 'textfield',
            fieldLabel: _('ticket_comment_email'),
            name: 'email',
            anchor: '99%',
            disabled: config.record.createdby != 0
        }, {
            layout: 'column',
            border: false,
            items: [{
                columnWidth: .5,
                border: false,
                layout: 'form',
                items: [{
                    xtype: 'displayfield',
                    fieldLabel: _('ticket_comment_createdon'),
                    name: 'createdon',
                    anchor: '99%',
                }, {
                    xtype: 'displayfield',
                    fieldLabel: 'IP',
                    name: 'ip',
                    anchor: '99%',
                }]
            }, {
                columnWidth: .5,
                border: false,
                layout: 'form',
                cls: 'right-column',
                items: [{
                    xtype: 'displayfield',
                    fieldLabel: _('ticket_comment_editedon'),
                    name: 'editedon',
                    anchor: '99%',
                }, {
                    xtype: 'displayfield',
                    fieldLabel: _('ticket_comment_deletedon'),
                    name: 'deletedon',
                    anchor: '99%',
                }]
            }]
        }];
    }

});
Ext.reg('tickets3-window-comment-update', Tickets3.window.UpdateComment);