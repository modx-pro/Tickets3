Tickets.page.CreateTicketsSection = function (config) {
    config = config || {record: {}};
    config.record = config.record || {};
    Ext.applyIf(config, {
        panelXType: 'tickets-panel-section-create'
    });
    config.canDuplicate = false;
    config.canDelete = false;
    Tickets.page.CreateTicketsSection.superclass.constructor.call(this, config);
};
Ext.extend(Tickets.page.CreateTicketsSection, MODx.page.CreateResource);
Ext.reg('tickets-page-section-create', Tickets.page.CreateTicketsSection);


Tickets.panel.CreateTicketsSection = function (config) {
    config = config || {};
    Tickets.panel.CreateTicketsSection.superclass.constructor.call(this, config);
};
Ext.extend(Tickets.panel.CreateTicketsSection, MODx.panel.Resource, {

    getFields: function (config) {
        const fields = [];
        const originals = MODx.panel.Resource.prototype.getFields.call(this, config);
        for (const i in originals) {
            if (!originals.hasOwnProperty(i)) {
                continue;
            }
            const item = originals[i];

            if (item.id == 'modx-resource-header') {
                item.html = '<h2>' + _('tickets_section_new') + '</h2>';
            }
            else if (item.id == 'modx-resource-tabs') {
                item.stateful = true;
                item.stateId = 'tickets-section-new-tabpanel';
                item.stateEvents = ['tabchange'];
                item.getState = function () {
                    return {activeTab: this.items.indexOf(this.getActiveTab())};
                };
                for (const i2 in item.items) {
                    if (!item.items.hasOwnProperty(i2)) {
                        continue;
                    }
                    const tab = item.items[i2];
                    if (tab.id == 'modx-resource-settings') {
                        tab.title = _('tickets_section');
                        tab.items = this.getMainFields(config);
                    }
                    else if (tab.id == 'modx-page-settings') {
                        tab.title = _('tickets_section_settings');
                        tab.items = this.getSectionSettings(config);
                        tab.cls = 'modx-resource-tab';
                        tab.bodyCssClass = 'tab-panel-wrapper';
                        tab.labelAlign = 'top';
                    }
                }
            }

            if (item.id != 'modx-resource-content') {
                fields.push(item);
            }
        }

        return fields;
    },

    getMainFields: function (config) {
        const fields = MODx.panel.Resource.prototype.getMainFields.call(this, config);
        fields.push({
            xtype: 'hidden',
            name: 'class_key',
            id: 'modx-resource-class-key',
            value: 'tickets\\Model\\TicketsSection'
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
            xtype: 'tickets-section-tab-settings',
            record: config.record,
        }];
    },

});
Ext.reg('tickets-panel-section-create', Tickets.panel.CreateTicketsSection);
