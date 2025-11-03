<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);


require_once(__DIR__ . '/../../config.php');
require_login();
require_capability('block/block_plagiarismchecker:scan', context_system::instance());

header('Content-Type: application/json; charset=utf-8');

use block_plagiarismchecker\helper;

try {
    $body = file_get_contents('php://input');
    $data = json_decode($body, true);
    $answers = isset($data['answers']) ? (array)$data['answers'] : [];

    if (empty($answers)) {
        echo json_encode(['items' => [], 'debug' => 'No answers provided'], JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
        exit;
    }

    $prompt = helper::generate_plagiarism_prompt($answers);

    $context = context_system::instance();
    $aimanager = new \block_plagiarismchecker\manager();

    $actionobj = new \core_ai\aiactions\generate_text((int)$context->id, (int)$USER->id, $prompt);
    $response = $aimanager->process_action($actionobj);

    // Extract AI text safely
    $raw = '';
    if (is_object($response)) {
        if (method_exists($response, 'get_raw_ai_response')) {
            $raw = $response->get_raw_ai_response();
        } elseif (method_exists($response, 'get_content')) {
            $raw = $response->get_content();
        } else {
            $raw = '[No response content available]';
        }
    } elseif (is_string($response)) {
        $raw = $response;
    } else {
        $raw = '[Unexpected response type]';
    }

    $raw = trim($raw);
    $raw = preg_replace('/^```(?:json)?\s*|\s*```$/s', '', $raw);

    // Try decode JSON
    $decoded = json_decode($raw, true);

    // Fallback: extract JSON-like content if needed
    if (!is_array($decoded) && preg_match('/(\[\{.*\}\])/s', $raw, $matches)) {
        $decoded = json_decode($matches[1], true);
    }

    // If parsing fails, return minimal items with debug info
    if (!is_array($decoded)) {
        $items = [];
        foreach ($answers as $i => $a) {
            $items[] = [
                'index' => $i,
                'score' => 0.03,
                'reason' => 'Could not parse AI response',
                'sources' => []
            ];
        }
        echo json_encode([
            'items' => $items,
            'debug' => $raw
        ], JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Return parsed AI results with raw debug for inspection
    echo json_encode([
        'items' => $decoded,
        'debug' => $raw
    ], JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);

} catch (\Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'items' => [],
        'error' => 'Server error: ' . $e->getMessage()
    ], JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
}
