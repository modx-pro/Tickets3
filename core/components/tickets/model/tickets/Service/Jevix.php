<?php

namespace Tickets\Service;

use Tickets\Tickets;

/**
 * Jevix HTML sanitization and MODX tag escaping for the Tickets facade.
 */
class Jevix
{
    /** @var Tickets */
    private $tickets;

    public function __construct(Tickets $tickets)
    {
        $this->tickets = $tickets;
    }

    /**
     * Sanitize any text through Jevix snippet
     *
     * @param string $text Text for sanitization
     * @param string $setName Name of property set for get parameters from
     * @param boolean $replaceTags Replace MODX tags?
     *
     * @return string|false
     */
    public function sanitize($text = null, $setName = 'tickets\Model\Ticket', $replaceTags = true)
    {
        if (empty($text)) {
            return ' ';
        }
        if (!$snippet = $this->tickets->modx->getObject('MODX\Revolution\modSnippet', array('name' => 'Jevix'))) {
            // Fail closed: callers must not mistake an error string
            // for sanitized output and save/display it as content.
            return false;
        }
        // Loading parser if needed - it is for mgr context
        if (!is_object($this->tickets->modx->parser)) {
            $this->tickets->modx->getParser();
        }

        $params = array();
        if ($setName) {
            $params = $snippet->getPropertySet($setName);
        }

        $text = html_entity_decode($text, ENT_COMPAT, 'UTF-8');
        $params['input'] = str_replace(
            array('[', ']', '{', '}'),
            array('*(*(*(*(*(*', '*)*)*)*)*)*', '~(~(~(~(~(~', '~)~)~)~)~)~'),
            $text
        );

        $snippet->setCacheable(false);
        $filtered = $snippet->process($params);

        if ($replaceTags) {
            $filtered = str_replace(
                array('*(*(*(*(*(*', '*)*)*)*)*)*', '`', '~(~(~(~(~(~', '~)~)~)~)~)~'),
                array('&#91;', '&#93;', '&#96;', '&#123;', '&#125;'),
                $filtered
            );
        } else {
            $filtered = str_replace(
                array('*(*(*(*(*(*', '*)*)*)*)*)*', '~(~(~(~(~(~', '~)~)~)~)~)~'),
                array('[', ']', '{', '}'),
                $filtered
            );
        }

        return $filtered;
    }

    /**
     * Sanitize MODX tags
     *
     * @param string|array $string Any string with MODX tags
     *
     * @return string|array String with html entities
     */
    public function sanitizeString($string = '')
    {
        if (is_array($string)) {
            foreach ($string as $key => $value) {
                $string[$key] = $this->sanitizeString($value);
            }

            return $string;
        }

        $string = htmlentities(trim($string), ENT_QUOTES, "UTF-8");
        $string = preg_replace('/^@.*\b/', '', $string);
        $string = str_replace(
            array('[', ']', '`', '{', '}'),
            array('&#91;', '&#93;', '&#96;', '&#123;', '&#125;'),
            $string
        );

        return $string;
    }
}
