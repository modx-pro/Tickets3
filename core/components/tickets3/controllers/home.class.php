<?php

class Tickets3HomeManagerController extends \MODX\Revolution\modExtraManagerController
{
    /**
     * @return array
     */
    public function getLanguageTopics()
    {
        return array('tickets3:default');
    }


    /**
     * @return null|string
     */
    public function getPageTitle()
    {
        return $this->modx->lexicon('tickets3');
    }


    /**
     *
     */
    public function loadCustomCssJs()
    {
        /** @var Tickets3 $Tickets3 */
        $Tickets3 = $this->modx->getService('tickets3');

        $Tickets3->loadManagerFiles($this, array(
            'config' => true,
            'utils' => true,
            'css' => true,
            'threads' => true,
            'comments' => true,
            'tickets3' => true,
            'authors' => true,
        ));
        $this->addLastJavascript($Tickets3->config['jsUrl'] . 'mgr/home.js');
        $this->addLastJavascript($Tickets3->config['jsUrl'] . 'mgr/misc/strftime-min-1.3.js');
        $this->addHtml('
        <script type="text/javascript">
        Ext.onReady(function() {
            MODx.load({xtype: "tickets3-page-home"});
        });
        </script>');
    }


    /**
     * @return string
     */
    public function getTemplateFile()
    {
        /** @var Tickets3 $Tickets3 */
        $Tickets3 = $this->modx->getService('tickets3');

        return $Tickets3->config['templatesPath'] . 'home.tpl';
    }
}
