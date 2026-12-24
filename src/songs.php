<?php
declare(strict_types=1);

// The seconds are how long each file plays. The files are made by tools/make_music.py.

const SONGS = [
    ['id' => 'canal-road', 'title' => 'Canal Road', 'about' => 'Slow beat, electric piano', 'seconds' => 73],
    ['id' => 'monsoon-window', 'title' => 'Monsoon Window', 'about' => 'Rain, flute and soft strings', 'seconds' => 69],
    ['id' => 'paper-kites', 'title' => 'Paper Kites', 'about' => 'Bright strings and claps', 'seconds' => 69],
    ['id' => 'last-rickshaw-home', 'title' => 'Last Rickshaw Home', 'about' => 'Tabla, strings and a drone', 'seconds' => 68],
    ['id' => 'rooftop-stars', 'title' => 'Rooftop Stars', 'about' => 'Night synths with a flute', 'seconds' => 67],
    ['id' => 'chai-at-four', 'title' => 'Chai at Four', 'about' => 'A small waltz', 'seconds' => 67],
];

const MOODS = [
    ['id' => 'calm', 'name' => 'Calm', 'songs' => ['monsoon-window', 'chai-at-four', 'rooftop-stars']],
    ['id' => 'study', 'name' => 'Study', 'songs' => ['canal-road', 'rooftop-stars', 'monsoon-window']],
    ['id' => 'moving', 'name' => 'On the move', 'songs' => ['paper-kites', 'last-rickshaw-home', 'canal-road']],
];
