<?php
// Security: these utilities are command-line only. Refuse any web request.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
/**
 * Marvelous Travel Services — Common Tool Bootstrap
 * Enforces unified system timezone (Asia/Karachi, PKT / UTC+05:00) across all CLI tools.
 */
date_default_timezone_set('Asia/Karachi');
