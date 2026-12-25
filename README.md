# Saaz

A music player with six original songs, likes, playlists and search. I built it with PHP, MySQL and JavaScript during my CodeAlpha internship.

**Live:** https://saaz-player.vercel.app

Create an account, or press **Listen as a guest** on the login page. "Saaz" means a musical instrument in Urdu.

## What it does

- Play, pause, skip, jump inside a song, shuffle, repeat a list or one song, and change the volume.
- Like songs, and make your own playlists. With an account they are there on every device.
- Search by title, sound or mood.
- Keep playing while you move between pages, with the media keys on your keyboard or phone.
- Sign up, log in and ask for a new password. Passwords are never saved as text.
- Follow the light or dark setting of your device.

## The music

The songs and the covers were made for this project. `tools/make_music.py` builds every sound from sine waves and noise, and `tools/make_covers.py` draws the covers, so nothing belongs to somebody else.

## Run it on your computer

You need PHP 8.1 or newer with curl.

```bash
php -S localhost:8000 -t public router.php
```

Then open http://localhost:8000.

The accounts are kept in Firebase. To use your own Firebase project, turn on Email/Password login and a Realtime Database, change the key and the address in `src/users.php`, and publish `database.rules.json` as the database rules.

### With MySQL instead

1. Run `schema.sql` in MySQL or phpMyAdmin.
2. Copy `config.example.php` to `config.local.php` and fill it in.
3. Start the app again.

Online, set the names from `config.example.php` as environment variables.

## How the code is organised

```
api/index.php   every page starts here
src/            settings, login cookie, accounts, the song list and the page templates
public/         the player (app.js, style.css), songs and covers
tools/          the scripts that made the songs and the covers
schema.sql      the MySQL table
database.rules.json   who may read and write what in Firebase
router.php      only for running it on your computer
```

It runs on Vercel with the [vercel-php](https://github.com/vercel-community/php) runtime. Icons are from [Phosphor](https://phosphoricons.com) and the font is Outfit.
