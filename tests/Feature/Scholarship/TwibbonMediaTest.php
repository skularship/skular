<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * QA crawl 2026-12-08: twibbon frames and results are served through the app (no storage:link), a result only to its
 * owner.
 */
beforeEach(function () {
    Storage::fake('public');
    $this->mentee = User::factory()->profiled()->create();
    Storage::disk('public')->put('twibbon/templates/frame.png', UploadedFile::fake()->image('frame.png')->getContent());
    Storage::disk('public')->put("twibbon/results/{$this->mentee->id}-1-abcdefgh.png", UploadedFile::fake()->image('r.png')->getContent());
});

test('a frame and the mentee own result are served with an image type', function () {
    $this->actingAs($this->mentee)->get(route('twibbon.media', ['path' => 'twibbon/templates/frame.png']))
        ->assertOk()->assertHeader('Content-Type', 'image/png');
    $this->actingAs($this->mentee)->get(route('twibbon.media', ['path' => "twibbon/results/{$this->mentee->id}-1-abcdefgh.png"]))
        ->assertOk();
});

test('another mentee result, other folders and path tricks are 404', function () {
    $other = User::factory()->profiled()->create();

    $this->actingAs($other)->get(route('twibbon.media', ['path' => "twibbon/results/{$this->mentee->id}-1-abcdefgh.png"]))->assertNotFound();
    $this->actingAs($this->mentee)->get('/media/twibbon/twibbon/templates/..%2F..%2F.env')->assertNotFound();
    $this->actingAs($this->mentee)->get('/media/twibbon/vault/secret.png')->assertNotFound();
});
