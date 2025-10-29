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
 * block_plagiarismchecker plagiarismchecker.php description here.
 *
 * @package    block_plagiarismchecker
 * @copyright  2025 PowerTrain, Inc. <info@powertrain.com>
 * @license    All Rights Reserved
 */
//
namespace block_plagiarismchecker\aiactions;

defined('MOODLE_INTERNAL') || die();

use core_ai\aiactions\base;
use core_ai\aiactions\responses\response_base;

class plagiarismchecker extends base { // Renamed from aibase

    public function __construct(
        int $contextid,
        /** @var int The user id requesting the action. */
        protected int $userid,
        /** @var string The prompt text used to generate the text */
        protected string $prompttext,
    ) {
        parent::__construct($contextid);
    }

    /**
     * Store or log the response.
     *
     * @param response_base $response
     * @return int
     */
    public function store(response_base $response): int {
        // This method must be implemented. For a simple report, we return 1.
        return 1;
    }

    /**
     * Override so process_base.php points to correct response type.
     *
     * @return string
     */
    public static function get_response_classname(): string {
        // Updated namespace and classname
        return \block_plagiarismchecker\aiactions\responses\response_plagiarismchecker::class;
    }
}