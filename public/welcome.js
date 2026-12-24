// The covers on the first page play their song. One at a time.
const audio = new Audio()
const covers = [...document.querySelectorAll('[data-song]')]
let current = null

const show = () => covers.forEach(cover => {
  const playing = cover === current && !audio.paused
  cover.setAttribute('aria-pressed', playing)
})

covers.forEach(cover => cover.addEventListener('click', () => {
  if (cover === current && !audio.paused) { audio.pause(); return }
  if (cover !== current) {
    current = cover
    audio.src = `/music/${cover.dataset.song}.mp3`
  }
  audio.play().catch(() => { current = null; show() })
}))

for (const event of ['play', 'pause', 'ended']) audio.addEventListener(event, show)
