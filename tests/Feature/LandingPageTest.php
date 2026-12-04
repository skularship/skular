<?php

use App\Enums\AiScoreLabel;

test('the landing page still answers on the home route', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Skular');
});

test('every landing section keeps an anchor for the navigation', function () {
    $response = $this->get(route('home'))->assertOk();

    foreach (['manfaat', 'cara-kerja', 'cek-kesiapan', 'persiapan', 'mulai'] as $anchor) {
        $response->assertSee('id="'.$anchor.'"', false);
    }

    $response->assertSee('href="#cek-kesiapan"', false)
        ->assertSee('id="landing-mobile-menu"', false);
});

test('the hero headline keeps a single h1 and the positioning line', function () {
    $content = $this->get(route('home'))->assertOk()->content();

    // Heading lines are wrapped in spans for the entrance animation, so
    // compare the readable text instead of the raw markup.
    $text = preg_replace('/\s+/', ' ', strip_tags($content));

    expect(substr_count($content, '<h1'))->toBe(1)
        ->and($text)->toContain('Sekali siap untuk banyak beasiswa.')
        ->and($text)->toContain('Dari bingung sampai submit, untuk beberapa beasiswa sekaligus.')
        ->and($content)->toContain('Satu kali persiapan untuk banyak beasiswa.')
        ->and($content)->toContain('Informasi Beasiswa')
        ->and($content)->toContain('Step-by-step Daftar');
});

test('the hero keeps one message and never claims a higher pass rate', function () {
    $content = $this->get(route('home'))->assertOk()->content();

    expect($content)->toContain('sk-draw')
        ->and($content)->toContain('Mulai gratis, langkah demi langkah.')
        ->and($content)->not->toContain('sk-rotator');

    // Skular has no data behind a higher pass rate, so the hero never claims one.
    expect(strtolower($content))->not->toContain('peluang lolos');
});

test('the five steps follow the mentee lane and the comparison only names real features', function () {
    $response = $this->get(route('home'))->assertOk();

    $response->assertSee('id="langkah"', false)
        ->assertSee('id="beda"', false)
        ->assertSee('Lima langkah, satu lintasan')
        ->assertSee('Kenapa Skular berbeda')
        ->assertSee('kamu tulis ulang dengan gayamu');

    foreach (['Isi Profil Diri', 'Pilih beasiswa', 'Kenali diri', 'Siapkan jalur', 'Daftar &amp; lapor'] as $step) {
        $response->assertSee($step, false);
    }

    // ESTAFET pitch claims that Skular does not offer are left out.
    foreach (['ESTAFET', 'membimbing angkatan', 'Coba prototype'] as $claim) {
        $response->assertDontSee($claim);
    }
});

test('the how-it-works stage shows all four steps with labels instead of scores', function () {
    $content = $this->get(route('home'))->content();

    // The pinned desktop stage and the phone card list both render the four steps.
    foreach (['Isi Profil Diri sekali', 'Informasi Beasiswa', 'Step-by-step Daftar', 'Submit di situs resmi'] as $title) {
        expect(substr_count($content, $title))->toBeGreaterThanOrEqual(2);
    }

    // The fact strip (marquee) was replaced by this stage.
    expect($content)->not->toContain('sk-marquee')
        ->and($content)->toContain('Kenapa cocok')
        ->and($content)->not->toMatch('/\b\d{2}\s*\/\s*100\b/');
});

test('the landing page shows no invented statistics or numeric scores', function () {
    $content = $this->get(route('home'))->content();

    foreach (['92%', '62%', '67%', 'Skor 88', 'Skor rubrik', '24/7'] as $invented) {
        expect($content)->not->toContain($invented);
    }
});

test('practice feedback is explained with the mentee labels', function () {
    $response = $this->get(route('home'))->assertOk();

    foreach (AiScoreLabel::cases() as $label) {
        $response->assertSee($label->label());
    }
});

test('the scholarship disclaimer is shown', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('tidak berafiliasi dengan penyelenggara beasiswa mana pun')
        ->assertSee('selalu gratis dan dilakukan di situs resmi penyelenggaranya')
        ->assertSee('data-test="landing-disclaimer"', false);
});

test('the calls to action point at the real authentication routes', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee(route('register'), false)
        ->assertSee(route('login'), false);
});

test('the preview panels are labelled as illustrations instead of real data', function () {
    $response = $this->get(route('home'))->assertOk();

    $response->assertSee('Ilustrasi tampilan')
        ->assertSee('Ilustrasi');
});

test('the landing page makes no guarantee about winning a scholarship', function () {
    $content = strtolower($this->get(route('home'))->content());

    foreach (['dijamin', 'pasti lolos', 'jaminan lolos', 'tingkat kelulusan', 'testimoni'] as $claim) {
        expect($content)->not->toContain($claim);
    }
});
