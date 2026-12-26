Tickets3.page.UpdateTickets3Section = function (config) {
    config = config || {record: {}};
    config.record = config.record || {};
    Ext.applyIf(config, {
        panelXType: 'tickets3-panel-section-update',
    });
    config.canDuplicate = false;
    config.canDelete = false;
    Tickets3.page.UpdateTickets3Section.superclass.constructor.call(this, config);
};
Ext.extend(Tickets3.page.UpdateTickets3Section, MODx.page.UpdateResource);
Ext.reg('tickets3-page-section-update', Tickets3.page.UpdateTickets3Section);


Tickets3.panel.UpdateTickets3Section = function (config) {
    config = config || {};
    Tickets3.panel.UpdateTickets3Section.superclass.constructor.call(this, config);
};
Ext.extend(Tickets3.panel.UpdateTickets3Section, MODx.panel.Resource, {

    getFields: function (config) {
        const fields = [];
        const originals = MODx.panel.Resource.prototype.getFields.call(this, config);
        for (const i in originals) {
            if (!originals.hasOwnProperty(i)) {
                continue;
            }
            const item = originals[i];

            if (item.id == 'modx-resource-tabs') {
                item.stateful = true;
                item.stateId = 'tickets3-section-upd-tabpanel';
                item.stateEvents = ['tabchange'];
                item.getState = function () {
                    return {activeTab: this.items.indexOf(this.getActiveTab())};
                };
                const tabs = [];
                for (const i2 in item.items) {
                    if (!item.items.hasOwnProperty(i2)) {
                        continue;
                    }
                    const tab = item.items[i2];
                    if (tab.id == 'modx-resource-settings') {
                        tab.title = _('tickets3_section');
                        // MODX 3 getFields() returns tabs, not a flat
                        // field list: the old replacement of the
                        // 'modx-resource-content' item never matched,
                        // so the tickets3 grid was silently missing.
                        // Append it to the main tab items instead.
                        tab.items = this.getMainFields(config).concat(this.getTickets3(config));
                    }
                    else if (tab.id == 'modx-page-settings') {
                        tab.title = _('tickets3_section_settings');
                        tab.items = this.getSectionSettings(config);
                        tab.cls = 'modx-resource-tab';
                        tab.bodyCssClass = 'tab-panel-wrapper';
                        tab.labelAlign = 'top';
                    }
                    tabs.push(tab);
                    if (tab.id == 'modx-page-settings') {
                        tabs.push(this.getComments(config));
                        if (config.mode == 'update') {
                            tabs.push(this.getSubscribes(config));
                        }
                    }
                }
                item.items = tabs;
            }
            fields.push(item);
        }

        return fields;
    },

    getMainFields: function (config) {
        const fields = MODx.panel.Resource.prototype.getMainFields.call(this, config);
        fields.push({
            xtype: 'hidden',
            name: 'class_key',
            id: 'modx-resource-class-key',
            value: 'tickets3\\Model\\Tickets3Section'
        });
        fields.push({
            xtype: 'hidden',
            name: 'content_type',
            id: 'modx-resource-content-type',
            value: MODx.config['default_content_type'] || 1
        });

        return fields;
    },

    getSectionSettings: function (config) {
        return [{
            xtype: 'tickets3-section-tab-settings',
            record: config.record,
        }];
    },

    getTickets3: function (config) {
        return [{
            xtype: 'tickets3-panel-tickets3',
            parent: config.resource,
            standalone: false,
        }];
    },

    getComments: function (config) {
        return {
            title: _('comments'),
			id: 'modx-tickets3-comments',
            items: [{
                xtype: 'tickets3-panel-comments',
                record: config.record,
                section: config.record.id,
            }]
        };
    },

    getSubscribes: function (config) {
        return {
            title: _('subscribes'),
			id: 'modx-tickets3-subscribes',
            items: [{
                xtype: 'tickets3-panel-subscribes',
                record: config.record,
                parents: config.record.id,
            }]
        };
    },

});
Ext.reg('tickets3-panel-section-update', Tickets3.panel.UpdateTickets3Section);
