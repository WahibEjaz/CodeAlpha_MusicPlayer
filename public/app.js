const { user, library, songs, moods } = JSON.parse(document.getElementById('data').textContent)
const $ = id => document.getElementById(id)
const view = $('view')
const dialog = $('dialog')
const songById = Object.fromEntries(songs.map(song => [song.id, song]))

/* ---------- What is saved ---------- */

// Likes and playlists belong to the account. A guest keeps them in this browser, and so do the player's buttons.

const KEY = `saaz:${user.id}`
const saved = (() => { try { return JSON.parse(localStorage.getItem(KEY)) ?? {} } catch { return {} } })()

const state = {
  likes: library?.likes ?? saved.likes ?? [],
  playlists: library?.playlists ?? saved.playlists ?? [], // { id, name, songs }
  volume: saved.volume ?? 0.8,
  repeat: saved.repeat ?? 'off',    // off, all or one
  shuffle: saved.shuffle ?? false,
  current: songById[saved.current] ? saved.current : songs[0].id,
  list: songs.map(song => song.id), // the songs in the order of the page they were started from
  queue: [],                        // the same songs in the order they will play
  from: 'home',
}

function save() {
  const { likes, playlists, volume, repeat, shuffle, current } = state
  const own = user.guest ? { likes, playlists } : {}
  try { localStorage.setItem(KEY, JSON.stringify({ ...own, volume, repeat, shuffle, current })) } catch { /* storage is off */ }
  if (!user.guest) sendLibrary()
}

let sent = JSON.stringify({ likes: state.likes, playlists: state.playlists })
let soon
function sendLibrary() {
  clearTimeout(soon)
  soon = setTimeout(sendNow, 500) // several quick changes go together
}

async function sendNow() {
  clearTimeout(soon)
  const body = JSON.stringify({ likes: state.likes, playlists: state.playlists })
  if (user.guest || body === sent) return
  const before = sent
  sent = body
  const answer = await fetch('/library', { method: 'POST', body, keepalive: true }).catch(() => null)
  if (answer?.ok) return
  sent = before
  if (answer?.status === 401) location.href = '/login'
  else notice('That was not saved. Check your connection.')
}
addEventListener('pagehide', sendNow)

/* ---------- Small helpers ---------- */

const safe = text => String(text).replace(/[&<>"']/g, sign => `&#${sign.charCodeAt(0)};`)
const icon = name => `<svg class="icon" aria-hidden="true"><use href="/icons.svg#${name}"/></svg>`
const clock = seconds => `${Math.floor(seconds / 60)}:${String(Math.floor(seconds % 60)).padStart(2, '0')}`
const count = number => `${number} ${number === 1 ? 'song' : 'songs'}`
const cover = (id, size = 400) => `<img src="/covers/${id}.svg" alt="" width="${size}" height="${size}">`

let hideNotice
function notice(text) {
  $('notice').textContent = text
  clearTimeout(hideNotice)
  hideNotice = setTimeout(() => { $('notice').textContent = '' }, 3500)
}

/* ---------- Playing ---------- */

const audio = new Audio()
audio.preload = 'none'
audio.volume = state.volume

function mix(list) {
  const rest = list.filter(id => id !== state.current)
  for (let i = rest.length - 1; i > 0; i--) {
    const j = Math.floor(Math.random() * (i + 1));
    [rest[i], rest[j]] = [rest[j], rest[i]]
  }
  return list.includes(state.current) ? [state.current, ...rest] : rest
}

const makeQueue = () => { state.queue = state.shuffle ? mix(state.list) : [...state.list] }

function load(id) {
  state.current = id
  audio.src = `/music/${id}.mp3`
  save()
  showSong()
}

function start() {
  audio.play().catch(problem => {
    if (problem.name !== 'AbortError') notice('This song could not be played. Check your connection.')
  })
}

function play(id, list, from) {
  if (id === state.current && from === state.from && audio.src) { audio.paused ? start() : audio.pause(); return }
  state.list = [...list]
  state.from = from
  load(id)
  makeQueue()
  start()
}

function skip(steps, byItself = false) {
  const at = state.queue.indexOf(state.current)
  let next = at + steps
  if (steps < 0 && (audio.currentTime > 3 || at === 0)) { audio.currentTime = 0; return }
  if (next >= state.queue.length) {
    if (byItself && state.repeat !== 'all') { audio.currentTime = 0; showPlaying(); return } // the end of the list
    next = 0
  }
  load(state.queue[next])
  start()
}

const actions = {
  toggle: () => { if (!audio.src) load(state.current); audio.paused ? start() : audio.pause() },
  next: () => skip(1),
  previous: () => skip(-1),
  shuffle: () => { state.shuffle = !state.shuffle; makeQueue(); save(); showControls() },
  repeat: () => { state.repeat = { off: 'all', all: 'one', one: 'off' }[state.repeat]; save(); showControls() },
  mute: () => { audio.muted = !audio.muted; showVolume() },
  like: ({ id = state.current }) => {
    const liked = state.likes.includes(id)
    state.likes = liked ? state.likes.filter(x => x !== id) : [...state.likes, id]
    save()
    showSong()
    refresh()
  },
  play: ({ id, from }) => play(id, listOf(from).songs, from),
  playAll: ({ from }) => {
    const list = listOf(from).songs
    if (from === state.from && audio.src) { actions.toggle(); return }
    play(state.shuffle ? list[Math.floor(Math.random() * list.length)] : list[0], list, from)
  },
  add: ({ id }) => openAdd(id),
  newPlaylist: () => openNew(),
  deletePlaylist: ({ id }) => openDelete(id),
  takeOut: ({ id, from }) => {
    const playlist = state.playlists.find(p => `playlist/${p.id}` === from)
    playlist.songs = playlist.songs.filter(x => x !== id)
    save()
    refresh()
  },
  close: () => dialog.close(),
}

document.addEventListener('click', event => {
  const button = event.target.closest('[data-do]')
  if (button) actions[button.dataset.do](button.dataset)
})

audio.addEventListener('ended', () => {
  if (state.repeat === 'one') { audio.currentTime = 0; start() } else skip(1, true)
})
for (const event of ['play', 'pause', 'ended']) audio.addEventListener(event, showPlaying)
audio.addEventListener('timeupdate', showProgress)

/* ---------- The bar at the bottom ---------- */

let seeking = false
const seek = $('seek')

const fill = input => input.style.setProperty('--fill', `${(input.value - input.min) / (input.max - input.min) * 100}%`)

function showProgress() {
  const length = audio.duration || songById[state.current].seconds
  if (!seeking) { seek.max = length; seek.value = audio.currentTime }
  $('passed').textContent = clock(Number(seek.value))
  $('length').textContent = clock(length)
  seek.setAttribute('aria-valuetext', `${clock(Number(seek.value))} of ${clock(length)}`)
  fill(seek)
}

seek.addEventListener('input', () => { seeking = true; showProgress() })
seek.addEventListener('change', () => {
  if (!audio.src) load(state.current)
  audio.currentTime = Number(seek.value)
  seeking = false
})

function showSong() {
  const song = songById[state.current]
  const liked = state.likes.includes(song.id)
  $('cover').src = `/covers/${song.id}.svg`
  $('title').textContent = song.title
  $('about').textContent = song.about
  $('like').innerHTML = icon(liked ? 'heart-full' : 'heart')
  $('like').setAttribute('aria-pressed', liked)
  $('like').setAttribute('aria-label', `Like ${song.title}`)
  showProgress()
  showPlaying()
  if ('mediaSession' in navigator) {
    navigator.mediaSession.metadata = new MediaMetadata({ title: song.title, artist: 'Saaz', artwork: [{ src: `/covers/${song.id}.png`, sizes: '512x512', type: 'image/png' }] })
  }
}

// Marks the song and the list that are playing, everywhere on the page
function showPlaying() {
  const on = !audio.paused
  $('toggle').innerHTML = icon(on ? 'pause' : 'play')
  $('toggle').setAttribute('aria-label', on ? 'Pause' : 'Play')
  document.title = on ? `${songById[state.current].title} | Saaz` : `${view.querySelector('h1')?.textContent ?? 'Home'} | Saaz`
  view.querySelectorAll('[data-do="play"]').forEach(button => button.setAttribute('aria-pressed', on && button.dataset.id === state.current))
  view.querySelectorAll('[data-do="playAll"]').forEach(button => button.setAttribute('aria-pressed', on && button.dataset.from === state.from))
}

function showControls() {
  $('shuffle').setAttribute('aria-pressed', state.shuffle)
  $('repeat').innerHTML = icon(state.repeat === 'one' ? 'repeat-once' : 'repeat')
  $('repeat').setAttribute('aria-label', { off: 'Repeat is off', all: 'Repeating the list', one: 'Repeating this song' }[state.repeat])
  $('repeat').classList.toggle('on', state.repeat !== 'off')
}

function showVolume() {
  const quiet = audio.muted || audio.volume === 0
  $('mute').innerHTML = icon(quiet ? 'muted' : 'volume')
  $('mute').setAttribute('aria-label', quiet ? 'Turn the sound on' : 'Turn the sound off')
  $('volume').value = audio.muted ? 0 : audio.volume
  fill($('volume'))
}

$('volume').addEventListener('input', event => {
  audio.muted = false
  audio.volume = state.volume = Number(event.target.value)
  save()
  showVolume()
})

document.addEventListener('keydown', event => {
  if (event.key !== ' ' || dialog.open || event.target.closest('input, button, a, textarea')) return
  event.preventDefault()
  actions.toggle()
})

if ('mediaSession' in navigator) {
  navigator.mediaSession.setActionHandler('play', start)
  navigator.mediaSession.setActionHandler('pause', () => audio.pause())
  navigator.mediaSession.setActionHandler('nexttrack', actions.next)
  navigator.mediaSession.setActionHandler('previoustrack', actions.previous)
}

/* ---------- The pages ---------- */

// Every list of songs has an address: home, search, liked, mood/calm or playlist/1
let found = songs.map(song => song.id)

function listOf(from) {
  const [kind, id] = from.split('/')
  if (kind === 'liked') return { name: 'Liked songs', songs: state.likes }
  if (kind === 'search') return { name: 'Search', songs: found }
  if (kind === 'mood') return moods.find(mood => mood.id === id)
  if (kind === 'playlist') return state.playlists.find(playlist => playlist.id === id)
  return { name: 'All songs', songs: songs.map(song => song.id) }
}

function rows(ids, from) {
  return `<ol class="rows">${ids.map(id => {
    const song = songById[id]
    const liked = state.likes.includes(id)
    return `<li>
      <button class="row" data-do="play" data-id="${id}" data-from="${from}">
        <span class="only-read">Play</span>
        <span class="cover">${cover(id, 52)}<span class="disc">${icon('play')}${icon('pause')}</span></span>
        <span class="words"><b>${song.title}</b><span>${song.about}</span></span>
      </button>
      <span class="time">${clock(song.seconds)}</span>
      <button class="round" data-do="like" data-id="${id}" aria-pressed="${liked}" aria-label="Like ${song.title}">${icon(liked ? 'heart-full' : 'heart')}</button>
      ${from.startsWith('playlist/')
        ? `<button class="round" data-do="takeOut" data-id="${id}" data-from="${from}" aria-label="Remove ${song.title} from this playlist">${icon('close')}</button>`
        : `<button class="round" data-do="add" data-id="${id}" aria-label="Add ${song.title} to a playlist">${icon('plus')}</button>`}
    </li>`
  }).join('')}</ol>`
}

const stack = ids => `<span class="stack">${ids.slice(0, 3).map(id => cover(id, 90)).join('')}</span>`

const pages = {
  home: () => {
    const hour = new Date().getHours()
    const hello = hour < 12 ? 'Good morning' : hour < 18 ? 'Good afternoon' : 'Good evening'
    return `
      <h1>${user.guest ? hello : `${hello}, ${safe(user.name)}`}</h1>
      <ul class="tiles">${songs.map(song => `
        <li>
          <button class="cover" data-do="play" data-id="${song.id}" data-from="home" aria-label="Play ${song.title}">${cover(song.id)}<span class="disc">${icon('play')}${icon('pause')}</span></button>
          <b>${song.title}</b><span>${song.about}</span>
        </li>`).join('')}</ul>
      <h2>Moods</h2>
      <ul class="moods">${moods.map(mood => `<li><a href="#mood/${mood.id}">${stack(mood.songs)}<b>${mood.name}</b><span>${count(mood.songs.length)}</span></a></li>`).join('')}</ul>`
  },

  search: () => `
    <h1>Search</h1>
    <label for="words">Song, sound or mood</label>
    <input id="words" type="search" autocomplete="off" placeholder="For example, flute">
    <div id="found" aria-live="polite"></div>`,

  library: () => `
    <div class="head"><h1>Library</h1><button class="button main" data-do="newPlaylist">${icon('plus')}New playlist</button></div>
    <ul class="moods">
      <li><a href="#liked"><span class="stack heart">${icon('heart-full')}</span><b>Liked songs</b><span>${count(state.likes.length)}</span></a></li>
      ${state.playlists.map(p => `<li><a href="#playlist/${p.id}">${p.songs.length ? stack(p.songs) : `<span class="stack heart">${icon('library')}</span>`}<b>${safe(p.name)}</b><span>${count(p.songs.length)}</span></a></li>`).join('')}
    </ul>`,

  list: from => {
    const list = listOf(from)
    if (!list) return `<h1>This list does not exist</h1><p><a class="button main" href="#library">Open the library</a></p>`
    const own = from.startsWith('playlist/')
    return `
      <div class="head">
        <div><h1>${safe(list.name)}</h1><p>${count(list.songs.length)}</p></div>
        <div class="buttons">
          ${list.songs.length ? `<button class="button main play" data-do="playAll" data-from="${from}">${icon('play')}${icon('pause')}<span class="to-play">Play</span><span class="to-pause">Pause</span></button>` : ''}
          ${own ? `<button class="button quiet" data-do="deletePlaylist" data-id="${list.id}">${icon('trash')}Delete</button>` : ''}
        </div>
      </div>
      ${list.songs.length ? rows(list.songs, from) : `<p class="empty">${from === 'liked' ? 'Press the heart on a song and it appears here.' : 'Press the plus on a song to add it here.'} <a href="#home">See all songs</a></p>`}`
  },
}

function search() {
  const words = $('words').value.trim().toLowerCase()
  const fits = song => [song.title, song.about, ...moods.filter(m => m.songs.includes(song.id)).map(m => m.name)].join(' ').toLowerCase().includes(words)
  found = songs.filter(fits).map(song => song.id)
  $('found').innerHTML = found.length ? rows(found, 'search') : `<p class="empty">No song matches "${safe($('words').value.trim())}".</p>`
  showPlaying()
}

const address = () => location.hash.slice(1) || 'home'

function refresh() {
  const from = address()
  const words = $('words')?.value ?? ''
  const focused = document.activeElement?.dataset?.do && { ...document.activeElement.dataset }
  view.innerHTML = Object.hasOwn(pages, from) && from !== 'list' ? pages[from]() : pages.list(from)
  if (from === 'search') { $('words').value = words; $('words').addEventListener('input', search); search() }
  document.querySelectorAll('nav a').forEach(link => {
    const here = link.hash === `#${from}` || (link.hash === '#library' && /^(liked|playlist)/.test(from))
    if (here) link.setAttribute('aria-current', 'page'); else link.removeAttribute('aria-current')
  })
  showPlaying()
  // A button that was pressed is drawn again, so give it its focus back
  if (focused) [...view.querySelectorAll(`[data-do="${focused.do}"]`)].find(b => b.dataset.id === focused.id)?.focus()
}

addEventListener('hashchange', () => { refresh(); scrollTo(0, 0); view.focus({ preventScroll: true }) })

/* ---------- Dialogs ---------- */

function open(title, content) {
  dialog.innerHTML = `<div class="head"><h2 id="dialog-title">${title}</h2><button class="round" data-do="close" aria-label="Close">${icon('close')}</button></div>${content}`
  if (!dialog.open) dialog.showModal()
}

dialog.addEventListener('mousedown', event => { if (event.target === dialog) dialog.close() })

const nameForm = button => `<form method="dialog"><label for="new-name">Playlist name</label><input id="new-name" maxlength="40" required><button class="button main wide">${button}</button></form>`

function onName(action) {
  dialog.querySelector('form').addEventListener('submit', event => {
    const name = $('new-name').value.trim()
    if (!name) { event.preventDefault(); return }
    action(name)
  })
}

function makePlaylist(name, ids = []) {
  const playlist = { id: Date.now().toString(36), name, songs: ids }
  state.playlists.push(playlist)
  save()
  return playlist
}

function openNew() {
  open('New playlist', nameForm('Create playlist'))
  onName(name => { location.hash = `playlist/${makePlaylist(name).id}` })
}

function openAdd(id) {
  const song = songById[id]
  open(`Add ${song.title}`, `
    ${state.playlists.length ? `<ul class="choices">${state.playlists.map(p => `<li><label><input type="checkbox" value="${p.id}" ${p.songs.includes(id) ? 'checked' : ''}>${safe(p.name)}</label></li>`).join('')}</ul>` : ''}
    ${nameForm('Add to a new playlist')}`)
  dialog.querySelectorAll('[type=checkbox]').forEach(box => box.addEventListener('change', () => {
    const playlist = state.playlists.find(p => p.id === box.value)
    playlist.songs = box.checked ? [...playlist.songs, id] : playlist.songs.filter(x => x !== id)
    save()
    notice(box.checked ? `Added to ${playlist.name}` : `Removed from ${playlist.name}`)
  }))
  onName(name => { makePlaylist(name, [id]); notice(`Added to ${name}`) })
}

function openDelete(id) {
  const playlist = state.playlists.find(p => p.id === id)
  open(`Delete ${safe(playlist.name)}?`, '<p>The songs stay in the player.</p><form method="dialog"><button class="button main wide">Delete playlist</button></form>')
  dialog.querySelector('form').addEventListener('submit', () => {
    state.playlists = state.playlists.filter(p => p.id !== id)
    save()
    location.hash = 'library'
  })
}

/* ---------- Start ---------- */

makeQueue()
showControls()
showVolume()
refresh()
showSong()
