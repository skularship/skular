<?php

use App\Contracts\StepVideoServiceInterface;
use App\Models\StepVideo;
use App\Models\User;

test('step videos are grouped into classes in order and play inside Skular', function () {
    $user = User::factory()->create();
    StepVideo::query()->create(['step_key' => 'esai', 'series' => 'Kelas esai', 'title' => 'Bagian 2', 'video_url' => 'https://youtu.be/bbbbbbbbbbb', 'position' => 2]);
    StepVideo::query()->create(['step_key' => 'esai', 'series' => 'Kelas esai', 'title' => 'Bagian 1', 'video_url' => 'https://youtu.be/aaaaaaaaaaa', 'position' => 1]);
    StepVideo::query()->create(['step_key' => 'esai', 'title' => 'Mati', 'video_url' => 'https://youtu.be/ccccccccccc', 'is_active' => false]);

    $groups = app(StepVideoServiceInterface::class)->forStep($user, 'esai');

    expect($groups)->toHaveCount(1)
        ->and($groups[0]['series'])->toBe('Kelas esai')
        ->and(array_column($groups[0]['videos'], 'title'))->toBe(['Bagian 1', 'Bagian 2'])
        ->and($groups[0]['videos'][0]['embed'])->toBe('https://www.youtube-nocookie.com/embed/aaaaaaaaaaa?rel=0');
});

test('a Pro step video never sends its link to a non-Pro mentee', function () {
    config(['pricing.enabled' => true]);
    $user = User::factory()->create();
    StepVideo::query()->create(['step_key' => 'esai', 'title' => 'Rahasia', 'video_url' => 'https://youtu.be/ddddddddddd', 'is_pro' => true]);

    $video = app(StepVideoServiceInterface::class)->forStep($user, 'esai')[0]['videos'][0];

    expect($video['locked'])->toBeTrue()
        ->and($video['embed'])->toBeNull()
        ->and($video['url'])->toBe('');
});

test('a step without a video shows its placeholder class until a real video is added', function () {
    $videos = app(StepVideoServiceInterface::class);

    expect($videos->placeholderFor('esai'))->toBe(config('journey.videos.placeholders.esai'));

    config(['journey.videos.placeholders.esai' => '-']);
    expect($videos->placeholderFor('esai'))->toBeNull();

    config(['journey.videos.placeholders.esai' => 'Kelas esai']);
    StepVideo::query()->create(['step_key' => 'esai', 'title' => 'Bagian 1', 'video_url' => 'https://youtu.be/aaaaaaaaaaa']);
    app()->forgetInstance(StepVideoServiceInterface::class);

    expect(app(StepVideoServiceInterface::class)->placeholderFor('esai'))->toBeNull();

    config(['journey.videos.placeholders_enabled' => false]);
    expect(app(StepVideoServiceInterface::class)->placeholderFor('berkas'))->toBeNull();
});
