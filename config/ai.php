<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default AI Provider Names
    |--------------------------------------------------------------------------
    |
    | Here you may specify which of the AI providers below should be the
    | default for AI operations when no explicit provider is provided
    | for the operation. This should be any provider defined below.
    |
    */

    'default' => 'openrouter',
    'default_for_images' => 'gemini',
    'default_for_audio' => 'openai',
    'default_for_transcription' => 'openai',
    'default_for_embeddings' => 'openrouter',
    'default_for_reranking' => 'cohere',
    'default_for_classification' => 'typesafe',

    /*
    |--------------------------------------------------------------------------
    | AI Mentor Chat Quota
    |--------------------------------------------------------------------------
    |
    | How many questions a mentee may send to the language model through the
    | AI Mentor chat of a single module. Suggested questions that already
    | carry an admin-written answer are shown without the model and do not
    | count. A failed model call never consumes the quota.
    |
    */

    'module_chat' => [
        'limit' => (int) env('AI_MODULE_CHAT_LIMIT', 5),
    ],

    /*
    |--------------------------------------------------------------------------
    | Hidden Reasoning (QC 2026-12-05)
    |--------------------------------------------------------------------------
    |
    | Every Skular agent asks OpenRouter to skip the model's hidden reasoning
    | (App\Ai\Concerns\ControlsReasoning). Live check: one request took 32 s
    | with ~5.600 reasoning tokens and 5-8 s without, so the 40-60 s request
    | budgets were hit at random. Turn on only after measuring the budgets.
    |
    */

    'reasoning' => [
        'enabled' => (bool) env('AI_REASONING_ENABLED', false),
        // OpenRouter routing between hosts of the same model: throughput | latency | price | '' (OpenRouter default).
        'provider_sort' => env('AI_PROVIDER_SORT', 'throughput'),
        // Cost guard (2026-12-08): throughput routing kept picking hosts ~2.5x pricier than the cheapest
        // equally fast one. OpenRouter skips hosts above these prices (USD per 1M tokens). Empty = no cap.
        'max_price' => [
            'prompt' => env('AI_MAX_PRICE_PROMPT', 0.15),
            'completion' => env('AI_MAX_PRICE_COMPLETION', 0.70),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Scholarship Analysis
    |--------------------------------------------------------------------------
    |
    | A scholarship the team only entered facts for ("Hanya informasi") is
    | studied by the AI the first time a mentee picks it: it proposes the
    | special selection steps, saved at once and checked later by the team.
    | One analysis per scholarship at a time (cache lock); a failed one may
    | be retried after `retry_after_minutes`.
    |
    */

    'scholarship_analysis' => [
        'enabled' => (bool) env('AI_SCHOLARSHIP_ANALYSIS', true),
        'max_steps' => 8,
        'lock_seconds' => 90,
        'retry_after_minutes' => 10,
        // Keputusan Farhan 2026-12-08: no stages from general knowledge (no source) unless the team turns this on.
        'fallback_agent' => (bool) env('AI_SCHOLARSHIP_ANALYSIS_FALLBACK', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Scholarship Research (revisi 2026-12-06)
    |--------------------------------------------------------------------------
    |
    | When a mentee opens a scholarship, the AI reads the official page
    | (scholarships.link) and lists the berkas checklist, the sources and the
    | official files (guidebook, juknis). Any mentee may refresh it once a week
    | per scholarship; a mentee who reported wrong info gets one extra refresh
    | that reads their report. A closed tab does not stop a run (ignore_user_abort).
    |
    */

    'scholarship_research' => [
        'enabled' => (bool) env('AI_SCHOLARSHIP_RESEARCH', true),
        'refresh_days' => 7,
        'lock_seconds' => 150,
        'retry_after_minutes' => 10,
        // Page fetch (8s) + extra pages (5s) + one deeper page (5s) + agent timeout (35s) must stay under the 60s
        // request limit. With hidden reasoning off (ai.reasoning) a run takes ~10-15s.
        'page_timeout_seconds' => 8,
        // Full text kept per source (for the quote check and for picking the relevant lines).
        'page_chars' => 40000,
        // Revisi 2026-12-05: up to this many requirement/guide pages on the same site are read too (in parallel,
        // within page_timeout + this timeout + agent timeout < 60s).
        'extra_pages' => 2,
        // QC 2026-12-05: then at most this many pages one link further, only when their address names the
        // requirements (e.g. Who can apply -> /guidance/eligibility/), also within the budget above.
        'deep_pages' => 1,
        'extra_page_timeout_seconds' => 5,
        'extra_page_chars' => 20000,
        // Revisi 2026-12-05 malam (efisiensi): only the relevant lines of each source go into the prompt
        // (requirements, documents, stages, schedule), at most this many characters (~1.5k / ~0.8k tokens).
        'prompt_chars' => 6000,
        'extra_prompt_chars' => 3000,
        'max_documents' => 12,
        'max_stages' => 7,
        'max_files' => 6,
        // Data beasiswa 2026-12-08: scholarships researched per night by `scholarships:research` (never opened ones
        // first). One run is one small text-model call per scholarship; check the provider bill before raising it.
        'backfill_per_run' => (int) env('AI_SCHOLARSHIP_BACKFILL_PER_RUN', 25),
        // Riset massal (keputusan Farhan 2026-12-08: "cukup 1 kali riset tapi maksimal"): the nightly job studies each
        // scholarship ONCE with this bigger budget (more pages, the official booklet PDF, a longer agent timeout; it
        // runs in the console, so the 60 s web limit does not apply), then never again unless the team asks
        // (`--all`, `--id`). A site that keeps failing is tried at most `max_attempts` nights. Check the provider bill
        // before raising the budget: a booklet adds roughly 3k prompt tokens per scholarship, once.
        'deep' => [
            'extra_pages' => 4,
            'deep_pages' => 2,
            'extra_page_chars' => 30000,
            'prompt_chars' => 9000,
            'extra_prompt_chars' => 4000,
            'booklets' => 2,
            'booklet_pages' => 40,
            'booklet_chars' => 60000,
            'booklet_prompt_chars' => 12000,
            'booklet_timeout_seconds' => 20,
            'booklet_max_bytes' => 15000000,
            // Poppler's pdftotext (apt install poppler-utils); without it the booklets are skipped.
            'pdftotext' => env('PDFTOTEXT_PATH', 'pdftotext'),
            'agent_timeout_seconds' => 120,
            'max_attempts' => 2,
        ],
        // Riset multi-sumber (permintaan Farhan 2026-12-09, "jangan cuma cari dari 1 laman ... akurat dan
        // akuntabel"): in the one-time deep research only, an internet search (OpenRouter web plugin, about USD 0.02
        // per search) finds up to `pages` independent pages (campus, government, news) that are read as comparison
        // sources W1..Wn. They never add berkas, stages or eligibility (official sources only); they only cross-check
        // the funding amount: an amount is kept when an official source states it, or when at least
        // `min_confirmations` different sites state the same number.
        'cross_check' => [
            'enabled' => (bool) env('AI_RESEARCH_CROSS_CHECK', true),
            'web_results' => 6,
            'pages' => 3,
            'page_chars' => 20000,
            'prompt_chars' => 2500,
            'min_confirmations' => 2,
        ],
        // Booklet (keputusan Farhan 2026-12-08 malam, Beasiswa Garuda): the newest booklet or last year's from the
        // official site; else an internet search for "booklet beasiswa {nama} {tahun lalu}" through OpenRouter's web
        // search plugin (about USD 0.02 per search at 5 results, once per scholarship per `search_every_days`; check
        // the provider bill before raising it); else mentees upload it (`uploads_per_day` per mentee).
        'booklet' => [
            'web_search' => (bool) env('AI_BOOKLET_WEB_SEARCH', true),
            'web_results' => 5,
            'search_every_days' => 30,
            'uploads_per_day' => 3,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Caching
    |--------------------------------------------------------------------------
    |
    | Below you may configure caching strategies for AI related operations
    | such as embedding generation. You are free to adjust these values
    | based on your application's available caching stores and needs.
    |
    */

    // P4 2026-12-08 (objektif 5): `php artisan ai:eval` (cases in database/data/ai-eval) must pass at least this share
    // of cases before a prompt or model change is released. The model itself still comes only from providers below.
    'eval' => [
        'min_pass_percent' => (int) env('AI_EVAL_MIN_PASS_PERCENT', 80),
    ],

    'caching' => [
        'embeddings' => [
            'cache' => false,
            'store' => env('CACHE_STORE', 'database'),
            'individually' => true,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | AI Providers
    |--------------------------------------------------------------------------
    |
    | Below are each of your AI providers defined for this application. Each
    | represents an AI provider and API key combination which can be used
    | to perform tasks like text, image, and audio creation via agents.
    |
    */

    'providers' => [
        'anthropic' => [
            'driver' => 'anthropic',
            'key' => env('ANTHROPIC_API_KEY'),
            'url' => env('ANTHROPIC_URL', 'https://api.anthropic.com/v1'),
        ],

        'azure' => [
            'driver' => 'azure',
            'key' => env('AZURE_OPENAI_API_KEY'),
            'url' => env('AZURE_OPENAI_URL'),
            'api_version' => env('AZURE_OPENAI_API_VERSION', '2025-04-01-preview'),
            'deployment' => env('AZURE_OPENAI_DEPLOYMENT', 'gpt-6-sol'),
            'embedding_deployment' => env('AZURE_OPENAI_EMBEDDING_DEPLOYMENT', 'text-embedding-3-small'),
            'image_deployment' => env('AZURE_OPENAI_IMAGE_DEPLOYMENT', 'gpt-image-2.5-flare'),
            'store' => env('AZURE_OPENAI_STORE', true),
        ],

        'bedrock' => [
            'driver' => 'bedrock',
            'region' => env('AWS_BEDROCK_REGION', 'us-east-1'),
            'key' => env('AWS_BEARER_TOKEN_BEDROCK'),
            'access_key_id' => env('AWS_ACCESS_KEY_ID'),
            'secret_access_key' => env('AWS_SECRET_ACCESS_KEY'),
            'session_token' => env('AWS_SESSION_TOKEN'),
            'use_default_credential_provider' => env('AWS_USE_DEFAULT_CREDENTIALS', true),
            'assume_role' => [
                'arn' => env('AWS_BEDROCK_ASSUME_ROLE_ARN'),
                'session_name' => env('AWS_BEDROCK_ASSUME_ROLE_SESSION_NAME'),
                'duration_seconds' => env('AWS_BEDROCK_ASSUME_ROLE_DURATION_SECONDS'),
                'external_id' => env('AWS_BEDROCK_ASSUME_ROLE_EXTERNAL_ID'),
            ],
        ],

        'cohere' => [
            'driver' => 'cohere',
            'key' => env('COHERE_API_KEY'),
        ],

        'deepseek' => [
            'driver' => 'deepseek',
            'key' => env('DEEPSEEK_API_KEY'),
        ],

        'eleven' => [
            'driver' => 'eleven',
            'key' => env('ELEVENLABS_API_KEY'),
        ],

        'gemini' => [
            'driver' => 'gemini',
            'key' => env('GEMINI_API_KEY'),
            'url' => env('GEMINI_URL', 'https://generativelanguage.googleapis.com/v1beta/'),
        ],

        'groq' => [
            'driver' => 'groq',
            'key' => env('GROQ_API_KEY'),
        ],

        'jina' => [
            'driver' => 'jina',
            'key' => env('JINA_API_KEY'),
        ],

        'mistral' => [
            'driver' => 'mistral',
            'key' => env('MISTRAL_API_KEY'),
        ],

        'ollama' => [
            'driver' => 'ollama',
            'key' => env('OLLAMA_API_KEY', ''),
            'url' => env('OLLAMA_URL', 'http://localhost:11434'),
        ],

        'openai' => [
            'driver' => 'openai',
            'key' => env('OPENAI_API_KEY'),
            'url' => env('OPENAI_URL', 'https://api.openai.com/v1'),
            'store' => env('OPENAI_STORE', true),
        ],

        'openai-compatible' => [
            'driver' => 'openai-compatible',
            'url' => env('OPENAI_COMPATIBLE_URL'),
            'key' => env('OPENAI_COMPATIBLE_API_KEY'),
        ],

        'openrouter' => [
            'driver' => 'openrouter',
            'key' => env('OPENROUTER_API_KEY'),
            'models' => [
                'text' => [
                    'default' => 'deepseek/deepseek-v4.1-flash',
                    // Optional stronger model for the scholarship analysis ("Tahapan khusus"). Empty = default.
                    'analysis' => env('AI_ANALYSIS_MODEL'),
                ],
                'embeddings' => [
                    'default' => 'nvidia/nemotron-3-embed-1b:free',
                ],
            ],
        ],

        'typesafe' => [
            'driver' => 'typesafe',
            'key' => env('TYPESAFE_API_KEY'),
        ],

        'voyageai' => [
            'driver' => 'voyageai',
            'key' => env('VOYAGEAI_API_KEY'),
        ],

        'xai' => [
            'driver' => 'xai',
            'key' => env('XAI_API_KEY'),
        ],
    ],

];
