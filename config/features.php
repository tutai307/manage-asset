<?php

/*
 * Parts of the product that can be switched off without removing them or their data.
 */
return [

    // AM-066: rounds of AI-drafted questions along the syllabus path. Off since AM-068: teachers
    // cannot review the content of four grades.
    'daily_practice' => (bool) env('FEATURE_DAILY_PRACTICE', false),

    // The practice questions on the flashcards' grammar cards. AI-drafted, and about a third of them
    // are doubtful.
    'flashcard_grammar_questions' => (bool) env('FEATURE_FLASHCARD_GRAMMAR_QUESTIONS', false),

];
