<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

// phpcs:disable moodle.Commenting.FileExpectedTags.LicenseTagInvalid
/**
 * block_plagiarismchecker report.php description here.
 *
 * @package    block_plagiarismchecker
 * @copyright  2025 PowerTrain, Inc. <info@powertrain.com>
 * @license    All Rights Reserved
 */
//
defined('MOODLE_INTERNAL') || die();

$reports = [];

$reports['plagiarismchecker'] = [
    'classname'   => 'block_plagiarismchecker\report',
    'name'        => get_string('pluginname', 'block_plagiarismchecker'),
    'capability'  => 'report/plagiarismchecker:view',
    'category'    => 'reports',
];
