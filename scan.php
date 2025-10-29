<?php
require_once(__DIR__ . '/../../config.php');
require_login();
require_capability('block/block_plagiarismchecker:scan', context_system::instance());

header('Content-Type: application/json; charset=utf-8');

use block_plagiarismchecker\helper;

$body = file_get_contents('php://input');
$data = json_decode($body, true);
$answers = isset($data['answers']) ? (array)$data['answers'] : [];

if (empty($answers)) {
    echo json_encode(['items' => []]);
    exit;
}

// Generate prompt using only student-submitted essays
$prompt = helper::generate_plagiarism_prompt($answers);

// Use the plugin's AI manager
$context = context_system::instance();
$aimanager = new \block_plagiarismchecker\manager();

$actionobj = new \core_ai\aiactions\generate_text((int)$context->id, (int)$USER->id, $prompt);
$response = $aimanager->process_action($actionobj);

if (!$response) {
    http_response_code(500);
    echo json_encode(['items' => [], 'error' => 'No AI response.']);
    exit;
}

$raw = method_exists($response, 'get_raw_ai_response') 
    ? (string)$response->get_raw_ai_response() 
    : (string)$response;

// Clean code fences
$raw = trim($raw);
$raw = preg_replace('/^```(?:json)?\s*|\s*```$/s', '', $raw);
$decoded = json_decode($raw, true);

// Fallback parsing
if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
    if (preg_match('/(\[\{.*\}\])/s', $raw, $m)) {
        $decoded = json_decode($m[1], true);
    }
}

// Final fallback: minimal suspicion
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
    echo json_encode(['items' => $items, 'debug' => $raw], JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode(['items' => $decoded], JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
