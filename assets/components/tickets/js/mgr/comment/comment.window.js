Tickets.window.CreateComment = function (config) {
    config = config || {};

    Ext.applyIf(config, {
        title: _('ticket_comment_create'),
        url: Tickets.config.connector_url,
        action: 'Tickets\\Processors\\Mgr\\Comment\\Create',
        fields: this.getFields(config),
        keys: this.getKeys(config),
        width: 700,
        height: 550,
        layout: 'anchor',
        autoHeight: false,
        cls: 'tickets-window tickets',
        // Attach the manager rich-text editor (TinyMCE/CKEditor
        // extra registering MODx.loadRTE) to the comment text
        // field when one is configured, like the resource page
        // does for its content field.
        listeners: {
            show: function () {
                if (MODx.config && MODx.config.use_editor && MODx.loadRTE) {
                    try {
                        MODx.loadRTE('tickets-comment-text');
                    } catch (e) {}
                }
            },
            beforehide: function () {
                if (MODx.unloadRTE) {
                    try {
                        MODx.unloadRTE('tickets-comment-text');
                    } catch (e) {}
                }
            },
        },
    });
    Tickets.window.CreateComment.superclass.constructor.call(this, config);
};
Ext.extend(Tickets.window.CreateComment, MODx.Window, {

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
            id: 'tickets-comment-text',
            cls: 'richtext',
            anchor: is_reply
                ? '99% -140'
                : '99% -0',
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
Ext.reg('tickets-window-comment-create', Tickets.window.CreateComment);


Tickets.window.UpdateComment = function (config) {
    config = config || {};

    Ext.applyIf(config, {
        title: _('ticket_comment_update'),
        action: 'Tickets\\Processors\\Mgr\\Comment\\Update',
    });
    Tickets.window.UpdateComment.superclass.constructor.call(this, config);
};
Ext.extend(Tickets.window.UpdateComment, Tickets.window.CreateComment, {

    getFields: function (config) {
        return [{
            xtype: 'hidden',
            name: 'id',
        }, {
            xtype: 'textarea',
            fieldLabel: _('comment'),
            name: 'text',
            id: 'tickets-comment-text',
            cls: 'richtext',
            anchor: '99% -210'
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
                }]
            }]
        }];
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
            xtype: 'tickets-combo-thread',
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
Ext.reg('tickets-window-comment-update', Tickets.window.UpdateComment);