<div class="welcome">
    <header class="top">
        <a class="logo" href="/"><img src="/favicon.svg" alt="" width="36" height="36">Saaz</a>
        <a class="button quiet" href="<?= $new ? '/login' : '/signup' ?>"><?= $new ? 'Log in' : 'Create an account' ?></a>
    </header>

    <main class="split form">
        <div>
            <h1><?= text($title) ?></h1>
            <?php if (isset($errors['form'])): ?><p class="problem" role="alert"><?= text($errors['form']) ?></p><?php endif ?>
            <form action="<?= $new ? '/signup' : '/login' ?>" method="post">
                <label for="name">Name</label>
                <input id="name" name="name" value="<?= text($name) ?>" autocomplete="username" autocapitalize="none" maxlength="20" required
                    <?= isset($errors['name']) ? 'aria-invalid="true" autofocus' : '' ?> aria-describedby="name-help">
                <p id="name-help" class="<?= isset($errors['name']) ? 'error' : 'help' ?>"><?= text($errors['name'] ?? ($new ? '3 to 20 letters, numbers or underscores.' : '')) ?></p>

                <label for="password">Password</label>
                <input id="password" name="password" type="password" autocomplete="<?= $new ? 'new-password' : 'current-password' ?>" required
                    <?= isset($errors['password']) ? 'aria-invalid="true" autofocus' : '' ?> aria-describedby="password-help">
                <p id="password-help" class="<?= isset($errors['password']) ? 'error' : 'help' ?>"><?= text($errors['password'] ?? ($new ? 'At least 8 characters.' : '')) ?></p>

                <button class="button main wide"><?= $new ? 'Create account' : 'Log in' ?></button>
            </form>
            <form action="/guest" method="post"><button class="button quiet wide">Listen as a guest</button></form>
            <?php if (!has_database()): ?>
                <p class="help">This online demo has no database. Your account is kept in this browser only, so do not use a password you use elsewhere.</p>
            <?php endif ?>
        </div>
        <img class="picture" src="/covers/<?= $new ? 'last-rickshaw-home' : 'rooftop-stars' ?>.svg" alt="" width="400" height="400">
    </main>
</div>
