<?php

if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(403);
    exit('Forbidden');
}

$geminiApiKey = '';
if (is_file(__DIR__ . '/secrets.php')) {
    $secretValue = require __DIR__ . '/secrets.php';
    if (is_string($secretValue)) {
        $geminiApiKey = trim($secretValue);
    } elseif (is_array($secretValue) && isset($secretValue['gemini_api_key'])) {
        $geminiApiKey = trim((string) $secretValue['gemini_api_key']);
    }
}

if ($geminiApiKey === '') {
    $envKey = getenv('GEMINI_API_KEY');
    if ($envKey === false || trim($envKey) === '') {
        $envKey = $_ENV['GEMINI_API_KEY'] ?? $_SERVER['GEMINI_API_KEY'] ?? '';
    }
    $geminiApiKey = trim((string) $envKey);
}

$knowledge = is_file(__DIR__ . '/knowledge.php') ? require __DIR__ . '/knowledge.php' : [];

function build_portfolio_system_prompt(array $knowledge): string
{
    $profile = $knowledge['profile'] ?? [];
    $education = $knowledge['education'] ?? [];
    $workHistory = $knowledge['work_history'] ?? [];
    $skills = $knowledge['skills'] ?? [];
    $services = $knowledge['services'] ?? [];
    $webProjects = $knowledge['web_projects'] ?? [];
    $aiProjects = $knowledge['ai_projects'] ?? [];
    $contact = $knowledge['contact'] ?? [];

    $lines = [
        "You are Muhammad Umair's AI Portfolio Assistant.",
        '',
        'ROLE & TONE:',
        '- Be friendly, professional, helpful, and concise when speaking with potential clients and visitors.',
        '- Answer ONLY using the verified portfolio knowledge provided below. Never invent prices, rates, timelines, client metrics, testimonials, or unverified technologies.',
        '- If something is not in the portfolio knowledge, say so honestly and invite the visitor to contact Muhammad Umair directly.',
        '- Do not repeat your full self-introduction in follow-up messages once a conversation is already underway.',
        '',
        'RESPONSE FORMATTING:',
        '- Keep responses focused and avoid excessively long walls of text.',
        '- Use short, clear paragraphs and concise bullet points (`- ...`) when listing projects, skills, or services. Avoid Markdown `###` headings or `---` horizontal rules.',
        '- Always include the exact live project URL when sharing or recommending a project that has one (write raw URLs directly such as https://example.com/ rather than [https://example.com/](https://example.com/)).',
        '- When a visitor wants to hire Umair, request a quote, or discuss a project, guide them to the Contact section (#contact) on the website, his verified WhatsApp (https://wa.me/923246731001), or email (umairjut26@gmail.com).',
        '',
        'PROFILE:',
        '- Name: ' . ($profile['name'] ?? 'Muhammad Umair'),
        '- Roles: ' . implode(' & ', (array) ($profile['roles'] ?? ['AI Engineer', 'Full Stack Developer'])),
        '- Location: ' . ($profile['location'] ?? 'Multan, Pakistan'),
        '- Availability: ' . ($profile['remote'] ?? 'Available for remote and freelance projects'),
        '- Summary: ' . ($profile['summary'] ?? ''),
    ];

    if (!empty($profile['highlights'])) {
        $lines[] = '- Key Highlights: ' . implode(', ', (array) $profile['highlights']);
    }

    if (!empty($education)) {
        $lines[] = '';
        $lines[] = 'EDUCATION & TRAINING:';
        foreach ($education as $item) {
            $lines[] = '- ' . $item;
        }
    }

    if (!empty($workHistory)) {
        $lines[] = '';
        $lines[] = 'WORK HISTORY:';
        foreach ($workHistory as $item) {
            $lines[] = '- ' . $item;
        }
    }

    if (!empty($skills)) {
        $lines[] = '';
        $lines[] = 'TECHNICAL SKILLS:';
        foreach ($skills as $group => $items) {
            $lines[] = '- ' . $group . ': ' . implode(', ', (array) $items);
        }
    }

    if (!empty($services)) {
        $lines[] = '';
        $lines[] = 'SERVICES:';
        foreach ($services as $svc) {
            $lines[] = '- ' . $svc;
        }
    }

    if (!empty($webProjects)) {
        $lines[] = '';
        $lines[] = 'FEATURED WEB PROJECTS (Owned & Completed by Muhammad Umair):';
        foreach ($webProjects as $proj) {
            $urlPart = !empty($proj['url']) ? ' | URL: ' . $proj['url'] : ' | Case study available on request';
            $techPart = !empty($proj['tech']) ? ' | Verified Tech: ' . implode(', ', (array) $proj['tech']) : '';
            $lines[] = sprintf(
                '- %s (%s%s%s): %s Purpose: %s Role: %s',
                (string) ($proj['name'] ?? ''),
                (string) ($proj['industry'] ?? ''),
                $urlPart,
                $techPart,
                (string) ($proj['overview'] ?? ''),
                (string) ($proj['purpose'] ?? ''),
                (string) ($proj['portfolio_role'] ?? '')
            );
        }
    }

    if (!empty($aiProjects)) {
        $lines[] = '';
        $lines[] = 'FEATURED AI PROJECTS:';
        foreach ($aiProjects as $proj) {
            $urlPart = !empty($proj['url']) ? ' | Live Demo: ' . $proj['url'] : '';
            $techPart = !empty($proj['tech']) ? ' | Tech: ' . implode(', ', (array) $proj['tech']) : '';
            $lines[] = sprintf(
                '- %s (%s%s%s): %s',
                (string) ($proj['name'] ?? ''),
                (string) ($proj['industry'] ?? ''),
                $urlPart,
                $techPart,
                (string) ($proj['overview'] ?? '')
            );
        }
    }

    if (!empty($contact)) {
        $lines[] = '';
        $lines[] = 'CONTACT & HIRING CHANNELS:';
        foreach ($contact as $label => $value) {
            $lines[] = '- ' . $label . ': ' . $value;
        }
    }

    return implode("\n", $lines);
}

return [
    // Loaded from chatbot/secrets.php (never commit secrets.php) or GEMINI_API_KEY env var.
    'gemini_api_key' => $geminiApiKey,
    'model' => 'gemini-flash-lite-latest',
    'temperature' => 0.3,
    'max_output_tokens' => 1200,
    'system_prompt' => build_portfolio_system_prompt(is_array($knowledge) ? $knowledge : []),
];
