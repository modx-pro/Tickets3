let Tickets3 = function (config) {
    config = config || {};
    Tickets3.superclass.constructor.call(this, config);
};
Ext.extend(Tickets3, Ext.Component, {
    page: {}, window: {}, grid: {}, tree: {}, panel: {}, combo: {}, config: {}, view: {}, utils: {}
});
Ext.reg('tickets3', Tickets3);

Tickets3 = new Tickets3();