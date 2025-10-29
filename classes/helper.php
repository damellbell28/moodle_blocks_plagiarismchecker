<?php
namespace block_plagiarismchecker;

defined('MOODLE_INTERNAL') || die();

if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once(__DIR__ . '/vendor/autoload.php');
} else {
    global $CFG;
    if (!empty($CFG->dirroot) && file_exists($CFG->dirroot . '/vendor/autoload.php')) {
        require_once($CFG->dirroot . '/vendor/autoload.php');
    }
}

class helper {

    public static function get_course_content(int $courseid): array {
        global $DB, $CFG;

        $entries       = [];
        $doccontent    = '';
        $quizcontent   = '';

        // --- Course description ---
        $course = $DB->get_record('course', ['id' => $courseid], '*', MUST_EXIST);
        $coursedescription = self::clean_text(format_text($course->summary, FORMAT_HTML));
        $entries[] = [
            'type'    => 'coursedescription',
            'name'    => $course->fullname,
            'content' => $coursedescription
        ];

        $modinfo = get_fast_modinfo($courseid);
        $fs = get_file_storage();

        foreach ($modinfo->get_cms() as $cm) {
            if (!$cm->uservisible) continue;
            $contextmod = \context_module::instance($cm->id);

            switch ($cm->modname) {
                case 'resource':
                case 'folder':
                    $files = $fs->get_area_files($contextmod->id, 'mod_' . $cm->modname, 'content', 0, 'filename', false);
                    foreach ($files as $file) {
                        if ($file->is_directory()) continue;
                        $text = self::extract_file_content($file, $CFG);
                        if (strpos($text, '[File:') === 0 || empty(trim($text))) continue;
                        $doccontent .= "\n\n" . $text;
                        $entries[] = [
                            'type'    => $cm->modname,
                            'name'    => $file->get_filename(),
                            'content' => $text
                        ];
                    }
                    break;

                case 'assign':
                    $assign = $DB->get_record('assign', ['id' => $cm->instance]);
                    $entries[] = [
                        'type'    => 'assignment',
                        'name'    => $cm->name,
                        'content' => self::clean_text($assign->intro)
                    ];
                    break;
            }
        }

        return [
            'coursedescription' => $coursedescription,
            'documentcontent'   => $doccontent,
            'quizcontent'       => $quizcontent,
            'entries'           => $entries
        ];
    }

    /**
     * Add student-submitted essays to the content array
     */
    public static function add_submitted_answers(array $existingContent, array $submittedAnswers, string $quizname = ''): array {
        if (!empty($submittedAnswers)) {
            foreach ($submittedAnswers as $i => $text) {
                $cleantext = self::clean_text($text);
                $existingContent['entries'][] = [
                    'type'    => 'quiz_submission',
                    'name'    => ($quizname ?: "User Submitted Essay") . " #".($i+1),
                    'content' => $cleantext
                ];

                // Append to quizcontent for AI prompt
                $existingContent['quizcontent'] .= "--- User Submitted Essay #".($i+1)." ---\n";
                $existingContent['quizcontent'] .= $cleantext . "\n\n";
            }
        }

        return $existingContent;
    }

    /**
     * Generate AI prompt using only student-submitted essays
     */
    public static function generate_plagiarism_prompt(array $submittedAnswers): string {
        $prompt = "You are an academic integrity assistant. I am going to send you student-submitted essays for a quiz. ";
        $prompt .= "For each essay, perform a careful web search (theoretically) to detect potential plagiarism. ";
        $prompt .= "Err on the side of caution; do not accuse unless very sure. For suspected plagiarism, provide reasoning and, if possible, a source.\n\n";

        $prompt .= "Return ONLY a JSON array of objects with the following keys:\n";
        $prompt .= "index: 0-based student answer index\n";
        $prompt .= "score: float 0-1 indicating likelihood of plagiarism\n";
        $prompt .= "reason: brief explanation of suspicion\n";
        $prompt .= "sources: array of objects {title, link}\n\n";

        $prompt .= "STUDENT ESSAYS:\n";
        foreach ($submittedAnswers as $i => $a) {
            $clean = trim(preg_replace('/\s+/', ' ', strip_tags((string)$a)));
            $prompt .= "---ESSAY {$i}---\n" . substr($clean, 0, 1500) . "\n\n";
        }

        $prompt .= "CRITICAL: ONLY return valid JSON. If unsure about plagiarism for an essay, set score to 0.0 and sources to an empty array.\n";

        return $prompt;
    }

    // --- Existing file extraction / text cleanup methods ---
    private static function extract_file_content($file, $CFG): string { /* unchanged */ }
    private static function extract_word_file_stream(string $filepath_or_uri): string { /* unchanged */ }
    private static function clean_text(string $raw): string {
        $text = html_entity_decode(strip_tags($raw));
        $text = preg_replace('/\s+/', ' ', $text);
        return trim($text);
    }
}
