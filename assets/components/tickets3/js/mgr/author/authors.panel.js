Tickets3.panel.Authors = function (config) {
    config = config || {};

    Ext.applyIf(config, {
        layout: 'anchor',
        border: false,
        anchor: '100%',
        items: [{
            xtype: 'tickets3-grid-authors',
            cls: 'main-wrapper',
        }],
        cls: 'tickets3',
    });
    Tickets3.panel.Authors.superclass.constructor.call(this, config);
};
Ext.extend(Tickets3.panel.Authors, MODx.Panel);
Ext.reg('tickets3-panel-authors', Tickets3.panel.Authors);