<?php

/*
 * AM-061: the school trials ENGLISH BUDDY in four classes, one in each grade, from July 2026.
 * Only these classes are read from the school's score sheets, and only their students are given a
 * practice history. See docs/product/discovery-log.md, Session 31.
 */

return [

    // The trial classes, as the score sheets name them. Order does not matter.
    'pilot_classes' => ['6D', '7C', '8A', '9G'],

    // The first day of the trial: no practice history is written before it.
    'pilot_started_on' => '2026-07-01',

];
