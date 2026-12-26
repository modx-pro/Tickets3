Tickets3.page.CreateTicket = function (config) {
    config = config || {record: {}};
    config.record = config.record || {};
    Ext.applyIf(config, {
        panelXType: 'modx-panel-ticket',
    });
    config.canDuplicate = false;
    config.canDelete = false;
    Tickets3.page.CreateTicket.superclass.constructor.call(this, config);
};
Ext.extend(Tickets3.page.CreateTicket, MODx.page.CreateResource, {

    getButtons: function (config) {
        const buttons = [];
        const originals = MODx.page.CreateResource.prototype.getButtons.call(this, config);
        for (const i in originals) {
            if (!originals.hasOwnProperty(i)) {
                continue;
            }
            const button = originals[i];
            switch (button.id) {
                case 'modx-abtn-help':
                    button.text = '<i class="icon icon-question-circle"></i>';
                    if (MODx.config.manager_language == 'ru')
                        MODx.helpUrl = 'https://docs.modx.pro/komponentyi/tickets3/interfejs/sozdanie-tiketa';
                    else
                        MODx.helpUrl = 'https://docs.modx.pro/en/components/tickets3/interface/create-ticket';
                    break;
            }
            buttons.push(button)
        }

        return buttons;
    }
});
Ext.reg('tickets3-page-ticket-create', Tickets3.page.CreateTicket);