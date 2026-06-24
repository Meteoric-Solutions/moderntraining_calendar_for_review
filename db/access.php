<?php
defined('MOODLE_INTERNAL') || die();

$capabilities = array(
    'block/moderntraining_calendar:managetrainings' => array(
        'captype' => 'write',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array(
            'manager' => CAP_ALLOW
        )
    ),
);
