"""Draws the six covers as patterns. Run: python tools/make_covers.py"""
from math import cos, pi, sin
from pathlib import Path

OUT = Path(__file__).resolve().parent.parent / 'public' / 'covers'


def points(pairs):
    return ' '.join(f'{x:.1f},{y:.1f}' for x, y in pairs)


def star(cx, cy, outer, inner, tips, turn=0.0):
    return points((cx + (outer if i % 2 == 0 else inner) * sin(turn + i * pi / tips), cy - (outer if i % 2 == 0 else inner) * cos(turn + i * pi / tips)) for i in range(tips * 2))


def save(name, background, shapes):
    svg = f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 400"><rect width="400" height="400" fill="{background}"/>{"".join(shapes)}</svg>\n'
    (OUT / f'{name}.svg').write_text(svg)


def canal_road():
    """Water: rows of half circles, with the sun low over them."""
    shapes = ['<circle cx="284" cy="116" r="66" fill="#ffc857"/>']
    colors = ['#1f7a8c', '#2a9d8f', '#14505c', '#1f7a8c', '#2a9d8f']
    for row, color in enumerate(colors):
        y, shift = 180 + row * 50, 50 if row % 2 else 0
        for x in range(-shift, 401, 100):
            shapes.append(f'<circle cx="{x + 50}" cy="{y}" r="50" fill="{color}"/><circle cx="{x + 50}" cy="{y}" r="30" fill="#f4efe6" opacity=".22"/>')
        shapes.append(f'<rect y="{y}" width="400" height="60" fill="{color}"/>')
    save('canal-road', '#f08a5d', shapes)


def monsoon_window():
    """Rain across four panes."""
    shapes = []
    for i, (x, y) in enumerate(((24, 24), (212, 24), (24, 212), (212, 212))):
        fill = ('#5c80bc', '#4a6fa5', '#3f5f94', '#6b8fc9')[i]
        shapes.append(f'<clipPath id="p{i}"><rect x="{x}" y="{y}" width="164" height="164"/></clipPath><g clip-path="url(#p{i})"><rect x="{x}" y="{y}" width="164" height="164" fill="{fill}"/>')
        for n in range(12):
            a, b = x - 60 + n * 23, y + (n * 61 + i * 37) % 130 - 20
            shapes.append(f'<path d="M{a} {b}l-22 66M{a + 40} {b + 80}l-15 45" stroke="#e8f0ff" stroke-width="{5 if n % 3 else 9}" stroke-linecap="round"/>')
        shapes.append('</g>')
    save('monsoon-window', '#f2c14e', shapes)


def paper_kites():
    """Three kites with bows on their strings."""
    shapes = []
    for x, y, s, one, two in ((128, 130, 1.0, '#e4572e', '#ffc914'), (290, 92, 0.6, '#17bebb', '#f4efe6'), (278, 262, 1.15, '#76b041', '#e4572e')):
        shapes.append(f'<path d="M{x} {y + 96 * s}q{30 * s} {60 * s} {-20 * s} {110 * s}t{10 * s} {130 * s}" fill="none" stroke="#17324d" stroke-width="4"/>')
        shapes.append(f'<polygon points="{points(((x, y - 90 * s), (x + 74 * s, y), (x, y + 96 * s), (x - 74 * s, y)))}" fill="{one}"/>')
        shapes.append(f'<polygon points="{points(((x, y - 90 * s), (x + 74 * s, y), (x, y)))}" fill="{two}"/><polygon points="{points(((x, y + 96 * s), (x - 74 * s, y), (x, y)))}" fill="{two}"/>')
    save('paper-kites', '#a9def9', shapes)


def last_rickshaw_home():
    """Flowers like the ones painted on rickshaws and trucks."""
    shapes = []
    colors = ['#ffd23f', '#ee4266', '#3bceac', '#f79d65']
    for row in range(2):
        for column in range(2):
            cx, cy, color = 100 + column * 200, 100 + row * 200, colors[row * 2 + column]
            petals = ''.join(f'<ellipse cx="{cx}" cy="{cy - 52}" rx="19" ry="38" transform="rotate({a} {cx} {cy})"/>' for a in range(0, 360, 45))
            shapes.append(f'<circle cx="{cx}" cy="{cy}" r="94" fill="#2b2d6e"/><g fill="{color}">{petals}</g><circle cx="{cx}" cy="{cy}" r="21" fill="#fffaf0"/><circle cx="{cx}" cy="{cy}" r="9" fill="#ee4266"/>')
    for x, y in ((0, 0), (200, 0), (400, 0), (0, 200), (200, 200), (400, 200), (0, 400), (200, 400), (400, 400)):
        shapes.append(f'<polygon points="{star(x, y, 38, 15, 4)}" fill="#ffd23f"/>')
    save('last-rickshaw-home', '#c8102e', shapes)


def rooftop_stars():
    """An eight pointed star pattern above the roofs."""
    shapes = []
    for row in range(4):
        for column in range(4):
            x, y = 50 + column * 100, 40 + row * 78
            big = (row * 3 + column) % 4 == 0
            shapes.append(f'<polygon points="{star(x, y, 34 if big else 17, 17 if big else 8, 8)}" fill="{"#ffd166" if big else "#8ecae6"}"/>')
    roofs = [(0, 306), (60, 306), (60, 280), (130, 280), (130, 322), (190, 322), (190, 292), (262, 292), (262, 262), (318, 262), (318, 312), (400, 312), (400, 400), (0, 400)]
    shapes.append(f'<polygon points="{points(roofs)}" fill="#ef476f"/>')
    for x, y in ((78, 300), (104, 300), (208, 314), (278, 284), (296, 284), (346, 336), (30, 330)):
        shapes.append(f'<rect x="{x}" y="{y}" width="13" height="19" fill="#ffd166"/>')
    save('rooftop-stars', '#1d3557', shapes)


def chai_at_four():
    """Four cups seen from above."""
    shapes = ['<path d="M0 0H200V200H0ZM200 200H400V400H200Z" fill="#7fb7be"/>']
    for x, y, turn in ((100, 100, 40), (300, 100, 130), (100, 300, -50), (300, 300, 210)):
        shapes.append(f'<g transform="rotate({turn} {x} {y})"><circle cx="{x}" cy="{y}" r="78" fill="#fffaf3"/><path d="M{x + 44} {y - 13}h38a13 13 0 0 1 0 26h-38z" fill="#dd6e42"/><circle cx="{x}" cy="{y}" r="50" fill="#dd6e42"/><circle cx="{x}" cy="{y}" r="41" fill="#a9683a"/><path d="M{x - 22} {y + 6}a24 24 0 0 1 24 -26" fill="none" stroke="#d9a066" stroke-width="7" stroke-linecap="round"/></g>')
    save('chai-at-four', '#d3ede6', shapes)


if __name__ == '__main__':
    OUT.mkdir(parents=True, exist_ok=True)
    for draw in (canal_road, monsoon_window, paper_kites, last_rickshaw_home, rooftop_stars, chai_at_four):
        draw()
