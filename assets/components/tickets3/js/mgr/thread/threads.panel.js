Tickets3.panel.Threads = function (config) {
    config = config || {};

    Ext.applyIf(config, {
        layout: 'anchor',
        border: false,
        anchor: '100%',
        items: [{
            xtype: 'tickets3-grid-threads',
            cls: 'main-wrapper',
        }],
        cls: 'tickets3'
    });
    Tickets3.panel.Threads.superclass.constructor.call(this, config);
};
Ext.extend(Tickets3.panel.Threads, MODx.Panel);
Ext.reg('tickets3-panel-threads', Tickets3.panel.Threads);