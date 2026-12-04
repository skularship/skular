<?php

use App\Enums\AiScoreLabel;

test('the landing page still answers on the home route', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Skular');
});

test('every landing section keeps an anchor for the quick-link bar', function () {
    $response = $this->get(route('home'))->assertOk();

    foreach (['beranda', 'manfaat', 'cara-kerja', 'beda', 'cek-kesiapan', 'mulai'] as $anchor) {
        $response->assertSee('id="'.$anchor.'"', false);
    }

    $response->assertSee('href="#cek-kesiapan"', false)
        ->assertSee('id="landing-mobile-menu"', false)
        ->assertSee('data-test="landing-nav"', false)
        ->assertSee('sk-nav', false);
});

test('the hero keeps a single h1 with one message and two stacked actions', function () {
    $content = $this->get(route('home'))->assertOk()->content();

    // Heading lines are wrapped in spans for the entrance animation, so
    // compare the readable text instead of the raw markup.
    $text = preg_replace('/\s+/', ' ', strip_tags($content));

    expect(substr_count($content, '<h1'))->toBe(1)
        ->and($text)->toContain('Satu persiapan, banyak beasiswa.')
        ->and($text)->toContain('Cara seru dan terarah buat siap daftar lebih banyak beasiswa, lebih cepat.')
        ->and($text)->toContain('Mulai sekarang')
        ->and($text)->toContain('Aku sudah punya akun');
});

test('the three steps carry the message without claiming a higher pass rate', function () {
    $response = $this->get(route('home'))->assertOk();
    $content = $response->content();

    foreach (['Temukan beberapa beasiswa yang pas buatmu', 'Siapkan berkasnya bareng kami', 'Latihan sampai pede wawancara'] as $step) {
        $response->assertSee($step);
    }

    expect(substr_count($content, 'data-test="landing-step"'))->toBe(3)
        ->and($content)->toContain('Makin banyak pintu yang kamu ketuk, makin banyak yang bisa terbuka.');

    // Skular has no data behind a higher pass rate, so the page never claims one.
    expect(strtolower($content))->not->toContain('peluang lolos');
});

test('cara kerja and bedanya stay near the bottom and only name real features', function () {
    $response = $this->get(route('home'))->assertOk();
    $content = $response->content();

    $response->assertSee('Lima langkah, satu lintasan')
        ->assertSee('Kenapa Skular beda')
        ->assertSee('kamu tulis ulang dengan gayamu');

    foreach (['Jejak pengalaman', 'SWOT &amp; Ikigai', 'Rancang kontribusi', 'Susun esai', 'Latihan wawancara'] as $step) {
        $response->assertSee($step, false);
    }

    // The three steps come first, the how-it-works and the comparison after them.
    expect(strpos($content, 'id="manfaat"'))->toBeLessThan(strpos($content, 'id="cara-kerja"'))
        ->and(strpos($content, 'id="cara-kerja"'))->toBeLessThan(strpos($content, 'id="beda"'));

    // ESTAFET pitch claims that Skular does not offer are left out.
    foreach (['ESTAFET', 'membimbing angkatan', 'Coba prototype'] as $claim) {
        $response->assertDontSee($claim);
    }
});

test('the landing page has no price section and no numeric score', function () {
    config(['pricing.enabled' => true]);

    $content = $this->get(route('home'))->assertOk()->content();

    expect($content)->not->toContain('id="harga"')
        ->and($content)->not->toContain('sk-marquee')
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

test('the landing page makes no guarantee about winning a scholarship', function () {
    $content = strtolower($this->get(route('home'))->content());

    foreach (['dijamin', 'pasti lolos', 'jaminan lolos', 'tingkat kelulusan', 'testimoni'] as $claim) {
        expect($content)->not->toContain($claim);
    }
});
