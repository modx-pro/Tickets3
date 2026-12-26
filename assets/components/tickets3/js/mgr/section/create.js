Tickets3.page.CreateTickets3Section = function (config) {
    config = config || {record: {}};
    config.record = config.record || {};
    Ext.applyIf(config, {
        panelXType: 'tickets3-panel-section-create'
    });
    config.canDuplicate = false;
    config.canDelete = false;
    Tickets3.page.CreateTickets3Section.superclass.constructor.call(this, config);
};
Ext.extend(Tickets3.page.CreateTickets3Section, MODx.page.CreateResource);
Ext.reg('tickets3-page-section-create', Tickets3.page.CreateTickets3Section);


Tickets3.panel.CreateTickets3Section = function (config) {
    config = config || {};
    Tickets3.panel.CreateTickets3Section.superclass.constructor.call(this, config);
};
Ext.extend(Tickets3.panel.CreateTickets3Section, MODx.panel.Resource, {

    getFields: function (config) {
        const fields = [];
        const originals = MODx.panel.Resource.prototype.getFields.call(this, config);
        for (const i in originals) {
            if (!originals.hasOwnProperty(i)) {
                continue;
            }
            const item = originals[i];

            if (item.id == 'modx-resource-header') {
                item.html = '<h2>' + _('tickets3_section_new') + '</h2>';
            }
            else if (item.id == 'modx-resource-tabs') {
                item.stateful = true;
                item.stateId = 'tickets3-section-new-tabpanel';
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
                        tab.title = _('tickets3_section');
                        tab.items = this.getMainFields(config);
                    }
                    else if (tab.id == 'modx-page-settings') {
                        tab.title = _('tickets3_section_settings');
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

});
Ext.reg('tickets3-panel-section-create', Tickets3.panel.CreateTickets3Section);
