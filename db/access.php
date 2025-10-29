<?php
defined('MOODLE_INTERNAL') || die();
$capabilities = array(
    'block/block_plagiarismchecker:view' => array(
        'captype' => 'read', 'contextlevel' => CONTEXT_COURSE,
        'archetypes' => array('teacher' => CAP_ALLOW, 'editingteacher' => CAP_ALLOW, 'manager' => CAP_ALLOW),
    ),
    'block/block_plagiarismchecker:scan' => array(
        'captype' => 'write', 'contextlevel' => CONTEXT_COURSE,
        'archetypes' => array('teacher' => CAP_ALLOW, 'editingteacher' => CAP_ALLOW, 'manager' => CAP_ALLOW),
    ),
);
