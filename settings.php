<?php
defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {

    // Create the settings page object
    $settings = new admin_settingpage(
        'block_plagiarismchecker_settings', // internal name, must be unique
        get_string('pluginname', 'block_plagiarismchecker') // title
    );

    // Add heading
    $settings->add(new admin_setting_heading(
        'block_plagiarismchecker_header',
        get_string('block_plagiarismchecker_header', 'block_plagiarismchecker'),
        ''
    ));

    // Deployment name
    $settings->add(new admin_setting_configtext(
        'block_plagiarismchecker/deployment',
        get_string('setting_deployment', 'block_plagiarismchecker'),
        get_string('setting_deployment_desc', 'block_plagiarismchecker'),
        'gpt-4o',
        PARAM_ALPHANUMEXT
    ));

    // API version
    $settings->add(new admin_setting_configtext(
        'block_plagiarismchecker/apiversion',
        get_string('setting_apiversion', 'block_plagiarismchecker'),
        get_string('setting_apiversion_desc', 'block_plagiarismchecker'),
        '2024-06-01',
        PARAM_ALPHANUMEXT
    ));

    // System instruction
    $settings->add(new admin_setting_configtextarea(
        'block_plagiarismchecker/systeminstruction',
        get_string('setting_systeminstruction', 'block_plagiarismchecker'),
        get_string('setting_systeminstruction_desc', 'block_plagiarismchecker'),
        'Your task is to analyze the alignment between the course content and its quiz questions, and then generate targeted improvements...',
        PARAM_RAW
    ));

    // Autoshow panel checkbox
    $settings->add(new admin_setting_configcheckbox(
        'block_plagiarismchecker/autoshowpanel',
        get_string('autoshowpanel', 'block_plagiarismchecker'),
        get_string('autoshowpaneldesc', 'block_plagiarismchecker'),
        1
    ));

    // Add the settings page to the standard "Blocks" category
    $ADMIN->add('blocks', $settings);
}
