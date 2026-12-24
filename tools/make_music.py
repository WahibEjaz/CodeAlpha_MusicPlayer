"""Makes the six songs from nothing but maths, so no recording is copied.

pip install numpy scipy, and have ffmpeg installed. Then: python tools/make_music.py
"""
import subprocess
import sys
from functools import lru_cache
from pathlib import Path

import numpy as np
from scipy.io import wavfile
from scipy.signal import butter, fftconvolve, sosfilt

RATE = 44100
OUT = Path(__file__).resolve().parent.parent / 'public' / 'music'
STEPS = {'C': 0, 'D': 2, 'E': 4, 'F': 5, 'G': 7, 'A': 9, 'B': 11}


def hz(note):
    """'F#4' or 'Bb3' as a frequency."""
    step = STEPS[note[0]] + {'#': 1, 'b': -1}.get(note[1], 0)
    return 440 * 2 ** ((step + 12 * (int(note[-1]) - 4) - 9) / 12)


def times(seconds):
    return np.arange(int(seconds * RATE)) / RATE


def soften(sound, attack=0.004, release=0.05):
    """No clicks at the start and the end."""
    a, r = int(attack * RATE), min(int(release * RATE), len(sound))
    sound[:a] *= np.linspace(0, 1, a)
    sound[-r:] *= np.linspace(1, 0, r)
    return sound


def band(sound, low, high):
    if low and high:
        return sosfilt(butter(2, [low, high], 'band', fs=RATE, output='sos'), sound)
    return sosfilt(butter(2, low or high, 'high' if low else 'low', fs=RATE, output='sos'), sound)


noise = np.random.default_rng(7).standard_normal(RATE * 70)

# ---------------------------------------------------------------- instruments


@lru_cache(None)
def string(f, seconds, bright=0.8, ring=1.0):
    """A plucked string. High overtones are quieter and fade sooner."""
    t = times(seconds)
    total = 0
    for k in range(1, 15):
        if f * k > 15000:
            break
        pitch = f * k * np.sqrt(1 + 0.00008 * k * k)
        total += np.sin(k * np.pi * 0.23) / k ** (2 - bright) * np.exp(-t * (0.9 + 0.55 * k) * (f / 220) ** 0.5 / ring) * np.sin(2 * np.pi * pitch * t)
    total[:900] += band(noise[:900], 1500, 6000) * np.linspace(0.12, 0, 900)
    return soften(total * 0.7, 0.002)


@lru_cache(None)
def keys(f, seconds):
    """An electric piano."""
    t = times(seconds)
    body = np.sin(2 * np.pi * f * t + 1.3 * np.exp(-t * 5) * np.sin(2 * np.pi * f * t))
    bell = 0.12 * np.exp(-t * 9) * np.sin(2 * np.pi * f * 7 * t)
    return soften((body * np.exp(-t * 1.1) + bell) * (1 + 0.12 * np.sin(2 * np.pi * 4.6 * t)) * 0.5, 0.006, 0.12)


@lru_cache(None)
def pad(f, seconds):
    t = times(seconds)
    total = 0
    for detune in (0.9965, 1, 1.0035):
        for k in range(1, 9):
            total += np.sin(2 * np.pi * f * detune * k * t + k * detune) / k ** 1.9
    return soften(total * 0.16, min(1.4, seconds / 3), min(1.6, seconds / 3))


@lru_cache(None)
def bass(f, seconds):
    t = times(seconds)
    return soften((np.sin(2 * np.pi * f * t) + 0.35 * np.sin(4 * np.pi * f * t) * np.exp(-t * 5) + 0.12 * np.sin(6 * np.pi * f * t) * np.exp(-t * 9)) * np.exp(-t * 0.9) * 0.8, 0.008, 0.06)


@lru_cache(None)
def flute(f, seconds):
    t = times(seconds)
    phase = 2 * np.pi * f * t + 0.05 * f / 5.2 * np.minimum(t * 1.4, 1) * np.sin(2 * np.pi * 5.2 * t) * 0.16
    tone = np.sin(phase) + 0.22 * np.sin(2 * phase) + 0.07 * np.sin(3 * phase)
    breath = band(noise[:len(t)], max(300, f * 0.8), min(9000, f * 3)) * 0.05
    return soften((tone + breath) * 0.4, 0.07, 0.14)


@lru_cache(None)
def synth(f, seconds):
    t = times(seconds)
    return soften(sum(np.sin(2 * np.pi * f * k * t) / k * np.exp(-t * (2 + k * 1.6)) for k in range(1, 12) if f * k < 14000) * 0.45, 0.003, 0.03)


@lru_cache(None)
def drum(kind):
    n = noise[:RATE]
    t = times(1)
    if kind == 'kick':
        return soften(np.sin(2 * np.pi * (46 * t + 5.2 * (1 - np.exp(-t * 26)))) * np.exp(-t * 7.5), 0.001)
    if kind == 'snare':
        return soften(band(n, 900, 7500) * np.exp(-t * 19) * 0.5 + np.sin(2 * np.pi * 188 * t) * np.exp(-t * 24) * 0.45, 0.001)
    if kind == 'hat':
        return soften(band(n, 7500, None) * np.exp(-t * 62) * 0.3, 0.001)
    if kind == 'open':
        return soften(band(n, 7000, None) * np.exp(-t * 13) * 0.22, 0.001)
    if kind == 'clap':
        return sum(np.roll(band(n, 800, 5200) * np.exp(-t * 34) * 0.36 * (t < 0.9), int(d * RATE)) for d in (0, 0.011, 0.024))
    if kind == 'brush':
        return soften(band(n, 2500, 9000) * np.exp(-t * 15) * 0.22, 0.02)
    # The two hands of a tabla
    if kind == 'na':
        return soften(sum(a * np.sin(2 * np.pi * 294 * k * t) * np.exp(-t * d) for k, a, d in ((1, 0.25, 22), (2, 0.6, 17), (3, 0.4, 24), (4, 0.15, 34))) + band(n, 2000, 8000) * np.exp(-t * 130) * 0.4, 0.001)
    if kind == 'tin':
        return soften(sum(a * np.sin(2 * np.pi * 294 * k * t) * np.exp(-t * d) for k, a, d in ((1, 0.55, 7), (2, 0.2, 11))) + band(n, 1500, 6000) * np.exp(-t * 150) * 0.2, 0.001)
    if kind == 'ge':
        return soften(np.sin(2 * np.pi * (78 * t + 7 * (t - (1 - np.exp(-t * 9)) / 9))) * np.exp(-t * 6.5) * 0.95, 0.002)
    if kind == 'ke':
        return soften(band(n, 300, 1600) * np.exp(-t * 55) * 0.55, 0.001)
    raise ValueError(kind)


# ---------------------------------------------------------------- the desk


class Song:
    def __init__(self, tempo, beats, tail=3.0, swing=0.0, seed=1):
        self.beat = 60 / tempo
        self.length = beats * self.beat + tail
        self.dry = np.zeros((int(self.length * RATE) + RATE, 2))
        self.wet = np.zeros_like(self.dry)
        self.swing = swing
        self.random = np.random.default_rng(seed)

    def add(self, sound, beat, volume=1.0, pan=0.0, room=0.2):
        half = beat % 1
        if self.swing and abs(half - 0.5) < 0.01:
            beat += self.swing
        start = max(0, int((beat * self.beat + self.random.normal(0, 0.003)) * RATE))
        sound = sound[:len(self.dry) - start]
        volume *= 1 + self.random.normal(0, 0.05)
        both = sound[:, None] * volume * np.array([np.cos((pan + 1) * np.pi / 4), np.sin((pan + 1) * np.pi / 4)])
        self.dry[start:start + len(sound)] += both
        if room:
            self.wet[start:start + len(sound)] += both * room

    def play(self, instrument, notes, beat, beats, volume=1.0, pan=0.0, room=0.2, **shape):
        """Notes as text: 'C4 E4 G4' sounds together."""
        for note in notes.split():
            self.add(instrument(hz(note), round(beats * self.beat, 4), **shape), beat, volume, pan, room)

    def line(self, instrument, text, beat, volume=1.0, pan=0.0, room=0.3, hold=1.15, **shape):
        """A melody as text: 'E4:1.5 G4:.5 -:2'. The number is the length in beats, and - is a rest."""
        for part in text.split():
            note, beats = part.split(':')
            beats = float(beats)
            if note != '-':
                self.play(instrument, note, beat, beats * hold, volume, pan, room, **shape)
            beat += beats
        return beat

    def beats(self, kind, pattern, bar, volume=1.0, pan=0.0, room=0.08, step=0.5):
        """A drum pattern as text: 'x..x' where o is a quiet hit."""
        for i, mark in enumerate(pattern):
            if mark != '.':
                self.add(drum(kind), bar + i * step, volume * (1 if mark == 'x' else 0.45), pan, room)

    def save(self, name, title, room=2.2, low=-6, high=8):
        t = times(room)
        tail = np.random.default_rng(3).standard_normal((len(t), 2)) * np.exp(-t * 3.2 / room * 2)[:, None]
        tail = np.stack([band(tail[:, i], 180, 6500) for i in (0, 1)], 1)
        tail /= np.sqrt((tail ** 2).sum(0))
        mix = self.dry + 1.5 * np.stack([fftconvolve(self.wet[:, i], tail[:, i])[:len(self.dry)] for i in (0, 1)], 1)
        mix = mix[:int(self.length * RATE)]
        mix = np.tanh(mix / np.abs(mix).max() * 1.5)
        fade = int(2.5 * RATE)
        mix[-fade:] *= np.linspace(1, 0, fade)[:, None] ** 1.5
        wav = OUT / f'{name}.wav'
        wavfile.write(wav, RATE, (mix / np.abs(mix).max() * 0.89 * 32767).astype(np.int16))
        subprocess.run(['ffmpeg', '-y', '-loglevel', 'error', '-i', wav, '-af', f'bass=g={low}:f=110,treble=g={high}:f=2600,loudnorm=I=-16:TP=-1.5:LRA=11', '-ar', '44100', '-b:a', '112k',
                        '-metadata', f'title={title}', '-metadata', 'artist=Saaz', OUT / f'{name}.mp3'], check=True)
        wav.unlink()
        print(name, f'{self.length:.0f}s')


# ---------------------------------------------------------------- the songs


def canal_road():
    song = Song(82, 96, swing=0.09, seed=11)
    chords = [('F3 A3 C4 E4', 'F2'), ('E3 G3 B3 D4', 'E2'), ('D3 F3 A3 C4 E4', 'D2'), ('C3 E3 G3 B3', 'C2')]
    tune = ['E5:1 G5:1.5 A5:1.5 G5:.5 E5:1.5 D5:2', 'C5:1 D5:1 E5:2 -:.5 G4:.5 A4:1 C5:2',
            'E5:1 G5:1 C6:1.5 A5:.5 G5:1.5 E5:.5 D5:2', 'E5:1.5 D5:.5 C5:1 A4:1 C5:3 -:1']
    for bar in range(24):
        chord, root = chords[bar % 4]
        at = bar * 4
        song.play(keys, chord, at, 2.4, 0.36, -0.15, 0.35)
        song.play(keys, chord, at + 2.5, 1.4, 0.24, -0.15, 0.35)
        if 2 <= bar:
            song.beats('hat', 'xoxoxoxo', at, 0.75, 0.25)
        if 4 <= bar < 22:
            song.line(bass, f'{root}:1.5 {root}:1 {root}:.5 {root}:1', at, 0.75, 0, 0, 0.9)
        if 4 <= bar < 15 or 17 <= bar < 22:
            song.beats('kick', 'x....x..', at, 0.95)
            song.beats('snare', '..x...x.', at, 0.55, 0.05, 0.2)
    for bar, i in ((8, 0), (10, 1), (12, 2), (14, 3), (17, 0), (19, 3)):
        song.line(string, tune[i], bar * 4, 0.55, 0.2, 0.45, 1.8, bright=0.5)
    song.add(band(noise[:int(song.length * RATE)], 300, 5000) * 0.006, 0, 1, 0, 0)  # a little tape hiss
    song.save('canal-road', 'Canal Road')


def monsoon_window():
    song = Song(60, 64, tail=5, seed=12)
    chords = ['D3 A3 C#4 F#4', 'B2 F#3 A3 D4', 'G2 D3 B3 F#4', 'A2 E3 B3 E4']
    steps = ['D4 A4 C#5 F#5 E5 C#5 A4 F#4', 'B3 F#4 A4 D5 C#5 A4 F#4 D4', 'G3 D4 B4 F#5 D5 B4 A4 D4', 'A3 E4 B4 E5 C#5 B4 A4 E4']
    for bar in range(16):
        chord = bar // 2 % 4
        if bar % 2 == 0:
            song.play(pad, chords[chord], bar * 4, 9.5, 0.34, 0, 0.5)
        if bar >= 2:
            for i, note in enumerate(steps[chord].split()):
                song.play(string, note, bar * 4 + i * 0.5, 2.6, 0.34 if i % 4 else 0.46, 0.35 * np.sin(i), 0.6, bright=0.35, ring=1.5)
    song.line(flute, '-:2 A5:3 F#5:1 E5:2 D5:5 -:3 B5:3 A5:1 F#5:4 E5:5 -:3', 16, 0.3, -0.2, 0.8, 1)
    song.line(flute, 'F#5:2 A5:2 C#6:3 B5:1 A5:5 -:3 D6:3 B5:1 A5:4', 44, 0.27, -0.2, 0.8, 1)
    size = int(song.length * RATE)
    rain = band(noise[:size], 700, 9000) * (0.05 + 0.012 * np.sin(2 * np.pi * times(song.length)[:size] / 11))
    song.add(soften(rain, 3, 3), 0, 0.8, 0, 0)
    for drop in song.random.uniform(0, 62, 90):
        song.add(string(float(song.random.uniform(1500, 3400)), 0.12), drop, 0.035, song.random.uniform(-0.9, 0.9), 0.8)
    song.save('monsoon-window', 'Monsoon Window', room=3.4, low=0, high=5)


def paper_kites():
    song = Song(116, 128, seed=13)
    chords = [('D4 F#4 A4 D5', 'D2'), ('C#4 E4 A4 C#5', 'A2'), ('D4 F#4 B4 D5', 'B2'), ('D4 G4 B4 D5', 'G2')]
    tune = ['A5:1 F#5:.5 A5:.5 B5:1 A5:1 F#5:1.5 E5:.5 E5:2', 'D5:1 E5:.5 F#5:.5 A5:1 F#5:1 E5:1.5 D5:.5 B4:2',
            'A5:1 F#5:.5 A5:.5 D6:1 B5:1 A5:1.5 F#5:.5 E5:2', 'F#5:1 E5:1 D5:1 B4:1 D5:3 -:1']
    for bar in range(32):
        chord, root = chords[bar % 4]
        at, high = bar * 4, chord.split()
        for step, i in enumerate((0, 2, 1, 3, 2, 1, 3, 2)):
            song.play(string, high[i], at + step * 0.5, 1.1, 0.42 if step % 4 else 0.55, -0.3, 0.25, bright=0.9)
        if 4 <= bar < 30:
            song.line(bass, f'{root}:.5 {root}:.5 -:.5 {root}:.5 {root}:.5 {root}:.5 -:.5 {root}:.5', at, 0.62, 0, 0, 0.9)
            song.beats('kick', 'x.x.x.x.' if bar >= 8 else 'x...x...', at, 0.8)
        if 8 <= bar < 30:
            song.beats('clap', '..x...x.', at, 0.7, 0.1, 0.25)
            song.beats('hat', '.x.x.x.x', at, 0.6, 0.3)
        if bar % 8 == 7 and bar < 30:
            song.beats('open', '......x.', at, 0.8, 0.3)
    for start in (8, 20):
        for i in range(4):
            song.line(flute, tune[i], (start + i * 2) * 4, 0.42, 0.15, 0.4, 0.92)
    for i in range(2):
        song.line(string, tune[i], (16 + i * 2) * 4, 0.6, 0.25, 0.4, 1.4, bright=1.0)
    song.save('paper-kites', 'Paper Kites')


def last_rickshaw_home():
    song = Song(94, 100, tail=4, seed=14)
    # D Eb F G A Bb C, close to the mood of raag Bhairavi
    lines = ['D5:1 Eb5:.5 D5:.5 C5:1 D5:1 F5:1.5 Eb5:.5 D5:2', 'F5:1 G5:.5 A5:.5 G5:1 F5:1 Eb5:1 F5:.5 Eb5:.5 D5:2',
             'A5:1 Bb5:.5 A5:.5 G5:1 F5:.5 G5:.5 A5:1.5 G5:.5 F5:2', 'D6:1 C6:.5 Bb5:.5 A5:1 G5:1 F5:.5 Eb5:.5 D5:3',
             'D5:.5 F5:.5 Eb5:.5 G5:.5 F5:.5 A5:.5 G5:.5 Bb5:.5 A5:1 G5:.5 F5:.5 Eb5:.5 C5:.5 D5:1']
    for bar in range(25):
        at = bar * 4
        for i, note in enumerate(('A2', 'D3', 'D3', 'D2')):  # the drone, like a tanpura
            song.play(string, note, at + i, 5, 0.42, -0.35 + 0.2 * i, 0.5, bright=1.3, ring=3.2)
        if 4 <= bar < 24:  # keherwa, a beat of eight
            song.beats('ge', 'x...o...' if bar % 4 != 3 else 'x..xo.x.', at, 0.85, -0.2, 0.15)
            song.beats('na', 'x..x..x.', at, 0.5, 0.2, 0.2)
            song.beats('tin', '..x....x', at, 0.42, 0.2, 0.2)
            song.beats('ke', '....x.o.' if bar % 2 else '....x...', at, 0.5, -0.1)
        if 12 <= bar < 24:
            song.beats('clap', '....x...', at, 0.25, 0.3, 0.4)
    for bar, i in ((4, 0), (6, 1), (8, 0), (10, 2), (12, 3), (14, 4), (16, 2), (18, 4), (20, 3), (22, 0)):
        song.line(string, lines[i], bar * 4, 0.62, 0.15, 0.5, 2.2, bright=1.1, ring=1.4)
    for bar, i in ((12, 1), (16, 0), (20, 1)):
        song.line(flute, lines[i], bar * 4, 0.2, -0.3, 0.7, 1)
    song.save('last-rickshaw-home', 'Last Rickshaw Home', room=2.8, low=0, high=5)


def rooftop_stars():
    song = Song(92, 96, tail=4, seed=15)
    chords = [('F#3 A3 C#4', 'F#2', 'F#4 A4 C#5 F#5'), ('D3 F#3 A3', 'D2', 'D4 F#4 A4 E5'), ('A3 C#4 E4', 'A2', 'A4 C#5 E5 A5'), ('E3 G#3 B3', 'E2', 'E4 G#4 B4 F#5')]
    for bar in range(24):
        chord, root, high = chords[bar % 4]
        at, high = bar * 4, high.split()
        song.play(pad, chord, at, 5, 0.4, 0, 0.4)
        if bar >= 2:
            for i in range(16):
                note = high[(i * 3 + bar // 4) % 4]
                for echo, level in ((0, 1), (0.75, 0.35), (1.5, 0.14)):
                    song.play(synth, note, at + i * 0.25 + echo, 0.5, 0.2 * level, 0.5 if (i + echo * 2) % 2 else -0.5, 0.3)
        if 4 <= bar < 23:
            for i in range(8):
                song.play(bass, root, at + i * 0.5, 0.42, 0.55 if i % 2 else 0.68, 0, 0)
        if 8 <= bar < 23 and bar != 15:
            song.beats('kick', 'x...x.x.' if bar % 2 else 'x...x...', at, 0.9)
            song.beats('snare', '..x...x.', at, 0.6, 0, 0.5)
            song.beats('hat', 'oxoxoxox', at, 0.4, 0.3)
    song.line(flute, 'C#5:3 E5:1 F#5:4 E5:2 C#5:2 B4:4', 12 * 4, 0.34, 0, 0.7, 1)
    song.line(flute, 'C#5:2 E5:2 A5:3 G#5:1 F#5:4 E5:4 C#5:3 E5:1 F#5:4 A5:2 G#5:2 E5:4', 16 * 4, 0.34, 0, 0.7, 1)
    song.save('rooftop-stars', 'Rooftop Stars', room=3)


def chai_at_four():
    song = Song(124, 132, seed=16)
    chords = [('G2', 'B3 D4 F#4'), ('E2', 'B3 D4 G4'), ('A2', 'C4 E4 G4'), ('D2', 'C4 F#4 A4'), ('B2', 'A3 D4 F#4'), ('E2', 'G#3 D4 F4'), ('A2', 'G3 C4 E4'), ('D2', 'F#3 C4 E4')]
    tune = ['D5:2 B4:1 G5:2 F#5:1 E5:1.5 D5:.5 C5:1 A4:3', 'F#5:2 D5:1 G#5:1 F5:1 D5:1 E5:1.5 C5:.5 A4:1 F#4:3',
            'B4:1 D5:1 G5:1 B5:2 G5:1 A5:1 G5:1 E5:1 F#5:3', 'A5:1 F#5:1 D5:1 F5:2 E5:1 C5:1 E5:1 F#5:1 G5:3']
    for bar in range(44):
        root, chord = chords[bar % 8]
        at = bar * 3
        song.play(bass, root, at, 1.7, 0.6, -0.1, 0.05)
        for beat in (1, 2):
            song.play(string, chord, at + beat, 0.9, 0.3 if beat == 1 else 0.24, -0.25, 0.25, bright=0.6)
        if 8 <= bar < 42:
            song.beats('brush', '.xx', at, 0.75, 0.3, 0.2, step=1)
            song.beats('kick', 'x..', at, 0.35, 0, 0.1, step=1)
            if bar % 4 == 3:
                song.beats('brush', '.....x', at, 0.4, 0.3, 0.2)
    for bar, i in ((8, 0), (12, 1), (16, 2), (20, 3), (32, 0), (36, 3)):
        song.line(string, tune[i], bar * 3, 0.68, 0.2, 0.35, 1.7, bright=0.75)
    for bar, i in ((24, 2), (28, 1), (32, 2), (36, 1)):
        song.line(keys, tune[i], bar * 3, 0.3, 0.1, 0.4, 1.2)
    song.save('chai-at-four', 'Chai at Four')


if __name__ == '__main__':
    OUT.mkdir(parents=True, exist_ok=True)
    wanted = sys.argv[1:]
    for make in (canal_road, monsoon_window, paper_kites, last_rickshaw_home, rooftop_stars, chai_at_four):
        if not wanted or make.__name__.replace('_', '-') in wanted:
            make()
