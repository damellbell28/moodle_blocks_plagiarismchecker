<?php
// settings.php - Plagiarism Checker block
defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) { // Only show to admins

    // Create the settings page
    $settings = new admin_settingpage(
        'block_plagiarismchecker_settings',          // Internal name
        get_string('pluginname', 'block_plagiarismchecker') // Page title
    );

    // --- AI Configuration ---

    // Deployment / Model Name
    $settings->add(new admin_setting_configtext(
        'block_plagiarismchecker/deployment',
        get_string('setting_deployment', 'block_plagiarismchecker'),
        get_string('setting_deployment_desc', 'block_plagiarismchecker'),
        'gpt-4o',
        PARAM_ALPHANUMEXT
    ));

    // API Version
    $settings->add(new admin_setting_configtext(
        'block_plagiarismchecker/apiversion',
        get_string('setting_apiversion', 'block_plagiarismchecker'),
        get_string('setting_apiversion_desc', 'block_plagiarismchecker'),
        '2024-06-01',
        PARAM_ALPHANUMEXT
    ));

    // System Instruction
    $settings->add(new admin_setting_configtextarea(
        'block_plagiarismchecker/systeminstruction',
        get_string('setting_systeminstruction', 'block_plagiarismchecker'),
        get_string('setting_systeminstruction_desc', 'block_plagiarismchecker'),
        'Your task is to analyze the alignment between the course content and its quiz questions, and then generate targeted improvements...',
        PARAM_RAW
    ));

    // Automatically show scanner panel
    $settings->add(new admin_setting_configcheckbox(
        'block_plagiarismchecker/autoshowpanel',
        get_string('autoshowpanel', 'block_plagiarismchecker'),
        get_string('autoshowpaneldesc', 'block_plagiarismchecker'),
        1 // default checked
    ));

    // Add the settings page under the "Blocks" category
    $ADMIN->add('blocks', $settings);
}
