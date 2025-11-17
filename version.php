<?php
defined('MOODLE_INTERNAL') || die();

$plugin->version   = 2025111701;
$plugin->requires  = 2023050900;
$plugin->component = 'block_moderntraining_calendar';
$plugin->maturity  = MATURITY_STABLE;
$plugin->release   = 'v1.0';

$plugin->dependencies = [
    'local_tms' => 2020071903,
];