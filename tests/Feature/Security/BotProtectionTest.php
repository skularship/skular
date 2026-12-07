<?php

use App\Models\User;

test('AI crawlers and scraping tools are refused on the web pages', function (string $agent) {
    $this->withHeader('User-Agent', $agent)
        ->get(route('home'))
        ->assertForbidden()
        ->assertHeader('X-Robots-Tag', 'noindex, noai, noimageai');
})->with([
    'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; GPTBot/1.2; +https://openai.com/gptbot)',
    'Mozilla/5.0 (compatible; ClaudeBot/1.0; +claudebot@anthropic.com)',
    'CCBot/2.0 (https://commoncrawl.org/faq/)',
    'Mozilla/5.0 (compatible; PerplexityBot/1.0)',
    'python-requests/2.32.3',
    'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/131.0.0.0 Safari/537.36',
]);

test('browsers, search engines, our own fetcher and the health probe pass', function (string $agent) {
    $this->withHeader('User-Agent', $agent)
        ->get(route('home'))
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noai, noimageai');
})->with([
    'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
    'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)',
    'Mozilla/5.0 (compatible; SkularBot/1.0; +https://skularship.com)',
]);

test('the health probe is never refused', function () {
    $status = $this->withHeader('User-Agent', 'python-requests/2.32.3')->get(route('health'))->status();

    expect($status)->not->toBe(403)->not->toBe(429);
});

test('guests are limited per minute while signed-in users are not', function () {
    config(['bots.guest_per_minute' => 3]);

    foreach (range(1, 3) as $i) {
        $this->get(route('home'))->assertOk();
    }

    $this->get(route('home'))->assertStatus(429)->assertHeader('Retry-After', '60');

    expect($this->actingAs(User::factory()->create())->get(route('home'))->status())->not->toBe(429);
});

test('the QA crawler passes only with the right staging token', function () {
    $headless = 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/131.0.0.0 Safari/537.36';

    $this->withHeaders(['User-Agent' => $headless, 'X-Skular-QA' => 'anything'])->get(route('home'))->assertForbidden();

    config(['bots.qa_token' => 'staging-secret', 'bots.guest_per_minute' => 1]);

    $this->withHeaders(['User-Agent' => $headless, 'X-Skular-QA' => 'wrong'])->get(route('home'))->assertForbidden();

    foreach (range(1, 3) as $i) {
        $this->withHeaders(['User-Agent' => $headless, 'X-Skular-QA' => 'staging-secret'])->get(route('home'))->assertOk();
    }
});

test('robots.txt asks AI crawlers to stay away but keeps search engines', function () {
    $robots = file_get_contents(public_path('robots.txt'));

    expect($robots)->toContain("User-agent: GPTBot\n")
        ->toContain("User-agent: ClaudeBot\n")
        ->toContain("User-agent: CCBot\n")
        ->not->toContain('User-agent: Googlebot');
});
