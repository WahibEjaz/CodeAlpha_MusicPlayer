# Saaz

A music player with six original songs, likes, playlists and search. I built it with PHP, MySQL and JavaScript during my CodeAlpha internship.

**Live demo:** https://saaz-player.vercel.app

Press **Listen as a guest** to try it without an account. "Saaz" means a musical instrument in Urdu.

## What it does

- Play, pause, skip, jump inside a song, shuffle, repeat a list or one song, and change the volume.
- Like songs, and make your own playlists.
- Search by title, sound or mood.
- Keep playing while you move between pages, with the media keys on your keyboard or phone.
- Sign up and log in. Passwords are saved as hashes, never as text.
- Follow the light or dark setting of your device.

## The music

The songs and the covers were made for this project. `tools/make_music.py` builds every sound from sine waves and noise, and `tools/make_covers.py` draws the covers, so nothing belongs to somebody else.

## Run it on your computer

You need PHP 8.1 or newer. This starts the app without a database:

```bash
php -S localhost:8000 -t public router.php
```

Then open http://localhost:8000.

### With MySQL

1. Run `schema.sql` in MySQL or phpMyAdmin.
2. Copy `config.example.php` to `config.local.php` and fill it in.
3. Start the app again.

The live demo has no database. There, an account is kept in a signed cookie in the visitor's own browser. To connect one online, set the names from `config.example.php` as environment variables.

Likes and playlists are kept in the browser in both cases.

## How the code is organised

```
api/index.php   every page starts here
src/            settings, login cookie, accounts, the song list and the page templates
public/         the player (app.js, style.css), songs and covers
tools/          the scripts that made the songs and the covers
schema.sql      the MySQL table
router.php      only for running it on your computer
```

It runs on Vercel with the [vercel-php](https://github.com/vercel-community/php) runtime. Icons are from [Phosphor](https://phosphoricons.com) and the font is Outfit.
