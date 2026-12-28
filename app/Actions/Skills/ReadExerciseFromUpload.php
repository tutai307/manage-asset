<?php

namespace App\Actions\Skills;

use App\Enums\ExerciseSource;
use App\Enums\QuestionType;
use App\Enums\SkillType;
use App\Enums\TopicStatus;
use App\Exceptions\AiUnavailableException;
use App\Exceptions\NothingToReadException;
use App\Models\CurriculumUnit;
use App\Models\ExerciseQuestion;
use App\Models\SkillExercise;
use App\Models\User;
use App\Services\Ai\OpenRouterClient;
use App\Services\Uploads\TestFileStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class ReadExerciseFromUpload
{
    /** Skills a test can be read into. Writing tasks are short enough to type. */
    public const SKILLS = [SkillType::Language, SkillType::Reading, SkillType::Listening];

    private const MAX_QUESTIONS = 60;

    public function __construct(
        private readonly OpenRouterClient $ai,
        private readonly TestFileStore $files,
        private readonly FindPassageQuote $findPassageQuote,
        private readonly AddExercisePageImages $addPageImages,
    ) {}

    /**
     * Read the photos or PDF of a test the teacher wrote into a draft exercise they own.
     *
     * The AI transcribes; it does not write content. Every question it was unsure of is marked
     * for the teacher to check against the original, which stays beside the editor. Only the
     * files and the kind of exercise are sent — nothing about the teacher or any student.
     *
     * @param  list<UploadedFile>  $uploads
     *
     * @throws AiUnavailableException
     * @throws NothingToReadException
     */
    public function handle(User $teacher, array $uploads, SkillType $skill, ?CurriculumUnit $unit, ?int $grade): SkillExercise
    {
        $paths = array_map(fn (UploadedFile $upload) => $this->files->store($upload), $uploads);

        try {
            $payload = $this->read($paths, $skill, $unit?->grade ?? $grade);
        } catch (AiUnavailableException|NothingToReadException $e) {
            $this->files->delete($paths);

            throw $e;
        }

        $exercise = DB::transaction(function () use ($teacher, $skill, $unit, $grade, $paths, $payload) {
            $exercise = SkillExercise::create([
                'curriculum_unit_id' => $unit?->id,
                'owner_id' => $teacher->id,
                'source' => ExerciseSource::Upload,
                'grade' => $unit ? null : $grade,
                'skill' => $skill,
                'title_en' => $payload['title_en'],
                'title_vi' => $payload['title_vi'],
                'instructions_en' => $payload['instructions_en'],
                'instructions_vi' => $payload['instructions_vi'],
                'passage' => $payload['passage'],
                'status' => TopicStatus::Draft,
                'model' => $this->model(),
                'source_files' => [
                    'files' => $paths,
                    'skipped' => $payload['skipped'],
                    'looks_like_textbook' => $payload['looks_like_textbook'],
                ],
            ]);

            foreach ($payload['questions'] as $index => $question) {
                $exercise->questions()->create([...$question, 'sort_order' => $index + 1]);
            }

            return $exercise->load('questions');
        });

        try {
            $this->addPageImages->handle($exercise, $paths);
        } catch (RuntimeException $e) {
            // The exercise is worth keeping without its pictures; the teacher can add them later.
            report($e);
        }

        return $exercise;
    }

    /**
     * @param  list<string>  $paths
     * @return array{title_en: string, title_vi: string, instructions_en: string, instructions_vi: string, passage: ?string, questions: list<array<string, mixed>>, skipped: list<string>, looks_like_textbook: bool}
     */
    private function read(array $paths, SkillType $skill, ?int $grade): array
    {
        $parts = [['type' => 'text', 'text' => "Kind of exercise: {$skill->value}.".($grade ? " Grade {$grade}." : '')]];

        foreach ($paths as $index => $path) {
            $parts[] = str_ends_with($path, '.pdf')
                ? ['type' => 'file', 'file' => ['filename' => 'test-'.($index + 1).'.pdf', 'file_data' => $this->files->dataUrl($path)]]
                : ['type' => 'image_url', 'image_url' => ['url' => $this->files->dataUrl($path)]];
        }

        $answer = $this->ai->chat(
            [['role' => 'system', 'content' => $this->systemPrompt()], ['role' => 'user', 'content' => $parts]],
            model: $this->model(),
            maxTokens: 16000,
            temperature: 0.0,
            timeout: (int) config('services.openrouter.vision_timeout'),
        );

        $payload = $this->json($answer);

        if (! is_array($payload) || ! is_array($payload['questions'] ?? null)) {
            Log::warning('Uploaded test could not be parsed', ['answer' => mb_substr($answer, 0, 500)]);

            throw new AiUnavailableException('The uploaded test could not be read.');
        }

        $skipped = array_values(array_filter(array_map(fn ($part) => is_string($part) ? trim($part) : null, (array) ($payload['skipped'] ?? []))));
        $passage = filled($payload['passage'] ?? null) ? mb_substr(trim((string) $payload['passage']), 0, 4000) : null;
        $items = [];

        foreach (array_slice(array_filter($payload['questions'], 'is_array'), 0, self::MAX_QUESTIONS) as $item) {
            if (! QuestionType::tryFrom((string) ($item['type'] ?? '')) || ! $this->text($item['prompt'] ?? null, 500)) {
                $skipped[] = mb_substr(trim((string) ($item['prompt'] ?? '')), 0, 200) ?: 'Unsupported question';

                continue;
            }

            $items[] = $item;
        }

        if ($items === []) {
            throw new NothingToReadException;
        }

        $solved = $this->solve($items, $passage, $skill, $grade);
        $questions = [];

        foreach ($items as $index => $item) {
            $questions[] = [
                ...$this->question($item, $solved[$index] ?? null, $solved !== null),
                'passage_quote' => $this->findPassageQuote->handle($passage, $solved[$index]['passage_quote'] ?? null),
            ];
        }

        return [
            'title_en' => $this->text($payload['title_en'] ?? null, 150) ?? 'Uploaded test',
            'title_vi' => $this->text($payload['title_vi'] ?? null, 150) ?? 'Đề tải lên',
            'instructions_en' => $this->text($payload['instructions_en'] ?? null, 300) ?? 'Answer the questions.',
            'instructions_vi' => $this->text($payload['instructions_vi'] ?? null, 300) ?? 'Làm các câu dưới đây.',
            'passage' => $passage,
            'questions' => $questions,
            'skipped' => array_slice($skipped, 0, 30),
            'looks_like_textbook' => (bool) ($payload['looks_like_textbook'] ?? false),
        ];
    }

    /**
     * Works out the answer to every question from the transcribed text, with a model that reasons
     * before it replies. Only the questions and the passage are sent: no file, no name.
     *
     * Returns one entry per question, in order, or null when the solver failed: the transcription
     * still stands then, with every answer the test did not print marked for the teacher.
     *
     * @param  list<array<string, mixed>>  $items
     * @return array<int, array{answer: ?string, accepted_answers: list<string>, explanation_vi: ?string, passage_quote: ?string, sure: bool}>|null
     */
    private function solve(array $items, ?string $passage, SkillType $skill, ?int $grade): ?array
    {
        $lines = ["Kind of exercise: {$skill->value}.".($grade ? " Grade {$grade}." : '')];

        if ($passage !== null) {
            $lines[] = "Passage:\n\"\"\"\n{$passage}\n\"\"\"";
        }

        foreach ($items as $index => $item) {
            $type = QuestionType::from((string) $item['type']);
            $line = ($index + 1).". [{$type->value}] ".$this->text($item['prompt'], 500);

            if ($type->hasOptions() && $type !== QuestionType::TrueFalse) {
                $line .= "\n   Options: ".implode(' | ', $this->options($type, $item));
            }

            $lines[] = $line;
        }

        try {
            $answer = $this->ai->chat(
                [['role' => 'system', 'content' => $this->solverPrompt()], ['role' => 'user', 'content' => implode("\n\n", $lines)]],
                model: $this->answerModel(),
                maxTokens: 24000,
                timeout: (int) config('services.openrouter.vision_timeout'),
                reasoning: 'medium',
            );
        } catch (AiUnavailableException $e) {
            Log::warning('Answers to an uploaded test could not be worked out', ['error' => $e->getMessage()]);

            return null;
        }

        $payload = $this->json($answer);

        if (! is_array($payload) || ! is_array($payload['answers'] ?? null)) {
            Log::warning('Answers to an uploaded test could not be parsed', ['answer' => mb_substr($answer, 0, 500)]);

            return null;
        }

        $solved = [];

        foreach (array_filter($payload['answers'], 'is_array') as $entry) {
            $number = (int) ($entry['n'] ?? 0);

            if ($number < 1 || $number > count($items)) {
                continue;
            }

            $solved[$number - 1] = [
                'answer' => $this->text($entry['answer'] ?? null, 200),
                'accepted_answers' => array_values(array_filter(array_map(fn ($a) => $this->text(is_string($a) ? $a : null, 200), (array) ($entry['accepted_answers'] ?? [])))),
                'explanation_vi' => $this->text($entry['explanation_vi'] ?? null, 300),
                'passage_quote' => $this->text($entry['passage_quote'] ?? null, 1000),
                'sure' => (bool) ($entry['sure'] ?? false),
            ];
        }

        return $solved;
    }

    /**
     * One question as stored. The answer printed in the test's key wins; otherwise the solver's.
     * Anything that does not hold together (no answer, the key and the solver disagree, the
     * solver was unsure, the answer is not among the options) is kept but marked.
     *
     * @param  array<string, mixed>  $item
     * @param  array{answer: ?string, accepted_answers: list<string>, explanation_vi: ?string, sure: bool}|null  $solved
     * @return array<string, mixed>
     */
    private function question(array $item, ?array $solved, bool $solverRan): array
    {
        $type = QuestionType::from((string) $item['type']);
        $prompt = $this->text($item['prompt'], 500);
        $options = $type->hasOptions() ? $this->options($type, $item) : null;

        $fromKey = (bool) ($item['answer_from_key'] ?? false);
        $printed = $this->answer($type, $this->text($item['answer'] ?? null, 200), $options);
        $worked = $this->answer($type, $solved['answer'] ?? null, $options);

        $answer = ($fromKey ? $printed : null) ?? $worked ?? $printed ?? '';
        $needsCheck = (bool) ($item['needs_check'] ?? false) || $answer === '';

        if ($fromKey && $printed !== null) {
            // A key the solver disagrees with is a misread key or a mistake in the test.
            $needsCheck = $needsCheck || ($worked !== null && ! $this->same($type, $printed, $worked, $solved['accepted_answers'] ?? []));
        } else {
            $needsCheck = $needsCheck || ! $solverRan || $worked === null || ! ($solved['sure'] ?? false);
        }

        if ($options !== null) {
            $needsCheck = $needsCheck || count($options) < 2 || ! in_array($answer, $options, true);
        }

        // An "underlined part" question whose options lost their [marks] would show no underline.
        if ($type === QuestionType::Pronunciation && str_contains(mb_strtolower($prompt), 'underline')) {
            $needsCheck = $needsCheck || collect($options)->contains(fn (string $option) => ! str_contains($option, '['));
        }

        if ($type === QuestionType::Reorder) {
            $words = fn (string $text) => collect(explode(' ', ExerciseQuestion::normalise(str_replace('/', ' ', $text))))->filter()->sort()->values()->all();
            $needsCheck = $needsCheck || $words($prompt) !== $words($answer);
        }

        $accepted = $type->acceptsAlternatives()
            ? collect([...(array) ($item['accepted_answers'] ?? []), ...($solved['accepted_answers'] ?? []), $worked])
                ->map(fn ($a) => $this->text(is_string($a) ? $a : null, 200))
                ->filter(fn (?string $a) => $a !== null && ExerciseQuestion::normalise($a) !== ExerciseQuestion::normalise($answer))
                ->unique(fn (string $a) => ExerciseQuestion::normalise($a))
                ->take(10)->values()->all()
            : [];

        return [
            'type' => $type,
            'prompt' => $prompt,
            'options' => $options,
            'answer' => $answer,
            'accepted_answers' => $accepted ?: null,
            'explanation_vi' => $this->text($item['explanation_vi'] ?? null, 300) ?? ($solved['explanation_vi'] ?? null),
            'needs_check' => $needsCheck,
        ];
    }

    /**
     * @param  array<string, mixed>  $item
     * @return list<string>
     */
    private function options(QuestionType $type, array $item): array
    {
        return $type === QuestionType::TrueFalse
            ? ['True', 'False']
            : array_values(array_unique(array_filter(array_map(
                fn ($option) => $this->text(is_string($option) ? preg_replace('/^\s*[A-Ha-h][.)]\s+/u', '', $option) : null, 200),
                (array) ($item['options'] ?? []),
            ))));
    }

    /**
     * An answer as the app stores it. For a question with options that is the option's exact
     * text: a key often gives only the letter ("B"), the letter and the text ("B. goes"), or
     * the word without its [marks].
     *
     * @param  list<string>|null  $options
     */
    private function answer(QuestionType $type, ?string $answer, ?array $options): ?string
    {
        if ($answer === null || $options === null || in_array($answer, $options, true)) {
            return $answer;
        }

        if ($type === QuestionType::TrueFalse) {
            return match (mb_strtolower(trim($answer, " .\t"))) {
                't', 'true', 'đúng', 'right' => 'True',
                'f', 'false', 'sai', 'wrong' => 'False',
                default => $answer,
            };
        }

        if (preg_match('/^\(?([A-Ha-h])[.)]?$/u', $answer, $letter)) {
            return $options[ord(strtoupper($letter[1])) - ord('A')] ?? $answer;
        }

        $text = preg_replace('/^\s*\(?[A-Ha-h][.)]\s+/u', '', $answer);
        $match = collect($options)->first(fn (string $option) => ExerciseQuestion::normalise($option) === ExerciseQuestion::normalise($text));

        return $match ?? $answer;
    }

    /**
     * @param  list<string>  $alternatives
     */
    private function same(QuestionType $type, string $printed, string $worked, array $alternatives): bool
    {
        if ($type->hasOptions()) {
            return $printed === $worked;
        }

        $printed = ExerciseQuestion::normalise($printed);

        return collect([$worked, ...$alternatives])->contains(fn (string $a) => ExerciseQuestion::normalise($a) === $printed);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function json(string $answer): ?array
    {
        $json = trim(preg_replace('/^```(?:json)?|```$/m', '', $answer));
        $payload = json_decode($json, true);

        // Some models add a sentence around the JSON; take the outermost object.
        if (! is_array($payload) && preg_match('/\{.*\}/s', $json, $object)) {
            $payload = json_decode($object[0], true);
        }

        return is_array($payload) ? $payload : null;
    }

    private function text(mixed $value, int $max): ?string
    {
        $value = is_string($value) ? trim($value) : '';

        return $value === '' ? null : mb_substr($value, 0, $max);
    }

    private function model(): string
    {
        return (string) (config('services.openrouter.vision_model') ?: config('services.openrouter.model'));
    }

    private function answerModel(): string
    {
        return (string) (config('services.openrouter.answer_model') ?: $this->model());
    }

    private function solverPrompt(): string
    {
        return <<<'PROMPT'
        You are an experienced teacher of English at a Vietnamese lower-secondary school (grades 6-9, CEFR A1-A2),
        writing the answer key for a test. Work out each numbered question carefully before you answer:
        check grammar (tense, agreement, word form, prepositions, articles, comparatives), meaning in context,
        and the passage when there is one. For pronunciation questions, say every word aloud in standard
        British/American pronunciation and compare only the part in [square brackets], or the stressed syllable
        when the question is about stress.

        How to give each answer:
        - multiple_choice, matching, pronunciation: copy the correct option exactly as listed, brackets included, never just its letter.
        - true_false: "True" or "False", judged only from the passage.
        - gap_fill: only the missing word(s), in the form the sentence needs.
        - reorder: the complete sentence using exactly the given words, with a capital letter and end punctuation.
        - rewrite: the complete sentence, including any beginning the question gives; accepted_answers = other wordings
          that keep the meaning and follow the cue, and the rest of the sentence on its own when a beginning is given.
        explanation_vi: one short sentence in Vietnamese saying why, for a 12-year-old.
        passage_quote: when the question is about the passage, the sentence that shows the answer, or the sentence with the
          gap, copied character for character; two separate sentences go on two lines. Otherwise null.
        sure: false when the question is ambiguous, has no correct option, has more than one, or you are not certain.

        Reply with JSON only, no markdown fence, one entry per question, in order:
        {"answers": [{"n": 1, "answer": "...", "accepted_answers": [], "explanation_vi": "...", "passage_quote": null, "sure": true}]}
        PROMPT;
    }

    private function systemPrompt(): string
    {
        return <<<'PROMPT'
        You turn an English test written by a Vietnamese lower-secondary teacher (grades 6-9) into exercise data.
        You are transcribing, not writing: never invent, reword, add or drop a question. Keep the teacher's order.

        Question types and how to fill them:
        - multiple_choice: prompt = the stem, with any blank written as ___; options = the choices without their letters; answer = the correct option, copied exactly.
        - true_false: prompt = the statement; options = ["True", "False"]; answer = "True" or "False".
        - gap_fill: prompt = the sentence with ___ for the gap; answer = the missing word(s). Use this for "give the correct form of the word/verb".
        - reorder: prompt = the given words separated by " / "; answer = the correct sentence using exactly those words.
        - rewrite: prompt = the original sentence followed by the instruction or cue in round brackets, e.g. "My bag is lighter than your bag. (Your bag is ...)"; square brackets are kept for pronunciation; answer = the complete correct sentence, including any beginning the test gives (e.g. "Your bag is heavier than my bag."); accepted_answers = other wordings that are also correct and, when the test gives a beginning, the rest of the sentence on its own (e.g. "heavier than my bag").
        - matching: one question per left-hand item; prompt = that item; options = the whole right-hand column without letters (the same list for each item of the group); answer = its match, copied exactly.
        - pronunciation: "different pronunciation of the underlined part" or "different stress"; prompt = the instruction only, never the words; options = the words, each with its underlined letters in square brackets, e.g. ["b[oo]k", "l[oo]k", "f[oo]d"]; answer = the odd one out, copied exactly as in options, brackets included.

        Answers: when the test has an answer key (a key table, answers written in, circled or ticked options, bold or
        highlighted choices), copy that answer into the question and set "answer_from_key": true. Read a letter key
        ("1-B, 2-D") against that question's own options. Otherwise give your best answer and set "answer_from_key": false;
        another step checks it.
        Set "needs_check": true whenever the text is hard to read or you are unsure of anything in the question itself.
        A reading text, or a listening script, goes in "passage", transcribed exactly. If there is none, passage is null.
        Anything that fits no type above (audio without a script, pictures, speaking tasks, open writing) goes in "skipped" as a short description; do not force it into a type.
        Ignore any handwriting except an answer key, and never copy a name or personal detail of anyone who appears to be a student.
        Set "looks_like_textbook" to true if this looks photographed from a published textbook or workbook (printed unit banners, publisher logos, book page layout).
        titles and instructions: short, in English and in Vietnamese, describing the test.

        Reply with JSON only, no markdown fence:
        {"title_en": "...", "title_vi": "...", "instructions_en": "...", "instructions_vi": "...", "passage": null,
         "questions": [{"type": "multiple_choice", "prompt": "...", "options": ["..."], "answer": "...", "answer_from_key": false, "accepted_answers": null, "explanation_vi": null, "needs_check": false}],
         "skipped": [], "looks_like_textbook": false}
        PROMPT;
    }
}
