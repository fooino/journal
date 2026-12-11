<?php

declare(strict_types=1);

use App\Livewire\Trades\Attachments;
use App\Models\Account;
use App\Models\Symbol;
use App\Models\Trade;
use App\Models\TradeAttachment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

test('multiple screenshots can be attached to a trade and removed', function (): void {
    Storage::fake('local');

    $trade = Trade::factory()->create([
        'account_id' => Account::factory(),
        'symbol_id'  => Symbol::factory()->gold(),
    ]);

    $first = UploadedFile::fake()->image('chart-one.png', 1200, 800);
    $second = UploadedFile::fake()->image('chart-two.png', 1200, 800);

    Livewire::test(Attachments::class, ['trade' => $trade])
        ->set('screenshots', [$first, $second])
        ->call('add')
        ->assertHasNoErrors();

    expect(TradeAttachment::query()->count())->toBe(2)
        ->and(Storage::disk('local')->allFiles('trades/' . $trade->id))->toHaveCount(2);

    $attachment = TradeAttachment::query()->firstOrFail();
    Storage::disk('local')->assertExists($attachment->path);

    $this->actingAs(User::factory()->create())
        ->get($attachment->url())
        ->assertOk();

    Livewire::test(Attachments::class, ['trade' => $trade])
        ->call('delete', $attachment->id)
        ->assertHasNoErrors();

    expect(TradeAttachment::query()->count())->toBe(1)
        ->and(Storage::disk('local')->exists($attachment->path))->toBeFalse();
});
