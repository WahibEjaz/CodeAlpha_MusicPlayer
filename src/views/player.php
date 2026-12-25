<?php $data = ['user' => ['id' => $user['id'], 'name' => $user['name'], 'guest' => $user['guest']], 'library' => $library, 'songs' => SONGS, 'moods' => MOODS]; ?>
<div class="app">
    <header class="side">
        <a class="logo" href="#home"><img src="/favicon.svg" alt="" width="36" height="36">Saaz</a>
        <nav aria-label="Main">
            <a href="#home"><?= icon('home') ?>Home</a>
            <a href="#search"><?= icon('search') ?>Search</a>
            <a href="#library"><?= icon('library') ?>Library</a>
        </nav>
        <div class="who">
            <span><?= text($user['name']) ?></span>
            <?php if ($user['guest']): ?><a href="/signup">Create an account</a><?php endif ?>
            <form action="/logout" method="post"><button class="round" aria-label="Log out" title="Log out"><?= icon('leave') ?></button></form>
        </div>
    </header>

    <main id="view" tabindex="-1"><noscript>The player needs JavaScript to run.</noscript></main>

    <section class="bar" aria-label="Player">
        <div class="now">
            <img id="cover" src="/covers/canal-road.svg" alt="" width="56" height="56">
            <div><b id="title"></b><span id="about"></span></div>
            <button id="like" class="round" data-do="like"></button>
        </div>
        <div class="controls">
            <button class="round" id="shuffle" data-do="shuffle" aria-label="Shuffle"><?= icon('shuffle') ?></button>
            <button class="round" data-do="previous" aria-label="Previous song"><?= icon('previous') ?></button>
            <button class="round big" id="toggle" data-do="toggle"></button>
            <button class="round" data-do="next" aria-label="Next song"><?= icon('next') ?></button>
            <button class="round" id="repeat" data-do="repeat"></button>
        </div>
        <div class="progress">
            <span id="passed">0:00</span>
            <input id="seek" type="range" min="0" max="100" value="0" step="0.1" aria-label="Position in the song">
            <span id="length">0:00</span>
        </div>
        <div class="volume">
            <button class="round" id="mute" data-do="mute"></button>
            <input id="volume" type="range" min="0" max="1" value="0.8" step="0.05" aria-label="Volume">
        </div>
    </section>
</div>
<dialog id="dialog" aria-labelledby="dialog-title"></dialog>
<p id="notice" role="status"></p>
<script id="data" type="application/json"><?= json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR) ?></script>
<script src="/app.js" type="module"></script>
