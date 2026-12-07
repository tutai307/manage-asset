<?php

namespace App\Console\Commands;

use App\Enums\Companion;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use RuntimeException;
use ZipArchive;

/**
 * AM-038: download Piper (MIT) for this operating system and the four companion voices. Run once
 * per machine, and in the deploy build. Files already present are kept.
 */
class InstallSpeech extends Command
{
    protected $signature = 'speech:install {--force : Download again even when the files exist}';

    protected $description = 'Download the Piper speech program and the companion voices';

    public function handle(): int
    {
        $this->installPiper();

        foreach (Companion::cases() as $companion) {
            $this->installVoice($companion->voice()['model']);
        }

        $this->components->info('Speech is ready. Run `php artisan speech:warm` to make the lesson clips.');

        return self::SUCCESS;
    }

    private function installPiper(): void
    {
        $binary = config('speech.piper_binary');

        if (File::exists($binary) && ! $this->option('force')) {
            $this->components->twoColumnDetail('Piper', 'already installed');

            return;
        }

        $url = config('speech.piper_release');
        $root = dirname($binary, 2);
        $archive = $root.'/'.basename($url);
        File::ensureDirectoryExists($root);

        $this->components->task('Downloading Piper', fn () => $this->download($url, $archive));

        $this->components->task('Unpacking Piper', function () use ($archive, $root) {
            if (str_ends_with($archive, '.zip')) {
                $zip = new ZipArchive;
                $zip->open($archive) === true || throw new RuntimeException('The Piper archive could not be opened.');
                $zip->extractTo($root);
                $zip->close();
            } else {
                // The system tar, not PharData: the archive's shared libraries are symlinks, and
                // PharData writes them as empty files, so Piper cannot load them.
                Process::run(['tar', '-xzf', $archive, '-C', $root])->throw();
            }

            File::delete($archive);

            return true;
        });

        if (PHP_OS_FAMILY !== 'Windows') {
            chmod($binary, 0755);
        }
    }

    private function installVoice(string $model): void
    {
        $target = config('speech.voices_path')."/{$model}.onnx";

        if (File::exists($target) && File::exists("{$target}.json") && ! $this->option('force')) {
            $this->components->twoColumnDetail($model, 'already installed');

            return;
        }

        // en_US-hfc_female-medium → en/en_US/hfc_female/medium/
        [$locale, $name, $quality] = explode('-', $model);
        $base = config('speech.voices_url').'/'.strtok($locale, '_')."/{$locale}/{$name}/{$quality}/{$model}.onnx";

        File::ensureDirectoryExists(dirname($target));

        $this->components->task("Downloading {$model}", function () use ($base, $target) {
            $this->download("{$base}.json", "{$target}.json");
            $this->download($base, $target);

            return true;
        });
    }

    private function download(string $url, string $target): bool
    {
        $partial = "{$target}.part";

        Http::timeout(600)->withOptions(['sink' => $partial])->get($url)->throw();
        File::move($partial, $target);

        return true;
    }
}
