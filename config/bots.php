<?php

/*
|--------------------------------------------------------------------------
| Protection against AI crawlers and scrapers (revisi 2026-12-05, Farhan)
|--------------------------------------------------------------------------
|
| Skular's own AI never crawls this site (it calls the model provider from the server and reads scholarship pages
| as "SkularBot"), so other AI crawlers and bulk scrapers gain nothing legitimate here. App\Http\Middleware\
| BlockAbusiveBots answers them with 403 on the web routes, public/robots.txt asks the polite ones to stay away,
| every page carries X-Robots-Tag "noai, noimageai", and guests are rate limited per IP so nobody can copy the
| site page by page. Search engines (Googlebot, Bingbot, ...) are not on the lists and stay welcome.
| Webhooks (routes/payments.php) and /health are outside the web group and never checked.
|
*/

return [
    'enabled' => (bool) env('BOT_PROTECTION_ENABLED', true),

    // Case-insensitive substrings of the User-Agent of AI crawlers and AI agents (training, answer engines, browsing).
    'ai_agents' => [
        'GPTBot', 'ChatGPT-User', 'OAI-SearchBot', 'ChatGPT Agent',
        'ClaudeBot', 'Claude-Web', 'Claude-User', 'Claude-SearchBot', 'anthropic-ai',
        'CCBot', 'Google-Extended', 'GoogleOther', 'Applebot-Extended',
        'PerplexityBot', 'Perplexity-User', 'Bytespider', 'Amazonbot',
        'meta-externalagent', 'meta-externalfetcher', 'FacebookBot',
        'cohere-ai', 'cohere-training-data-crawler', 'Diffbot', 'YouBot', 'AI2Bot', 'Ai2Bot-Dolma',
        'ImagesiftBot', 'Omgilibot', 'Omgili', 'Timpibot', 'PanguBot', 'Kangaroo Bot', 'DuckAssistBot',
        'MistralAI-User', 'Scrapy', 'img2dataset', 'FirecrawlAgent', 'Crawl4AI', 'webzio-extended', 'iaskspider',
    ],

    // Scraping libraries and headless tools with their default User-Agent (a real browser never sends these).
    'scrapers' => [
        'python-requests', 'python-urllib', 'aiohttp', 'httpx', 'Go-http-client', 'node-fetch', 'axios/',
        'libwww-perl', 'Wget', 'HTTrack', 'HeadlessChrome', 'PhantomJS', 'Puppeteer', 'Playwright', 'Selenium',
        'colly', 'Nutch', 'Mechanize',
    ],

    // Substrings that are always let through even if they also match a list above (our own fetcher).
    'allow' => ['SkularBot'],

    // Automated QA pass (revisi 2026-12-07, staging): a request whose `X-Skular-QA` header equals this secret skips the
    // agent block and the guest limit, so the team's Playwright crawler can check every page. Empty = off. Set it only
    // on staging, never commit the value.
    'qa_token' => (string) env('BOT_QA_TOKEN', ''),

    // Page views per minute per IP for visitors who are not signed in (0 = off). Livewire updates are not counted.
    'guest_per_minute' => (int) env('BOT_GUEST_PER_MINUTE', 120),
];
