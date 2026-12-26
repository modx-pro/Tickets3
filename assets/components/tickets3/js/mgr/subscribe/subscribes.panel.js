Tickets3.panel.Subscribes = function (config) {
  config = config || {};

  Ext.applyIf(config, {
      layout: 'anchor',
      border: false,
      anchor: '100%',
      items: [{
          xtype: 'tickets3-grid-subscribes',
          cls: 'main-wrapper',
          section: config.section || 0,
          parents: config.parents || 0,
          threads: config.threads || 0,
      }],
      cls: 'tickets3',
  });
  Tickets3.panel.Subscribes.superclass.constructor.call(this, config);
};
Ext.extend(Tickets3.panel.Subscribes, MODx.Panel);
Ext.reg('tickets3-panel-subscribes', Tickets3.panel.Subscribes);