<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\TradeAttachment;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class TradeAttachmentController extends Controller
{
    /**
     * Stream a private screenshot to the authenticated user.
     */
    public function __invoke(TradeAttachment $attachment): StreamedResponse
    {
        abort_unless(
            Storage::disk(name: $attachment->disk)->exists(path: $attachment->path),
            code: 404,
        );

        return Storage::disk(name: $attachment->disk)->response(
            path: $attachment->path,
            name: $attachment->original_name,
            headers: [
                'Content-Type'  => $attachment->mime_type,
                'Cache-Control' => 'private, max-age=300',
            ],
        );
    }
}
