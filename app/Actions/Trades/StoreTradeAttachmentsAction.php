<?php

declare(strict_types=1);

namespace App\Actions\Trades;

use App\Domain\Exceptions\InvalidTradeException;
use App\Models\Trade;
use App\Models\TradeAttachment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

final readonly class StoreTradeAttachmentsAction
{
    private const int MAX_PER_TRADE = 8;

    /**
     * Store uploaded screenshots on the private disk and attach them to a trade.
     *
     * @param  list<UploadedFile>  $files
     * @return list<TradeAttachment>
     */
    public function execute(Trade $trade, array $files): array
    {
        if ($files === []) {
            return [];
        }

        $existing = $trade->attachments()->count();

        if ($existing + count($files) > self::MAX_PER_TRADE) {
            throw InvalidTradeException::field(field: 'screenshots', message: sprintf('A trade can hold at most %d screenshots.', self::MAX_PER_TRADE));
        }

        $stored = [];

        foreach ($files as $index => $file) {
            $path = Storage::disk(name: 'local')->putFileAs(
                path: 'trades/' . $trade->id,
                file: $file,
                name: Str::ulid()->toBase32() . '.' . ($file->extension() ?: 'bin'),
            );

            if (!is_string($path)) {
                throw InvalidTradeException::field(field: 'screenshots', message: 'The screenshot could not be stored.');
            }

            try {
                $stored[] = $trade->attachments()->create([
                    'disk'          => 'local',
                    'path'          => $path,
                    'original_name' => Str::limit($file->getClientOriginalName(), 250, ''),
                    'mime_type'     => $file->getMimeType() ?: 'application/octet-stream',
                    'size'          => $file->getSize() ?: 0,
                    'sort_order'    => $existing + $index,
                ]);
            } catch (Throwable $exception) {
                Storage::disk(name: 'local')->delete(paths: $path);

                throw $exception;
            }
        }

        return $stored;
    }
}
