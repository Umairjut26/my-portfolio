<?php

if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(403);
    exit('Forbidden');
}

// Copy this file to chatbot/secrets.php and replace the placeholder with your Gemini API key.
return 'PASTE_YOUR_GEMINI_API_KEY_HERE';
