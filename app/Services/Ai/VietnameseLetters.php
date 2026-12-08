<?php

namespace App\Services\Ai;

/**
 * Spots Vietnamese words inside text that must be English only. English text never needs these
 * letters: Vietnamese things are named in English ("chess", "Hanoi", "Tet").
 */
final class VietnameseLetters
{
    /**
     * Letters only Vietnamese uses. Plain acute and grave vowels (é, à) are left out: English
     * borrows them, as in "café".
     */
    private const PATTERN = '/[ăâđêôơưạảãầấậẩẫằắặẳẵẹẻẽềếệểễịỉĩọỏõồốộổỗờớợởỡụủũừứựửữỳỵỷỹ]/iu';

    public static function appearIn(string $text): bool
    {
        return preg_match(self::PATTERN, $text) === 1;
    }
}
