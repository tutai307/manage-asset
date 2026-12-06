<?php

/*
 * AM-038: every sentence read aloud is made on the server by Piper, cached as a file, and played by
 * the browser as ordinary audio. See docs/architecture/adr/0008-server-side-speech.md.
 */

$windows = PHP_OS_FAMILY === 'Windows';

return [

    // The Piper program and the voice models, as `php artisan speech:install` lays them out.
    'piper_binary' => env('SPEECH_PIPER_BINARY', storage_path('app/piper/piper/'.($windows ? 'piper.exe' : 'piper'))),
    'voices_path' => env('SPEECH_VOICES_PATH', storage_path('app/piper/voices')),

    // Finished clips. On Railway this folder sits on a volume, so a deploy does not wipe it.
    'cache_path' => env('SPEECH_CACHE_PATH', storage_path('app/speech')),

    // Raise to make every browser fetch the clips again, e.g. after a voice changed.
    'version' => 2,

    // Longest text one request may read: a listening passage, never an essay.
    'max_characters' => 2000,

    // Seconds Piper may take for one clip, and for one batch while warming the cache.
    'timeout' => 60,
    'batch_timeout' => 900,

    // Where `speech:install` downloads Piper and the voices from.
    'piper_release' => 'https://github.com/rhasspy/piper/releases/download/2023.11.14-2/'
        .($windows ? 'piper_windows_amd64.zip' : 'piper_linux_x86_64.tar.gz'),
    'voices_url' => 'https://huggingface.co/rhasspy/piper-voices/resolve/v1.0.0',

];
