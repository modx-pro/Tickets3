Tickets3.panel.SectionSettings = function (config) {
    config = config || {};

    Ext.applyIf(config, {
        autoHeight: true,
        anchor: '100%',
        border: false,
        cls: 'main-wrapper',
        layout: 'form',
        defaults: {
            layout: 'form',
            labelAlign: 'top',
            anchor: '100%',
            border: false,
            labelSeparator: ''
        },
        items: this.getSections(config),
        bodyCssClass: 'tickets3-section-settings tickets3'
    });
    Tickets3.panel.SectionSettings.superclass.constructor.call(this, config);
};
// MODx.VerticalTabs (the MODX 2 pattern) renders offscreen in
// MODX 3, and a nested Ext.TabPanel gets zero size inside the
// deferred resource tab, so the settings are a flat form with
// fieldsets. The duplicate `ta` content field is dropped: the
// main resource tab already carries the core content editor.
Ext.extend(Tickets3.panel.SectionSettings, MODx.Panel, {

    getSections: function (config) {
        config.listeners = {
            change: {fn: MODx.fireResourceFormChange},
            select: {fn: MODx.fireResourceFormChange},
            keydown: {fn: MODx.fireResourceFormChange},
            check: {fn: MODx.fireResourceFormChange},
            uncheck: {fn: MODx.fireResourceFormChange}
        };

        return [{
            xtype: 'fieldset',
            title: _('tickets3_section_tab_main'),
            autoHeight: true,
            items: this.getMainFields(config)
        }, {
            xtype: 'fieldset',
            title: _('tickets3_section_tab_tickets3'),
            autoHeight: true,
            items: this.getTickets3Settings(config)
        }, {
            xtype: 'fieldset',
            title: _('tickets3_section_tab_ratings'),
            autoHeight: true,
            items: this.getTickets3Ratings(config)
        }];
    },

    // Publication dates live on the main tab right panel (core
    // fields); duplicating them here with the same ids broke
    // Ext rendering (repeated labels, lost inputs).
    getMainFields: function (config) {
        return [{
            layout: 'form',
            defaults: {
                layout: 'form',
                labelAlign: 'top',
                anchor: '100%',
                border: false,
                labelSeparator: ''
            },
            items: this.getMainCheckboxes(config)
        }, {
            name: 'content_type',
            xtype: 'hidden',
            id: 'modx-resource-content-type-hidden',
            value: config.record.content_type || (MODx.config['default_content_type'] || 1)
        }, {
            name: 'class_key',
            xtype: 'hidden',
            id: 'modx-resource-class-key-hidden',
            value: 'tickets3\\Model\\Tickets3Section'
        }];
    },

    getMainCheckboxes: function (config) {
        const items = [];

        const tmp = {
            isfolder: {boxLabel: _('resource_folder'), description: _('resource_folder_help'), disabled: 1},
            cacheable: {},
            searchable: {},
            deleted: {boxLabel: _('deleted')},
            syncsite: {},
            richtext: {},
            alias_visible: {
                name: 'alias_visible',
                boxLabel: _('resource_alias_visible'),
                description: _('resource_alias_visible_help'),
                id: 'tickets3-settings-alias-visible'
            },
            uri_override: {id: 'tickets3-settings-uri-override', listeners: {
                change: function (checkbox, newValue) {
                    const uriField = Ext.getCmp('tickets3-settings-uri');
                    if (uriField) {
                        uriField.setVisible(newValue === true || newValue === 1);
                    }
                }
            }}
        };

        for (const i in tmp) {
            if (tmp.hasOwnProperty(i)) {
                items.push(Ext.apply({
                        xtype: 'xcheckbox',
                        name: i,
                        boxLabel: _('resource_' + i),
                        description: '<b>[[*' + i + ']]</b><br/>' + _('resource_' + i + '_help'),
                        id: 'tickets3-settings-' + i,
                        inputValue: 1,
                        hideLabel: true,
                        checked: !!config.record[i],
                        listeners: config.listeners
                    },
                    tmp[i]
                ));
            }
        }

        const fields = [{
            xtype: 'checkboxgroup',
            columns: 2,
            items: items
        }];
        fields.push({
            xtype: 'textfield',
            name: 'uri',
            id: 'tickets3-settings-uri',
            fieldLabel: _('resource_uri'),
            description: '<b>[[*uri]]</b><br />' + _('resource_uri_help'),
            value: config.record.uri || '',
            hidden: !config.record.uri_override,
            anchor: '100%'
        });

        return fields;
    },

    getTickets3Settings: function (config) {
        const items = [{
            html: _('tickets3_section_tab_tickets3_intro'),
            border: false,
            bodyCssClass: 'panel-desc',
        }];

        const tmp = {
            template: {xtype: 'tickets3-children-combo-template', anchor: '50%'},
            uri: {xtype: 'textfield', anchor: '75%'},
            show_in_tree: {},
            hidemenu: {},
            disable_jevix: {},
            process_tags: {}
        };

        for (const i in tmp) {
            if (tmp.hasOwnProperty(i)) {
                items.push(Ext.apply({
                        xtype: 'modx-combo-boolean',
                        name: 'properties[tickets3][' + i + ']',
                        hiddenName: 'properties[tickets3][' + i + ']',
                        fieldLabel: _('tickets3_section_settings_' + i),
                        id: 'tickets3-settings-children-' + i,
                        value: config.record.properties['tickets3'][i],
                        listeners: config.listeners,
                        anchor: '25%'
                    },
                    tmp[i]
                ));
                items.push({
                    xtype: 'label',
                    html: _('tickets3_section_settings_' + i + '_desc'),
                    cls: 'desc-under'
                });
            }
        }

        return items;
    },

    getTickets3Ratings: function (config) {
        return [{
            html: _('tickets3_section_tab_ratings_intro'),
            border: false,
        }, {
            layout: 'column',
            items: [{
                columnWidth: .33,
                layout: 'form',
                items: this._getRatingField('ticket', config)
            }, {
                columnWidth: .34,
                layout: 'form',
                items: this._getRatingField('comment', config)
            }, {
                columnWidth: .33,
                layout: 'form',
                items: this._getRatingField('view', config)
            }]

        }, {
            html: '<hr>'
        }, {
            layout: 'column',
            items: [{
                columnWidth: .5,
                layout: 'form',
                items: [
                    ...this._getRatingField('vote_ticket', config),
                    ...this._getRatingField('star_ticket', config)

                ]
            }, {
                columnWidth: .5,
                layout: 'form',
                items: [
                    ...this._getRatingField('vote_comment', config),
                    ...this._getRatingField('star_comment', config)
                ]
            }]

        }, {
            html: '<hr>'
        }, {
            layout: 'column',
            items: [{
                columnWidth: .5,
                layout: 'form',
                items: [
                    ...this._getRatingField('min_ticket_create', config),
                    ...this._getRatingField('days_ticket_vote', config)

                ]
            }, {
                columnWidth: .5,
                layout: 'form',
                items: [
                    ...this._getRatingField('min_comment_create', config),
                    ...this._getRatingField('days_comment_vote', config)
                ]
            }]
        }];
    },

    _getRatingField: function (name, config, properties) {
        if (properties == undefined) {
            properties = [];
        }
        return [
            Ext.apply({
                xtype: 'numberfield',
                name: 'properties[ratings][' + name + ']',
                hiddenName: 'properties[ratings][' + name + ']',
                fieldLabel: _('tickets3_section_rating_' + name),
                id: 'tickets3-settings-rating-' + name,
                value: config.record.properties['ratings'][name],
                listeners: config.listeners,
                anchor: '100%'
            }, properties),
            {
                xtype: 'label',
                html: _('tickets3_section_rating_' + name + '_desc'),
                cls: 'desc-under'
            }
        ];
    },

});
Ext.reg('tickets3-section-tab-settings', Tickets3.panel.SectionSettings);