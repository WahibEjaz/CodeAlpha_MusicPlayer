<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $title === 'Saaz' ? 'Saaz | A small music player' : text($title) . ' | Saaz' ?></title>
    <meta name="description" content="A music player with six original songs, playlists, likes and search. Built with PHP and JavaScript by Wahib Ejaz.">
    <meta name="color-scheme" content="light dark">
    <meta property="og:type" content="website">
    <meta property="og:title" content="Saaz | A small music player">
    <meta property="og:description" content="Six original songs, playlists, likes and search. Listen as a guest, without an account.">
    <meta property="og:url" content="https://saaz-player.vercel.app/">
    <meta property="og:image" content="https://saaz-player.vercel.app/share.jpg">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="preload" href="/fonts/outfit.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="/style.css">
</head>
<body>
<?= $content ?>
</body>
</html>
