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

/**
 * Custom response handler for Plagiarism Checker AI gap analysis.
 *
 * @package    block_plagiarismchecker
 * @copyright  2025 PowerTrain
 * @license    All Rights Reserved
 */

namespace block_plagiarismchecker\aiactions\responses;

use core_ai\aiactions\responses\response_base;

defined('MOODLE_INTERNAL') || die();

/**
 * Ensures AI gap analysis results always produce clean JSON.
 */
class response_plagiarismchecker extends response_base {

    /** @var string Raw AI output (for debugging or logs). */
    protected $raw_content_for_debug = '';

    /** @var array Decoded and validated AI response data. */
    protected $data = [];

    /**
     * Constructor.
     *
     * @param bool $success
     * @param int $errorcode
     * @param string $errormessage
     */
    public function __construct($success, $errorcode = 0, $errormessage = '') {
        parent::__construct(
            $success,
            'plagiarismchecker',
            $errorcode,
            $errormessage
        );
    }

    /**
     * Process the AI provider response and guarantee valid JSON output.
     *
     * @param array $response
     * @return void
     */
    public function set_response_data(array $response) {
        $this->raw_content_for_debug = isset($response['generatedcontent']) ? $response['generatedcontent'] : '';
        $raw = trim($this->raw_content_for_debug);

        // --- Step 1: Extract clean JSON content ---
        if (preg_match('/(\[.*\])/s', $raw, $match)) {
            $json = $match[1];
        } elseif (preg_match('/(\{.*\})/s', $raw, $match)) {
            // Wrap single object in array
            $json = '[' . $match[1] . ']';
        } else {
            $json = '[]';
        }

        // --- Step 2: Attempt decode ---
        $data = json_decode($json, true);

        // --- Step 3: Fallback cleaning for malformed JSON ---
        if (json_last_error() !== JSON_ERROR_NONE) {
            $clean = preg_replace('/,\s*([\]}])/', '$1', $json); // remove trailing commas
            $clean = preg_replace('/[\x00-\x1F\x7F]/u', '', $clean); // remove control chars
            $data = json_decode($clean, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                $data = [];
            }
        }

        // --- Step 4: Guarantee array structure ---
        if (!is_array($data)) {
            $data = [];
        }

        // --- Step 5: Save decoded result ---
        $this->data = $data;
    }

    /**
     * Return raw AI text for debug or logs.
     *
     * @return string
     */
    public function get_raw_ai_response() {
        return $this->raw_content_for_debug;
    }

    /**
     * Return structured response data.
     *
     * @return array
     */
    public function get_response_data() {
        return $this->data;
    }

    /**
     * Main accessor for AI-generated content.
     *
     * @return array
     */
    public function get_content() {
        return $this->data;
    }
}
