# ADR-0008 — Speech is made on the server and cached as files

- **Status:** Accepted
- **Date:** 2026-12-06
- **Deciders:** delivery lead, customer (discovery Session 23)
- **Supersedes:** [ADR-0006](0006-in-page-voice-fallback.md)

## Context

The customer wants the student's chosen companion to read every word and sentence in the app, and
sound to play at once (AM-038, AM-039). Under ADR-0006 the companion voices ran inside the
student's browser: the first use of a voice downloaded about 60 MB, switching companions downloaded
another 60 MB, and each sentence was then made on the student's computer, taking seconds on school
machines. Speaker buttons outside the call used the browser's own voice, so they had another voice.

## Decision

1. Speech is made on the server by the **Piper** program (MIT) with the same four voice models as
   before (`App\Enums\Companion::voice()`), by `App\Services\Speech\PiperSynthesizer`.
2. Each clip is saved as a WAV file named after the cache version, the voice and the text
   (`config/speech.php` → `cache_path`). `GET /speech/{companion}?v=…&t=…` (signed-in users,
   `throttle:speech`) returns the saved clip, or makes it first; the response is cacheable for a
   year, so the browser keeps it too.
3. `php artisan speech:warm` makes the clips for all lesson text ahead of time (vocabulary, flashcard
   examples, grammar examples, sentence patterns, role-play opening lines, reading and listening
   passages) in batches, one Piper process per batch. AI replies and student text are made when
   first spoken.
4. A companion's character (higher or deeper) is baked into its clips by rewriting the WAV sample
   rate; the student's level speed is applied by the browser with the pitch kept.
5. The browser no longer synthesises speech: `@mintplex-labs/piper-tts-web` and the browser
   `speechSynthesis` path are removed. The flashcard page and the call screen prefetch the clips
   they are about to need.

## Options considered

**A. Server-side Piper with a file cache (chosen).** Free, no new provider, same voices. Text goes
only to our own server. Costs server CPU (once per text and voice) and disk space.

**B. Smaller in-browser models, preloaded after sign-in.** Still tens of megabytes per voice and
still slow on weak computers. Rejected.

**C. A paid cloud voice service.** More natural voices, but billed per character and the
conversation text would go to one more company. Rejected by the customer.

## Consequences

- Deploy: the build runs `php artisan speech:install` (downloads Piper for Linux and the four
  voices, about 270 MB; added to Railpack's build step in [railpack.json](../../../railpack.json))
  and, after migrations, `php artisan speech:warm`. Without the install step every clip fails with
  503 and the student sees `common.speech_failed`. The clip folder should be
  on a Railway volume so a deploy does not wipe it; warming is incremental and only makes missing
  clips.
- Disk: WAV is uncompressed (about 2.6 MB per minute of speech). All shipped lesson text in four
  voices is roughly 1 GB at most; clips are only made for companions in use when warming is limited
  with `--companion`.
- Changing a voice in `Companion::voice()` makes new file names automatically; raise
  `speech.version` to make browsers fetch clips again for any other reason.
- No student personal data reaches Piper: it receives the text and the voice only (asserted in
  `tests/Feature/Speech/SpeechTest.php`).
