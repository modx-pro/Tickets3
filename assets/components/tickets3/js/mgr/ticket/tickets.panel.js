Tickets3.panel.Tickets3 = function (config) {
    config = config || {};
    if (typeof config.standalone == 'undefined') {
        config.standalone = true;
    }

    Ext.applyIf(config, {
        layout: 'anchor',
        border: false,
        anchor: '100%',
        items: [{
            xtype: 'tickets3-grid-tickets3',
            cls: 'main-wrapper',
            standalone: config.standalone,
            parent: config.parent || 0,
        }],
        cls: 'tickets3',
    });
    Tickets3.panel.Tickets3.superclass.constructor.call(this, config);
};
Ext.extend(Tickets3.panel.Tickets3, MODx.Panel);
Ext.reg('tickets3-panel-tickets3', Tickets3.panel.Tickets3);