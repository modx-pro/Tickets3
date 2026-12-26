Tickets3.page.Home = function (config) {
    config = config || {};
    Ext.applyIf(config, {
        components: [{
            xtype: 'tickets3-panel-home',
            renderTo: 'tickets3-panel-home-div',
            baseCls: 'tickets3-formpanel',
        }]
    });
    Tickets3.page.Home.superclass.constructor.call(this, config);
};
Ext.extend(Tickets3.page.Home, MODx.Component);
Ext.reg('tickets3-page-home', Tickets3.page.Home);


Tickets3.panel.Home = function (config) {
    config = config || {};
    Ext.apply(config, {
        border: false,
        listeners: {
            afterrender: {fn: function () { this.loadUnpublishedCount(); }, scope: this}
        },
        items: [{
            html: '<h2>' + _('tickets3') + '</h2>',
            border: false,
            cls: 'modx-page-header container',
        }, {
            xtype: 'modx-tabs',
            id: 'tickets3-home-tabs',
            defaults: {border: false, autoHeight: true},
            border: true,
            stateful: true,
            stateId: 'tickets3-home-panel',
            stateEvents: ['tabchange'],
            getState: function () {
                return {
                    activeTab: this.items.indexOf(this.getActiveTab())
                };
            },
            hideMode: 'offsets',
            items: [{
                title: _('comments'),
                layout: 'anchor',
                items: [{
                    html: _('ticket_comments_intro'),
                    border: false,
                    bodyCssClass: 'panel-desc',
                }, {
                    xtype: 'tickets3-panel-comments',
                    preventRender: true,
                }]
            }, {
                title: _('threads'),
                layout: 'anchor',
                items: [{
                    html: _('ticket_threads_intro'),
                    border: false,
                    bodyCssClass: 'panel-desc',
                }, {
                    xtype: 'tickets3-panel-threads',
                    preventRender: true,
                }]
            }, {
                title: _('tickets3'),
                layout: 'anchor',
                items: [{
                    html: _('ticket_tickets3_intro'),
                    border: false,
                    bodyCssClass: 'panel-desc',
                }, {
                    xtype: 'tickets3-panel-tickets3',
                    preventRender: true,
                }]
            }, {
                title: _('authors'),
                layout: 'anchor',
                items: [{
                    html: _('ticket_authors_intro'),
                    border: false,
                    bodyCssClass: 'panel-desc',
                }, {
                    xtype: 'tickets3-panel-authors',
                    preventRender: true,
                }]
            }]
        }]
    });
    Tickets3.panel.Home.superclass.constructor.call(this, config);
};
Ext.extend(Tickets3.panel.Home, MODx.Panel, {
    loadUnpublishedCount: function () {
        MODx.Ajax.request({
            url: Tickets3.config.connector_url,
            params: {action: 'Tickets3\\Processors\\Mgr\\Comment\\GetUnpublishedCount'},
            listeners: {
                success: {
                    fn: function (r) {
                        const count = r.object && r.object.count ? parseInt(r.object.count, 10) : 0;
                        if (!count) {
                            return;
                        }
                        const tabs = Ext.getCmp('tickets3-home-tabs');
                        if (!tabs || !tabs.items) {
                            return;
                        }
                        const tab = tabs.items.itemAt(0);
                        if (tab) {
                            tab.setTitle(_('comments') + ' (' + count + ')');
                        }
                    }, scope: this
                }
            }
        });
    }
});
Ext.reg('tickets3-panel-home', Tickets3.panel.Home);