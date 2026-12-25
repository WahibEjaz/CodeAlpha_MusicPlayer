<div class="welcome">
    <header class="top">
        <a class="logo" href="/"><img src="/favicon.svg" alt="" width="36" height="36">Saaz</a>
    </header>

    <main class="split">
        <div>
            <h1>Six original songs, one small player</h1>
            <p>Press a cover to hear it. With an account your likes and playlists are there on every device.</p>
            <div class="buttons">
                <a class="button main" href="/signup">Create an account</a>
                <a class="button quiet" href="/login">Log in</a>
            </div>
        </div>
        <ul class="wall">
            <?php foreach (SONGS as $song): ?>
                <li>
                    <button class="cover" data-song="<?= $song['id'] ?>" aria-pressed="false" aria-label="Play <?= text($song['title']) ?>">
                        <img src="/covers/<?= $song['id'] ?>.svg" alt="" width="400" height="400">
                        <span class="disc"><?= icon('play') ?><?= icon('pause') ?></span>
                    </button>
                </li>
            <?php endforeach ?>
        </ul>
    </main>

    <footer>
        <p>Built by <a href="https://wahib-ejaz-portfolio.vercel.app">Wahib Ejaz</a> during his CodeAlpha internship. The music and the covers were made for this project.</p>
    </footer>
</div>
<script src="/welcome.js" type="module"></script>
