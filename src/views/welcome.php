<div class="welcome">
    <header class="top">
        <a class="logo" href="/"><img src="/favicon.svg" alt="" width="36" height="36">Saaz</a>
        <a class="button quiet" href="/login">Log in</a>
    </header>

    <main class="split">
        <div>
            <h1>Six original songs, one small player</h1>
            <p>Press a cover to hear it. Make an account to keep your likes and playlists.</p>
            <div class="buttons">
                <form action="/guest" method="post"><button class="button main">Listen as a guest</button></form>
                <a class="button quiet" href="/signup">Create an account</a>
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
        <p>Built by <a href="https://wahibejaz.vercel.app">Wahib Ejaz</a> during his CodeAlpha internship. The music and the covers were made for this project.</p>
    </footer>
</div>
<script src="/welcome.js" type="module"></script>
