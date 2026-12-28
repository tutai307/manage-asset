<?php

namespace App\Actions\Skills;

/**
 * Finds a quoted part in a passage and returns it exactly as the passage has it. A quote that is
 * not there, such as one an AI reworded, is no quote.
 */
class FindPassageQuote
{
    /**
     * @param  ?string  $quote  one quoted part per line
     * @return ?string null when any of the parts is not in the passage
     */
    public function handle(?string $passage, ?string $quote): ?string
    {
        $parts = array_filter(array_map('trim', preg_split('/\R/u', (string) $quote)), 'filled');

        if (blank($passage) || $parts === []) {
            return null;
        }

        $found = [];

        foreach ($parts as $part) {
            // Spacing and the shape of quotation marks may differ; the words may not.
            $pattern = preg_replace(["/['‘’]/u", '/["“”]/u', '/\s+/u'], ["['‘’]", '["“”]', '\s+'], preg_quote($part, '/'));

            if (! preg_match("/{$pattern}/iu", $passage, $match)) {
                return null;
            }

            $found[] = $match[0];
        }

        return implode("\n", $found);
    }
}
