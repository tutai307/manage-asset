<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SpeechRequest extends FormRequest
{
    /**
     * Any signed-in user may hear lesson text; the route already requires a session.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            't' => ['required', 'string', 'max:'.config('speech.max_characters')],
        ];
    }

    public function text(): string
    {
        return (string) $this->validated('t');
    }
}
