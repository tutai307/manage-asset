<?php

namespace App\Services\Speech;

use App\Enums\Companion;
use App\Exceptions\SpeechUnavailableException;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

/**
 * Turns English text into a companion's voice with Piper, on the server.
 *
 * Every clip is kept as a WAV file named after the voice and the text, so a word is made once and
 * then served to every student as a plain file. Only lesson text and the companion's own lines are
 * read — never a student's name or account.
 */
class PiperSynthesizer
{
    /**
     * Seconds of silence put before and after every clip. Piper starts on the first sound, and a
     * browser or speaker that is just waking up drops the first tenth of a second — "school"
     * came out as "ool". Silence absorbs that instead of the word.
     */
    public const LEAD_SILENCE = 0.3;

    public const TAIL_SILENCE = 0.15;

    /**
     * Text as it is spoken and cached: emphasis markers and extra spaces do not make a new clip.
     */
    public static function normalize(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', str_replace('**', '', $text)));
    }

    /**
     * The clip for this text, made now if it does not exist yet.
     *
     * @throws SpeechUnavailableException
     */
    public function clip(Companion $companion, string $text): string
    {
        $text = self::normalize($text);
        $file = $this->cacheFile($companion, $text);

        if (! File::exists($file)) {
            $this->synthesize($companion, [$text => $file], config('speech.timeout'));
        }

        return $file;
    }

    /**
     * Make every clip that is missing, in batches, so students never wait for them.
     *
     * @param  iterable<string>  $texts
     * @return int how many clips were made
     *
     * @throws SpeechUnavailableException
     */
    public function warm(Companion $companion, iterable $texts): int
    {
        $missing = [];

        foreach ($texts as $text) {
            $text = self::normalize($text);

            if ($text === '' || mb_strlen($text) > config('speech.max_characters')) {
                continue;
            }

            $file = $this->cacheFile($companion, $text);

            if (! File::exists($file)) {
                $missing[$text] = $file;
            }
        }

        foreach (array_chunk($missing, 200, true) as $batch) {
            $this->synthesize($companion, $batch, config('speech.batch_timeout'));
        }

        return count($missing);
    }

    public function cacheFile(Companion $companion, string $text): string
    {
        $voice = $companion->voice();
        $key = sha1(implode('|', [config('speech.version'), $voice['model'], $voice['lengthScale'], $voice['pitch'], $text]));

        return config('speech.cache_path')."/{$companion->value}/".substr($key, 0, 2)."/{$key}.wav";
    }

    public function modelFile(Companion $companion): string
    {
        return config('speech.voices_path').'/'.$companion->voice()['model'].'.onnx';
    }

    /**
     * Run Piper once for every text in the batch. Each clip is written next to its final name and
     * moved into place only when complete, so a half-written file is never served.
     *
     * @param  array<string, string>  $files  text => final file
     *
     * @throws SpeechUnavailableException
     */
    private function synthesize(Companion $companion, array $files, int $timeout): void
    {
        $binary = config('speech.piper_binary');
        $model = $this->modelFile($companion);

        if (! File::exists($binary) || ! File::exists($model)) {
            throw new SpeechUnavailableException('Piper or the voice is not installed. Run `php artisan speech:install`.');
        }

        $lines = [];
        $temporary = [];

        foreach ($files as $text => $file) {
            File::ensureDirectoryExists(dirname($file));
            $temporary[$file] = $file.'.'.Str::random(8).'.part';
            $lines[] = json_encode(['text' => $text, 'output_file' => $temporary[$file]], JSON_UNESCAPED_UNICODE);
        }

        $voice = $companion->voice();

        $result = Process::path(dirname($binary))
            ->timeout($timeout)
            ->input(implode("\n", $lines)."\n")
            ->run([$binary, '--model', $model, '--length_scale', (string) $voice['lengthScale'], '--json-input']);

        $failed = 0;

        foreach ($temporary as $file => $part) {
            // A WAV header alone is 44 bytes: anything that small holds no sound.
            if (! File::exists($part) || File::size($part) <= 44) {
                File::delete($part);
                $failed++;

                continue;
            }

            $this->finishClip($part, $voice['pitch']);
            File::move($part, $file);
        }

        if ($failed > 0) {
            throw new SpeechUnavailableException("Piper could not read {$failed} text(s): ".Str::limit($result->errorOutput(), 300));
        }
    }

    /**
     * Pad the clip with silence at both ends, and raise or lower the voice by declaring a different
     * sample rate in the header — the same effect as playing a record faster or slower, which gives
     * each companion its character for free. Anything but plain PCM is left as Piper wrote it.
     */
    private function finishClip(string $file, float $pitch): void
    {
        $wav = File::get($file);

        if (strlen($wav) < 44 || ! str_starts_with($wav, 'RIFF') || substr($wav, 8, 4) !== 'WAVE') {
            return;
        }

        $format = null;
        $samples = null;

        for ($offset = 12; $offset + 8 <= strlen($wav);) {
            $chunk = substr($wav, $offset, 4);
            $size = unpack('V', substr($wav, $offset + 4, 4))[1];

            if ($chunk === 'fmt ') {
                $format = substr($wav, $offset + 8, $size);
            } elseif ($chunk === 'data') {
                $samples = substr($wav, $offset + 8, $size);
                break;
            }

            $offset += 8 + $size + ($size % 2);
        }

        if ($format === null || $samples === null || strlen($format) < 16) {
            return;
        }

        $fmt = unpack('vtag/vchannels/Vrate/Vbytes/valign/vbits', $format);

        if ($fmt['tag'] !== 1 || $fmt['align'] < 1) {
            return;
        }

        $silence = fn (float $seconds) => str_repeat("\0", (int) round($fmt['rate'] * $seconds) * $fmt['align']);
        $samples = $silence(self::LEAD_SILENCE).$samples.$silence(self::TAIL_SILENCE);
        $rate = (int) round($fmt['rate'] * $pitch);

        File::put($file, 'RIFF'.pack('V', 36 + strlen($samples)).'WAVEfmt '
            .pack('VvvVVvv', 16, 1, $fmt['channels'], $rate, $rate * $fmt['align'], $fmt['align'], $fmt['bits'])
            .'data'.pack('V', strlen($samples)).$samples);
    }
}
