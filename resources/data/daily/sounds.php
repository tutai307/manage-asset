<?php

/*
 * Pronunciation practice for the sounds Vietnamese learners most often miss, written for this
 * project (never from the textbooks, ADR-0005). Every word sits at A1–A2 level.
 *
 * Words with two readings ("live", "row", "close") are left out: the voice could read the other one.
 *
 * pairs: two words that differ only in the sound; the student hears one and picks it.
 * words: word => how its -s / -ed ending is read.
 */

return [
    'final_consonant' => [
        'tip_vi' => 'Đừng bỏ âm cuối: bật nhẹ hơi ở cuối từ, ví dụ "like" kết thúc bằng /k/, không đọc thành "lie".',
        'pairs' => [
            ['like', 'lie'], ['bike', 'bye'], ['white', 'why'], ['place', 'play'], ['make', 'may'],
            ['week', 'we'], ['seat', 'see'], ['state', 'stay'], ['wait', 'way'],
        ],
    ],
    'th_s' => [
        'tip_vi' => 'Âm /θ/: đặt nhẹ đầu lưỡi giữa hai hàm răng rồi thổi hơi. Âm /s/: đầu lưỡi ở sau răng.',
        'pairs' => [
            ['think', 'sink'], ['thing', 'sing'], ['mouth', 'mouse'], ['thick', 'sick'], ['thank', 'sank'],
            ['thumb', 'sum'], ['path', 'pass'], ['worth', 'worse'], ['math', 'mass'], ['theme', 'seem'],
        ],
    ],
    'short_long_i' => [
        'tip_vi' => 'Âm /iː/ (sheep): kéo dài, môi như đang cười. Âm /ɪ/ (ship): ngắn, môi thả lỏng.',
        'pairs' => [
            ['ship', 'sheep'], ['sit', 'seat'], ['fit', 'feet'], ['hit', 'heat'], ['fill', 'feel'],
            ['chip', 'cheap'], ['rich', 'reach'], ['slip', 'sleep'], ['bin', 'bean'], ['will', 'wheel'],
        ],
    ],
    's_ed_ending' => [
        'tip_vi' => 'Đuôi -ed đọc /ɪd/ sau âm /t/, /d/; đọc /t/ sau âm vô thanh khác; còn lại đọc /d/. Đuôi -s đọc /ɪz/ sau /s/, /z/, /ʃ/, /tʃ/, /dʒ/; đọc /s/ sau âm vô thanh khác; còn lại đọc /z/.',
        'words' => [
            'watched' => '/t/', 'washed' => '/t/', 'worked' => '/t/', 'helped' => '/t/',
            'played' => '/d/', 'cleaned' => '/d/', 'listened' => '/d/', 'opened' => '/d/',
            'wanted' => '/ɪd/', 'needed' => '/ɪd/', 'visited' => '/ɪd/', 'decided' => '/ɪd/',
            'books' => '/s/', 'cats' => '/s/', 'maps' => '/s/', 'desks' => '/s/',
            'bags' => '/z/', 'pens' => '/z/', 'dogs' => '/z/', 'chairs' => '/z/',
            'boxes' => '/ɪz/', 'watches' => '/ɪz/', 'buses' => '/ɪz/', 'classes' => '/ɪz/',
        ],
    ],
];
