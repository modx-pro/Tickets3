<?php

namespace Tickets3\Processors\Mgr\Ticket;

class Publish extends \MODX\Revolution\Processors\Resource\Publish
{
    public $permission = 'ticket_publish';

    public function fireAfterPublish()
    {
        parent::fireAfterPublish();
        $this->sendTicketMails();
    }

    /**
     * Call method for notify users about publish ticket
     */
    protected function sendTicketMails()
    {
        /** @var Tickets3|null $Tickets3 */
        $Tickets3 = $this->modx->getService('tickets3');
        if ($Tickets3) {
            $Tickets3->config['tplTicketEmailBcc'] = 'tpl.Tickets3.ticket.email.bcc';
            $Tickets3->config['tplTicketEmailSubscription'] = 'tpl.Tickets3.ticket.email.subscription';
            $Tickets3->config['tplAuthorEmailSubscription'] = 'tpl.Tickets3.author.email.subscription';
            $Tickets3->sendTicketMails($this->resource->toArray(), true);
        }
    }
}
