<?php

namespace App\Http\Controllers;

use App\Enums\Companion;
use App\Exceptions\SpeechUnavailableException;
use App\Http\Requests\SpeechRequest;
use App\Services\Speech\PiperSynthesizer;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SpeechController extends Controller
{
    /**
     * AM-038: a sentence in the companion's voice. The browser keeps the clip, so the same word
     * plays instantly from then on.
     */
    public function __invoke(SpeechRequest $request, Companion $companion, PiperSynthesizer $speech): BinaryFileResponse
    {
        try {
            $file = $speech->clip($companion, $request->text());
        } catch (SpeechUnavailableException $e) {
            Log::warning('Speech could not be made', ['companion' => $companion->value, 'error' => $e->getMessage()]);
            abort(503);
        }

        // The URL carries the voice, the text and the cache version, so its sound never changes.
        return response()->file($file, [
            'Content-Type' => 'audio/wav',
            'Cache-Control' => 'private, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
