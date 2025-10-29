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
 * block_plagiarismchecker process_plagiarismchecker.php description here.
 *
 * @package    block_plagiarismchecker
 * @copyright  2025 PowerTrain, Inc. <info@powertrain.com>
 * @license    All Rights Reserved
 */
//
//
namespace block_plagiarismchecker\provider;

defined('MOODLE_INTERNAL') || die();

use aiprovider_azureai\process_generate_text; // Assuming AzureAI provider is used based on local_aibase

/**
 * Extending process_generate_text to use custom settings for deployment and system instruction.
 */
class process_plagiarismchecker extends process_generate_text {

    /**
     * @var string The deployment name is hardcoded to plagiarismchecker in the options below.
     */
    #[Override]
    protected function get_deployment_name(): string {
        // Updated to use the new setting name action_plagiarismchecker_deployment
        return get_config('aiprovider_azureai', 'action_plagiarismchecker_deployment');
    }

    /**
     * @var string The system instruction is hardcoded to plagiarismchecker in the options below.
     */
    #[Override]
    protected function get_system_instruction(): string {
        // Updated to use the new setting name action_plagiarismchecker_systeminstruction
        return get_config('aiprovider_azureai', 'action_plagiarismchecker_systeminstruction');
    }

    /**
     * Optional: Override get_api_version if needed (though it defaults to provider setting).
     *
     * @return string
     */
    #[Override]
    protected function get_api_version(): string {
        // Updated to use the new setting name action_plagiarismchecker_apiversion
        return get_config('aiprovider_azureai', 'action_plagiarismchecker_apiversion');
    }
}