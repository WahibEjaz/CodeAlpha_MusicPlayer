<?php
// One form field with its help or error under it
$input = function (string $id, string $label, string $type, string $complete, string $value = '', string $help = '') use ($errors): void { ?>
                <label for="<?= $id ?>"><?= $label ?></label>
                <input id="<?= $id ?>" name="<?= $id ?>" type="<?= $type ?>" value="<?= text($value) ?>" autocomplete="<?= $complete ?>" required
                    <?= isset($errors[$id]) ? 'aria-invalid="true" autofocus' : '' ?> aria-describedby="<?= $id ?>-help">
                <p id="<?= $id ?>-help" class="<?= isset($errors[$id]) ? 'error' : 'help' ?>"><?= text($errors[$id] ?? $help) ?></p>
<?php } ?>
<div class="welcome">
    <header class="top">
        <a class="logo" href="/"><img src="/favicon.svg" alt="" width="36" height="36">Saaz</a>
        <a class="button quiet" href="<?= $kind === 'login' ? '/signup' : '/login' ?>"><?= $kind === 'login' ? 'Create an account' : 'Log in' ?></a>
    </header>

    <main class="split form">
        <div>
            <h1><?= text($title) ?></h1>
            <?php if (isset($errors['form'])): ?><p class="problem" role="alert"><?= text($errors['form']) ?></p><?php endif ?>
            <?php if ($sent): ?>
                <p class="sent" role="status">If <?= text($email) ?> has an account, a link to choose a new password is on its way.</p>
            <?php else: ?>
            <form action="/<?= $kind ?>" method="post">
<?php
$input('email', 'Email', 'email', 'email', $email);
if ($kind === 'signup') {
    $input('name', 'Name', 'text', 'name', $name);
}
if ($kind !== 'forgot') {
    $input('password', 'Password', 'password', $kind === 'signup' ? 'new-password' : 'current-password', '', $kind === 'signup' ? 'At least 8 characters.' : '');
}
?>
                <button class="button main wide"><?= ['signup' => 'Create account', 'login' => 'Log in', 'forgot' => 'Send me a link'][$kind] ?></button>
            </form>
            <?php endif ?>
            <?php if ($kind === 'login'): ?>
                <p class="help"><a href="/forgot">Forgot your password?</a></p>
                <form class="guest" action="/guest" method="post">
                    <p class="help">Only looking? A guest can play everything. Likes and playlists stay in this browser.</p>
                    <button class="button quiet">Listen as a guest</button>
                </form>
            <?php endif ?>
        </div>
        <img class="picture" src="/covers/<?= $kind === 'signup' ? 'last-rickshaw-home' : 'rooftop-stars' ?>.svg" alt="" width="400" height="400">
    </main>
</div>
