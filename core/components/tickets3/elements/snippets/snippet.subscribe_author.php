<?php

/** @var \MODX\Revolution\modX $modx */

/** @var array $scriptProperties */
/** @var \Tickets3\Tickets3 $Tickets3 */
$Tickets3 = new \Tickets3\Tickets3($modx, $scriptProperties);

if (!$Tickets3->authenticated || empty($scriptProperties['createdby'])) {
    return '';
}

if (!empty($scriptProperties['Tickets3Init'])) {
    $Tickets3->initialize($modx->context->key, $scriptProperties);
}

$subscribed = 0;
if ($profile = $modx->getObject('tickets3\Model\TicketAuthor', array('id' => $scriptProperties['createdby']))) {
    $properties = $profile->get('properties');
    if (!empty($properties['subscribers'])) {
        $found = array_search($modx->user->id, $properties['subscribers']);
        $subscribed = ($found === false) ? 0 : 1;
    }
}

$tpl = $modx->getOption('tpl', $scriptProperties, 'tpl.Tickets3.author.subscribe');
$data = [
    'author_id' => $scriptProperties['createdby'],
    'subscribed' => $subscribed
];
$output = $Tickets3->getChunk($tpl, $data);

// Return output
if (!empty($toPlaceholder)) {
    $modx->setPlaceholder($toPlaceholder, $output);
} else {
    return $output;
}
