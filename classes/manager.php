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
 * block_plagiarismchecker manager.php description here.
 *
 * @package    block_plagiarismchecker
 * @copyright  2025 PowerTrain, Inc. <info@powertrain.com>
 * @license    All Rights Reserved
 */
//
namespace block_plagiarismchecker;

defined('MOODLE_INTERNAL') || die();

use core_ai\manager as coremanager;

/**
 * Override the core AI Manager to inject our custom processor for the report.
 */
class manager extends coremanager {

    /**
     * Override process_action.
     *
     * @param object $action
     * @return \core_ai\aiactions\responses\response_base
     */
    public function process_action($action): \core_ai\aiactions\responses\response_base {

        // Pulling the providers available to a core action (like generate_text),
        // since we cannot register our custom action without a core edit.
        $providers = self::get_providers_for_actions([\core_ai\aiactions\generate_text::class], true);
        if (empty($providers)) {
            // Updated plugin component to block_plagiarismchecker
            throw new \moodle_exception('noaiproviders', 'block_plagiarismchecker',
                '', null, get_string('noresponse', 'block_plagiarismchecker'));
        } else {
            // Unpack the array of arrays and use the first listed provider.
            $provider = reset($providers);

            // Call our custom action provider.
            $response = $this->call_action_provider($provider[0], $action);

            // Return the custom plugin response.
            return $response;
        }
    }

    /**
     * Overriding method to allow use of our own processor.
     *
     * @param \core_ai\provider $provider
     * @param \core_ai\aiactions\base $action
     * @return \core_ai\aiactions\responses\response_base
     */
    protected function call_action_provider(\core_ai\provider $provider, \core_ai\aiactions\base $action): \core_ai\aiactions\responses\response_base {
        // Updated to use block_plagiarismchecker and the new class name process_plagiarismchecker
        $processor = new \block_plagiarismchecker\provider\process_plagiarismchecker($provider, $action);
        return $processor->process();
    }
}