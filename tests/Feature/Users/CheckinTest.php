<?php

declare(strict_types=1);

use App\Models\Station;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// ─── Property 14：签到每日唯一性 ─────────────────────────────────────────────

test('Property 14: first checkin of the day succeeds and increases balance', function () {
    $station = Station::firstOrCreate(
        ['id' => 1],
        ['name' => '主站', 'domain' => 'localhost', 'is_active' => true, 'checkin_reward' => '0.02']
    );

    $user = User::factory()->create([
        'station_id' => $station->id,
        'balance'    => '0.00',
    ]);

    $this->actingAs($user)
        ->post('/user/checkin')
        ->assertJson(['success' => true]);

    $user->refresh();
    expect($user->balance)->toBe('0.02');
});

test('Property 14: second checkin on same day is rejected', function () {
    $station = Station::firstOrCreate(
        ['id' => 1],
        ['name' => '主站', 'domain' => 'localhost', 'is_active' => true, 'checkin_reward' => '0.02']
    );

    $user = User::factory()->create([
        'station_id' => $station->id,
        'balance'    => '0.00',
    ]);

    $this->actingAs($user)->post('/user/checkin');

    // 第二次签到应被拒绝
    $response = $this->actingAs($user)->post('/user/checkin');
    $response->assertStatus(422);
    $response->assertJson(['success' => false]);

    $user->refresh();
    // 余额只增加了一次
    expect($user->balance)->toBe('0.02');
});
