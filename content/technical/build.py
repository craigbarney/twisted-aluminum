"""Builds the Technical guide pages for twistedaluminum.com in the magazine (.ts) layout.
Figures use {{path|alt|caption}} placeholders (path relative to content/images, or plugin:<file>),
swapped for Media-library URLs on upload. Diagrams are inline SVG drawn here."""
import json, math, os

HERE = os.path.dirname(os.path.abspath(__file__))
CU, INK, MUTE, LINE = '#c25a2c', '#1d1d1c', '#5f5f5c', '#dcdad6'
FONT = "font-family='Inter,Arial,sans-serif'"

PAGES = [  # key, slug, short name, title
    ('technical', '/technical/', 'Overview', 'Technical guide to twisted aluminum fins'),
    ('twisting-guide', '/technical/twisting-guide/', 'Twisting guide', 'Twisting guide: angle, pitch, direction and the width rule'),
    ('profiles', '/technical/profiles/', 'Profiles', 'Profiles and custom extrusions for twisting'),
    ('lengths-and-jointing', '/technical/lengths-and-jointing/', 'Lengths and jointing', 'Lengths and jointing of twisted fins'),
    ('engineering', '/technical/engineering/', 'Engineering', 'Engineering twisted fins: wind loads, analysis and PE-ready calculations'),
    ('system-and-installation', '/technical/system-and-installation/', 'System and installation', 'Twisted fin system: brackets, fixings and installation'),
    ('finishes', '/technical/finishes/', 'Finishes', 'Finishes for twisted aluminum: powder coating and anodizing'),
    ('manufacturing-and-shipping', '/technical/manufacturing-and-shipping/', 'Manufacturing and shipping', 'Manufacturing and shipping twisted aluminum fins'),
]
SLUG = {k: s for k, s, n, t in PAGES}


# ---------- small HTML helpers ----------
def img(path, alt, cap=''):
    return '{{' + path + '|' + alt + '|' + cap + '}}'


def hero(path, alt, kicker, title, sub):
    k = kicker if kicker else '<a href="/technical/">Technical guide</a>'
    return (f'<section class="ts-hero short">{img(path, alt)}<div class="ts-wrap">'
            f'<p class="ts-kicker">{k}</p><h1>{title}</h1><p class="ts-sub">{sub}</p></div></section>')


def tnav(cur):
    links = ''.join(f'<a href="{s}"' + (' aria-current="page"' if k == cur else '') + f'>{n}</a>' for k, s, n, t in PAGES)
    return f'<nav class="ts-tnav" aria-label="Technical guide"><div class="ts-wrap">{links}</div></nav>'


def facts(pairs):
    return '<dl class="ts-facts"><div class="ts-wrap">' + ''.join(f'<div><dt>{a}</dt><dd>{b}</dd></div>' for a, b in pairs) + '</div></dl>'


def intro(t):
    return f'<section class="ts-intro"><div class="ts-wrap"><p>{t}</p></div></section>'


def chapter(inner, cls='', style=''):
    c = 'ts-chapter' + (' ' + cls if cls else '')
    s = f' style="{style}"' if style else ''
    return f'<section class="{c}"{s}><div class="ts-wrap">{inner}</div></section>'


def head(num, h2, *paras):
    return f'<p class="ts-num">{num}</p><h2>{h2}</h2>' + ''.join(f'<p>{p}</p>' for p in paras)


def text(num, h2, *paras):
    return '<div class="ts-text">' + head(num, h2, *paras) + '</div>'


def split(media, txt, rev=False, align=''):
    st = f' style="align-items: {align}"' if align else ''
    return f'<div class="ts-split{" rev" if rev else ""}"{st}>{media}{txt}</div>'


def media(path, alt, cap='', cls=''):
    return f'<figure class="ts-media{" " + cls if cls else ""}">{img(path, alt, cap)}</figure>'


def diagram(svg, cap=''):
    return f'<figure class="ts-diagram">{svg}' + (f'<figcaption>{cap}</figcaption>' if cap else '') + '</figure>'


def spec(rows, head_row=None):
    h = ''
    if head_row:
        h = '<thead><tr>' + ''.join(f'<th>{c}</th>' for c in head_row) + '</tr></thead>'
    b = ''.join('<tr>' + ''.join(f'<td>{c}</td>' for c in r) + '</tr>' for r in rows)
    return f'<div class="ts-tablewrap"><table class="ts-spec">{h}<tbody>{b}</tbody></table></div>'


def stats(items, dark=False):
    out = ''.join(f'<div><b>{n}<small>{u}</small></b><span>{t}</span></div>' for n, u, t in items)
    return f'<div class="ts-stats">{out}</div>'


def cards(items):
    out = ''
    for it in items:
        top = it.get('svg', '') + (f'<p class="ts-big">{it["big"]}</p>' if it.get('big') else '')
        out += f'<div class="ts-card">{top}<h3>{it["h"]}</h3><p>{it["p"]}</p></div>'
    return f'<div class="ts-cards">{out}</div>'


def ticks(items):
    return '<ul class="ts-ticks">' + ''.join(f'<li>{i}</li>' for i in items) + '</ul>'


def steps(items, six=False):
    return f'<div class="ts-steps{" six" if six else ""}">' + ''.join(f'<div><strong>{a}</strong><span>{b}</span></div>' for a, b in items) + '</div>'


def pager(cur):
    keys = [k for k, *_ in PAGES]
    i = keys.index(cur)
    out = ''
    if i > 0:
        k, s, n, t = PAGES[i - 1]
        out += f'<a href="{s}"><small>Previous</small><strong>{n}</strong></a>'
    else:
        out += '<span></span>'
    if i < len(PAGES) - 1:
        k, s, n, t = PAGES[i + 1]
        out += f'<a class="next" href="{s}"><small>Next</small><strong>{n}</strong></a>'
    return f'<section class="ts-chapter" style="padding: 48px 0"><div class="ts-wrap"><div class="ts-pager">{out}</div></div></section>'


END = ('<section class="ts-end"><div class="ts-wrap"><h2>Try your own pattern in the Wall Designer</h2>'
       '<p style="margin: 0; display: flex; gap: 12px; flex-wrap: wrap"><a class="ta-btn" href="/designer/">Open the Wall Designer</a> '
       '<a class="ta-btn" style="background: transparent; color: #fff !important; border: 1.5px solid #fff" href="/request-a-quote/">Request a quote</a></p></div></section>')


def page(key, *parts):
    return '<div class="ts ts-tech">' + ''.join(parts) + pager(key) + END + '</div>'


# ---------- SVG diagrams ----------
def _mix(a, b, t):
    a = [int(a[i:i + 2], 16) for i in (1, 3, 5)]
    b = [int(b[i:i + 2], 16) for i in (1, 3, 5)]
    return '#%02x%02x%02x' % tuple(round(x + (y - x) * t) for x, y in zip(a, b))


def ribbon(x0, cy, length, width, theta, n=180, thick=3.0, start=-25, view=20):
    """Oblique 3D view of a flat blade twisted along its length. theta(u) gives the twist (deg) added at u in 0..1."""
    d, ev = 0.55, math.radians(view)
    def pt(u, s):
        a = math.radians(start + theta(u))
        y, z = s * math.cos(a), s * math.sin(a)
        return x0 + u * length + d * z * 0.9, cy - y * math.cos(ev) + z * math.sin(ev) * 0.55
    out, top, bot = [], [], []
    for i in range(n):
        u0, u1 = i / n, (i + 1) / n
        p = [pt(u0, -width / 2), pt(u1, -width / 2), pt(u1, width / 2), pt(u0, width / 2)]
        am = math.radians(start + theta((u0 + u1) / 2))
        f = math.cos(am + ev)
        col = _mix('#8d9399', '#f1f3f5', min(1, abs(f) ** 0.7)) if f >= 0 else _mix('#5a5149', '#a39a90', min(1, abs(f) ** 0.7))
        pts = ' '.join(f'{x:.1f},{y:.1f}' for x, y in p)
        out.append(f'<polygon points="{pts}" fill="{col}" stroke="{col}" stroke-width="0.8"/>')
        top.append(p[0]); bot.append(p[3])
    top.append(pt(1, -width / 2)); bot.append(pt(1, width / 2))
    for e in (top, bot):
        out.append('<polyline points="' + ' '.join(f'{x:.1f},{y:.1f}' for x, y in e) + '" fill="none" stroke="#4d5257" stroke-width="1.3"/>')
    for u in (0, 1):
        a, b = pt(u, -width / 2), pt(u, width / 2)
        out.append(f'<line x1="{a[0]:.1f}" y1="{a[1]:.1f}" x2="{b[0]:.1f}" y2="{b[1]:.1f}" stroke="#4d5257" stroke-width="2.2"/>')
    return ''.join(out)


def ramp(a, b, ang, start=0):
    def f(u):
        if u <= a:
            return start
        if u >= b:
            return start + ang
        t = (u - a) / (b - a)
        return start + ang * (0.5 - 0.5 * math.cos(math.pi * t))
    return f


def dim_h(x1, x2, y, label, color=INK):
    return (f'<line x1="{x1}" y1="{y}" x2="{x2}" y2="{y}" stroke="{color}" stroke-width="1.5"/>'
            f'<line x1="{x1}" y1="{y - 8}" x2="{x1}" y2="{y + 8}" stroke="{color}" stroke-width="1.5"/>'
            f'<line x1="{x2}" y1="{y - 8}" x2="{x2}" y2="{y + 8}" stroke="{color}" stroke-width="1.5"/>'
            f'<text x="{(x1 + x2) / 2}" y="{y + 24}" text-anchor="middle" {FONT} font-size="15" font-weight="700" fill="{color}">{label}</text>')


def svg_wrap(w, h, body, label):
    return f'<svg viewBox="0 0 {w} {h}" role="img" aria-label="{label}" xmlns="http://www.w3.org/2000/svg">{body}</svg>'


def svg_four_settings():
    b = ribbon(60, 150, 800, 120, ramp(0.3, 0.7, 180))
    b += (f'<line x1="40" y1="90" x2="40" y2="210" stroke="{CU}" stroke-width="2"/>'
          f'<line x1="32" y1="90" x2="48" y2="90" stroke="{CU}" stroke-width="2"/><line x1="32" y1="210" x2="48" y2="210" stroke="{CU}" stroke-width="2"/>'
          f'<text x="24" y="155" text-anchor="end" {FONT} font-size="16" font-weight="800" fill="{CU}">W</text>')
    b += dim_h(316, 604, 236, 'Pitch – the length the turn happens over', CU)
    b += (f'<path d="M 400 52 A 70 22 0 0 1 520 52" fill="none" stroke="{INK}" stroke-width="2"/>'
          f'<polygon points="520,52 508,44 510,58" fill="{INK}"/>'
          f'<text x="460" y="34" text-anchor="middle" {FONT} font-size="15" font-weight="700" fill="{INK}">Angle 180° · right-hand direction</text>')
    b += (f'<text x="150" y="80" text-anchor="middle" {FONT} font-size="13" fill="{MUTE}">straight</text>'
          f'<text x="770" y="80" text-anchor="middle" {FONT} font-size="13" fill="{MUTE}">straight</text>')
    return svg_wrap(900, 270, b, 'A blade twisted 180 degrees, showing width, pitch, angle and direction')


def svg_width_rule():
    b = ''
    b += ribbon(60, 70, 360, 36, ramp(0, 1, 180))
    b += dim_h(60, 420, 112, '100 mm (4 in) wide · 180° over 2 m (79 in)')
    b += ribbon(60, 230, 720, 72, ramp(0, 1, 180))
    b += dim_h(60, 780, 292, '200 mm (8 in) wide · 180° over 4 m (157 in)')
    b += (f'<rect x="520" y="40" width="330" height="70" rx="10" fill="#f4f3f1"/>'
          f'<text x="685" y="70" text-anchor="middle" {FONT} font-size="17" font-weight="800" fill="{INK}">Same shape, same difficulty</text>'
          f'<text x="685" y="94" text-anchor="middle" {FONT} font-size="15" fill="{CU}" font-weight="700">both k = 10</text>')
    return svg_wrap(900, 330, b, 'Two fins of different size but the same twist ratio are equally easy to twist')


def svg_k_scale():
    x0, x1, kmin, kmax = 190, 870, 2, 12
    X = lambda k: x0 + (k - kmin) / (kmax - kmin) * (x1 - x0)
    zones = [(2, 3, '#8f2d1f', 'Beyond'), (3, 4, '#d9822b', 'Very hard'), (4, 4.5, '#e9b949', ''),
             (4.5, 10, '#6f8f72', 'Standard'), (10, 12, '#3f6b4c', 'Easy')]
    b = ''
    for a, c, col, lab in zones:
        b += f'<rect x="{X(a):.1f}" y="70" width="{X(c) - X(a):.1f}" height="34" fill="{col}"/>'
        if lab:
            b += f'<text x="{(X(a) + X(c)) / 2:.1f}" y="92" text-anchor="middle" {FONT} font-size="14" font-weight="700" fill="#fff">{lab}</text>'
    b += f'<text x="{X(4.25):.1f}" y="128" text-anchor="middle" {FONT} font-size="13" fill="{MUTE}">Hard</text>'
    for k in range(2, 13):
        b += f'<text x="{X(k):.1f}" y="152" text-anchor="middle" {FONT} font-size="13" fill="{MUTE}">{k}</text>'
    for k, lab, sub in [(3, 'k = 3', 'absolute limit, after a trial'), (4, 'k = 4', 'typical tightest twist')]:
        x = X(k)
        anchor = 'end' if k == 3 else 'start'
        dx = -8 if k == 3 else 8
        b += (f'<line x1="{x:.1f}" y1="30" x2="{x:.1f}" y2="112" stroke="{INK}" stroke-width="2.5"/>'
              f'<text x="{x + dx:.1f}" y="34" text-anchor="{anchor}" {FONT} font-size="15" font-weight="800" fill="{INK}">{lab}</text>'
              f'<text x="{x + dx:.1f}" y="54" text-anchor="{anchor}" {FONT} font-size="13" fill="{MUTE}">{sub}</text>')
    b += f'<text x="450" y="182" text-anchor="middle" {FONT} font-size="14" fill="{MUTE}">k = twist length ÷ (width × angle ÷ 90°)</text>'
    return svg_wrap(900, 196, b, 'Scale of twist difficulty from k = 2 to k = 12')


def svg_mini(kind):
    if kind == 'mid':
        b = ribbon(10, 50, 300, 50, ramp(0.36, 0.64, 180))
        b += f'<rect x="124" y="14" width="72" height="72" fill="none" stroke="{CU}" stroke-width="2" stroke-dasharray="5 4" rx="6"/>'
    elif kind == 'end':
        b = ribbon(10, 50, 300, 70, ramp(0, 1, 180))
    else:
        b = ribbon(10, 50, 300, 86, ramp(0, 1, 180))
        b += f'<rect x="4" y="2" width="312" height="96" fill="none" stroke="{CU}" stroke-width="2" stroke-dasharray="5 4" rx="8"/>'
    return svg_wrap(320, 100, b, 'Twisted fin sketch')


def svg_lengths():
    s = 800 / 12.5
    X = lambda m: 50 + m * s
    b = ''
    rows = [(60, 'Single twisted length, mill finish', [(0, 12)]),
            (150, 'Finished part (powder coat or anodize)', [(0, 7.3)]),
            (240, 'Longer finished run – jointed sections', [(0, 7.3), (7.3, 12.4)])]
    for y, lab, segs in rows:
        b += f'<text x="50" y="{y - 14}" {FONT} font-size="15" font-weight="700" fill="{INK}">{lab}</text>'
        for i, (a, c) in enumerate(segs):
            b += f'<rect x="{X(a) + (2 if i else 0):.1f}" y="{y}" width="{X(c) - X(a) - (2 if i else 0):.1f}" height="24" rx="4" fill="{"#9aa0a6" if i % 2 else "#c9cdd1"}"/>'
        if len(segs) > 1:
            jx = X(7.3)
            b += (f'<line x1="{jx:.1f}" y1="{y - 6}" x2="{jx:.1f}" y2="{y + 30}" stroke="{CU}" stroke-width="3"/>'
                  f'<text x="{jx:.1f}" y="{y + 48}" text-anchor="middle" {FONT} font-size="13" font-weight="700" fill="{CU}">joint</text>')
        end = segs[-1][1]
        val = {12: '12 m (39 ft)', 7.3: 'about 7.3 m (24 ft)', 12.4: 'as long as needed'}[end]
        b += f'<text x="{X(end) + 10:.1f}" y="{y + 17}" {FONT} font-size="14" fill="{MUTE}">{val}</text>' if end < 11 else ''
        if end >= 12:
            b += f'<text x="{X(end) - 8:.1f}" y="{y + 17}" text-anchor="end" {FONT} font-size="14" font-weight="700" fill="{INK}">{val}</text>'
    for m in range(0, 13, 2):
        b += (f'<line x1="{X(m):.1f}" y1="300" x2="{X(m):.1f}" y2="306" stroke="{MUTE}"/>'
              f'<text x="{X(m):.1f}" y="322" text-anchor="middle" {FONT} font-size="12" fill="{MUTE}">{m} m</text>')
    b += f'<line x1="{X(0)}" y1="300" x2="{X(12)}" y2="300" stroke="{MUTE}"/>'
    return svg_wrap(900, 334, b, 'Maximum lengths: 12 m mill finish, about 7.3 m finished, longer runs jointed')


def svg_joint():
    b = ''
    # two profile ends (cut-away)
    b += f'<rect x="40" y="90" width="330" height="90" rx="10" fill="#d4d7da" stroke="#8b9095" stroke-width="2"/>'
    b += f'<rect x="530" y="90" width="330" height="90" rx="10" fill="#c4c8cc" stroke="#8b9095" stroke-width="2"/>'
    b += f'<text x="205" y="141" text-anchor="middle" {FONT} font-size="15" font-weight="700" fill="{INK}">Section 07-A</text>'
    b += f'<text x="695" y="141" text-anchor="middle" {FONT} font-size="15" font-weight="700" fill="{INK}">Section 07-B</text>'
    # insert block
    b += f'<rect x="320" y="110" width="260" height="50" rx="6" fill="{CU}" opacity=".92"/>'
    b += f'<text x="450" y="141" text-anchor="middle" {FONT} font-size="14" font-weight="700" fill="#fff">internal insert block</text>'
    # screws
    for x in (335, 565):
        b += (f'<polygon points="{x - 12},44 {x + 12},44 {x + 4},56 {x - 4},56" fill="{INK}"/>'
              f'<rect x="{x - 3}" y="56" width="6" height="22" fill="{INK}"/>'
              f'<line x1="{x}" y1="80" x2="{x}" y2="100" stroke="{INK}" stroke-width="1.5" stroke-dasharray="3 3"/>')
    b += f'<text x="450" y="38" text-anchor="middle" {FONT} font-size="14" font-weight="700" fill="{INK}">flush countersunk screws</text>'
    for x, n in ((205, '1'), (450, '2'), (695, '1')):
        pass
    labels = [(205, 214, '1  Matched pair – numbered ends'), (450, 214, '2  Insert aligns the profile'), (695, 214, '3  Screws pull it tight')]
    for x, y, t in labels:
        b += f'<text x="{x}" y="{y}" text-anchor="middle" {FONT} font-size="14" fill="{MUTE}">{t}</text>'
    b += f'<path d="M 382 135 L 400 135 M 518 135 L 500 135" stroke="#fff" stroke-width="0"/>'
    return svg_wrap(900, 232, b, 'Exploded view of the joint between two fin sections')


# ---------- pages ----------
P = {}

P['technical'] = page('technical',
    hero('styne/styne-polished-fins.jpg', 'Light running along twisted aluminum fins', 'Technical guide', 'Twisted aluminum, specified properly',
         'Everything an architect, engineer or contractor needs – how twisting works, the profiles, jointing, engineering, finishes, and how the parts are made and shipped.'),
    tnav('technical'),
    intro('A twisted fin looks effortless. Behind it are a few firm rules – how wide, how tight, how long – and a process that keeps every fin in a run matching the next. This guide sets them out in one place.'),
    chapter('<p class="ts-num">KEY FIGURES</p><h2>The numbers that shape a design</h2>' + stats([
        ('420', ' mm', '(16.5 in) – the widest profile that can twist anywhere along its length'),
        ('1', ' m', '(39 in) – widest end-to-end twist, with dedicated tooling'),
        ('4×', '', 'width – the typical tightest 90° twist; 3× after a trial'),
        ('12', ' m', '(39 ft) – one twisted length in mill finish'),
    ])),
    chapter('<p class="ts-num">IN THIS GUIDE</p><h2>Seven chapters, start anywhere</h2><div class="ts-guide">' + ''.join(
        f'<a class="ts-gcard" href="{SLUG[k]}"><figure>{img(p, a)}</figure><div><p class="ts-num">{i:02d}</p><h3>{h}</h3><p>{d}</p></div></a>'
        for i, (k, p, a, h, d) in enumerate([
            ('twisting-guide', 'styne/styne-twist-detail.jpg', 'Close-up of a twisted fin surface', 'Twisting guide', 'Angle, pitch, direction and the width rule that decides how tight a twist can be.'),
            ('profiles', 'technical/500mm-mock-up.jpg', 'Full-height mock-up of 500 mm wide twisted profiles', 'Profiles', 'Flat blades, hollow sections, aerofoils – and custom extrusions.'),
            ('lengths-and-jointing', 'styne/styne-fins-row.jpg', 'A row of long twisted fins', 'Lengths and jointing', 'How long one piece can be, and how longer runs join without a step.'),
            ('engineering', 'technical/fea-equivalent-stress.jpg', 'Finite element analysis of a twisted fin', 'Engineering', 'Site wind loads, analysis and a PE-ready calculation package.'),
            ('system-and-installation', 'plugin:carpark-fins-test-build.jpg', 'Test build of twisted fins in the factory', 'System and installation', 'Brackets, fixings and the installation sequence.'),
            ('finishes', 'technical/robot-polishing.jpg', 'Robot polishing a twisted fin', 'Finishes', 'Powder coat, anodizing, polishing – and how coating warranties work.'),
            ('manufacturing-and-shipping', 'technical/crates.jpg', 'Crated twisted fins ready to ship', 'Manufacturing and shipping', 'Twisting, heat treatment, 5-axis machining and crating.'),
        ], 1)) + '<a class="ts-gcard ts-gcta" href="/designer/"><div><p class="ts-num">TRY IT</p><h3>Wall Designer</h3><p>Draw a fin wall, and every fin is checked against these rules as you go.</p><span class="ta-btn">Open the Wall Designer</span></div></a></div>', style='background: var(--ta-sand)'),
    chapter(split('<div class="ts-text"><p class="ts-num">AT A GLANCE</p><h2>Specification summary</h2><p>The standard values we design to. Anything outside them is a conversation, not a no – call us and we will tell you what it takes.</p></div>',
                  spec([['Alloy', '6063 aluminum, twisted in T4 and aged to T6'],
                        ['Profile widths', 'Standard profiles up to 500 mm (20 in)'],
                        ['Twist anywhere', 'Up to 420 mm (16.5 in) wide'],
                        ['Twist end to end', 'Up to 762 mm (30 in) standard tooling; 1 m (39 in) dedicated tooling'],
                        ['Tightest twist', '90° over 4 × width; 3 × after a trial'],
                        ['Twists per fin', 'Several, with changes of direction'],
                        ['Length', '12 m (39 ft) mill finish; about 7.3 m (24 ft) finished'],
                        ['Finishes', 'AAMA 2604 / 2605 powder coat, AAMA 611 anodizing, polished'],
                        ['Engineering', 'Site wind loads, analysis, PE-ready package']]), align='start')),
)

P['twisting-guide'] = page('twisting-guide',
    hero('styne/styne-twist-detail.jpg', 'Close-up of the smooth helical surface of twisted fins', '', 'Twisting guide',
         'Four settings define every twisted fin. One ratio decides how tight it can go.'),
    tnav('twisting-guide'),
    intro('A twisted fin is defined by four things: its width, how far it turns, the length the turn happens over, and which way it turns. Get those right and almost any pattern can be made.'),
    chapter('<p class="ts-num">01 — THE FOUR SETTINGS</p><h2>Width, angle, pitch, direction</h2>' + diagram(svg_four_settings()) +
            '<div style="margin-top: 28px">' + cards([
                {'big': 'W', 'h': 'Width', 'p': 'The face width of the profile. Up to 420 mm (16.5 in) the twist can sit anywhere; wider profiles twist end to end.'},
                {'big': '∠', 'h': 'Angle', 'p': 'How far the profile turns: 45°, 90°, 180° or more.'},
                {'big': 'L', 'h': 'Pitch', 'p': 'The length over which the turn happens. Longer is gentler.'},
                {'big': '↻', 'h': 'Direction', 'p': 'Left- or right-hand, centered on the bar, or reversing along it.'},
            ]) + '</div>'),
    chapter(split('<div class="ts-text"><p class="ts-num">02 — THE WIDTH RULE</p><h2>Difficulty scales with width, not degrees per foot</h2>'
                  '<p>How hard a twist is depends on the width compared with the twist length. A 100 mm (4 in) blade turned 90° over 1 m (39 in) is exactly as hard as a 200 mm (8 in) blade over 2 m (79 in).</p>'
                  '</div>',
                  '<p class="ts-formula">k = twist length ÷ (width × angle ÷ 90°)</p>', align='end') + '<div style="margin-top: 32px">' + diagram(svg_width_rule()) + '</div>', style='background: var(--ta-sand)'),
    chapter('<p class="ts-num">03 — HOW TIGHT</p><h2>Every twist gets a rating</h2>' + diagram(svg_k_scale()) +
            '<div class="ts-split" style="margin-top: 36px; align-items: start"><div class="ts-text"><p>The <strong>typical tightest twist is k = 4</strong>: a 200 mm (8 in) blade turned 90° over 800 mm (32 in). On some profiles we can go to k = 3 – 600 mm (24 in) – after a trial. That is the absolute limit.</p>'
            '<p>The <a href="/designer/">Wall Designer</a> checks every fin against these limits as you draw, and marks anything too tight in amber or red.</p></div>' +
            spec([['10 or more', 'Easy', 'e.g. 200 mm (8 in), 90° over 2,000 mm (79 in)'], ['4.5 – 10', 'Standard', 'Routine production'],
                  ['4 – 4.5', 'Hard', 'Close to the typical limit'], ['3 – 4', 'Very hard', 'Some profiles, after a paid trial'], ['below 3', 'Beyond limit', 'Not offered']],
                 ['k', 'Rating', 'What it means']) + '</div>'),
    chapter('<p class="ts-num">04 — HOW WIDE</p><h2>Three width bands</h2><div class="ts-text"><p style="max-width: 46em">Our twisting clamp is 420 mm (16.5 in) wide. A profile that fits through it can twist anywhere along its length; wider profiles are twisted end to end.</p></div>' + cards([
        {'svg': svg_mini('mid'), 'big': '≤ 420 mm', 'h': 'Twist anywhere (16.5 in)', 'p': 'The twist can sit anywhere along the fin, with straight sections either side.'},
        {'svg': svg_mini('end'), 'big': '≤ 762 mm', 'h': 'End to end (30 in)', 'p': 'End-to-end twists with our standard tooling.'},
        {'svg': svg_mini('wide'), 'big': '≤ 1 m', 'h': 'Dedicated tooling (39 in)', 'p': 'End-to-end twists with dedicated tooling – call us to discuss the tooling cost.'},
    ]), style='background: var(--ta-sand)'),
    chapter(split(media('styne/styne-fins-on-trestles.jpg', 'Twisted aerofoil fins laid out on trestles', 'Several twists, checked fin against fin'),
                  '<div class="ts-text"><p class="ts-num">05 — MORE THAN ONE TWIST</p><h2>Several twists on one fin</h2>'
                  '<p>A single fin can twist more than once and change direction along its length. Leave at least 3 × the profile width of straight between twists. Each extra twist is a separate operation, so it adds cost.</p></div>')),
    chapter('<p class="ts-num">06 — DESIGN FOR VALUE</p><h2>Three habits that keep cost down</h2>' + cards([
        {'big': '1', 'h': 'Repeat a few twists', 'p': 'Every different twist needs its own machine set-up. Repeating the same few twists keeps cost down.'},
        {'big': '2', 'h': 'Round the numbers', 'p': 'Round angles to 15° steps and twist lengths to 100 mm (4 in).'},
        {'big': '3', 'h': '3–5 twist lengths', 'p': 'In a random pattern, keep to 3–5 different twist lengths. Fin heights can still vary freely.'},
    ]), cls='ts-dark'),
)

P['profiles'] = page('profiles',
    hero('technical/500mm-mock-up.jpg', 'Full-height mock-up of 500 mm wide twisted profiles in the factory', '', 'Profiles and custom extrusions',
         'A family of proven extrusions designed for twisting, joining and fixing – and bespoke sections when a standard one is not the right fit.'),
    tnav('profiles'),
    facts([('Standard widths', 'Up to 500 mm (20 in)'), ('Alloy', '6063, T4 → T6'), ('Joining and fixing', 'Built into every profile'), ('Custom', 'Bespoke dies on request')]),
    chapter('<p class="ts-num">01 — STANDARD RANGE</p><h2>Three families</h2>' + cards([
        {'svg': svg_wrap(320, 90, '<rect x="20" y="40" width="280" height="10" rx="3" fill="#b9bdc1"/>', 'Flat blade section'), 'h': 'Flat blade', 'p': 'Light screens and interiors. The simplest and most economical twist.'},
        {'svg': svg_wrap(320, 90, '<rect x="40" y="22" width="240" height="46" rx="4" fill="none" stroke="#9aa0a6" stroke-width="7"/>', 'Rectangular hollow section'), 'h': 'Rectangular hollow', 'p': 'Stiffer fins for longer spans and exterior screens.'},
        {'svg': svg_wrap(320, 90, '<path d="M 20 45 C 60 12, 170 14, 300 40 L 300 50 C 170 76, 60 78, 20 45 Z" fill="none" stroke="#9aa0a6" stroke-width="6"/><line x1="110" y1="24" x2="110" y2="66" stroke="#9aa0a6" stroke-width="5"/><line x1="200" y1="27" x2="200" y2="63" stroke="#9aa0a6" stroke-width="5"/>', 'Multi-cell aerofoil section'), 'h': 'Multi-cell aerofoil', 'p': 'Large façade fins, stiff enough to span between floors, with crisp leading and trailing edges.'},
    ])),
    chapter(split(media('technical/aerofoil-section-drawing.jpg', 'Cross-section drawing of a multi-cell aerofoil profile', 'Standard multi-cell aerofoil', 'contain'),
                  text('02 — BUILT IN', 'Joining and fixing already worked out',
                       'Every profile in the range has internal features for joining and fixing, so brackets and joints are already designed before your project starts.',
                       'Up to 420 mm (16.5 in) the twist can sit anywhere along the fin; wider profiles twist end to end – up to 1 m (39 in) with dedicated tooling.')), style='background: var(--ta-sand)'),
    '<section class="ts-chapter"><div class="ts-wrap"><div class="ts-mosaic">'
    f'<figure>{img("technical/500mm-mock-up.jpg", "Full-height mock-up of 500 mm wide twisted profiles", "A full-height mock-up of 500 mm (20 in) profiles")}</figure>'
    f'<figure>{img("technical/aerofoil-profile-ends.jpg", "Ends of twisted multi-cell aerofoil profiles", "Multi-cell aerofoil ends")}</figure>'
    f'<figure>{img("styne/styne-twisting-line-crop.jpg", "Twisted hollow aerofoil fins on trestles", "Hollow sections after twisting")}</figure>'
    '</div></div></section>',
    chapter('<p class="ts-num">03 — CUSTOM EXTRUSIONS</p><h2>When standard is not right</h2><div class="ts-text"><p style="max-width: 46em">We design a bespoke extrusion with your team – shaped for the twist you want, for strength under load, for how it fixes back to the structure and for the finish you specify.</p></div>' + steps([
        ('Concept', 'Your design intent, sightlines and key dimensions.'),
        ('Section design', 'Wall thickness, cells and fixing features modeled for twisting and for load.'),
        ('Die', 'The extrusion die is made to the approved section.'),
        ('First article', 'A trial twist is made and inspected before production begins.'),
    ]), cls='ts-dark'),
    chapter(split('<div class="ts-text"><p class="ts-num">04 — CAD AND BIM</p><h2>Models for your drawings</h2><p>CAD models of our standard profiles are in the <a href="/architects-engineers-contractors/#downloads">downloads library</a>. A BIM library is in development.</p></div>',
                  '<div class="ts-text"><p><a class="ta-btn" href="/architects-engineers-contractors/#downloads">Go to downloads</a></p></div>', align='center')),
)

P['lengths-and-jointing'] = page('lengths-and-jointing',
    hero('styne/styne-fins-row.jpg', 'A row of long twisted aluminum fins', '', 'Lengths and jointing',
         'We can twist any length that can be transported. Longer finished runs are jointed so neatly the twist runs straight through.'),
    tnav('lengths-and-jointing'),
    facts([('One piece, mill finish', '12 m (39 ft)'), ('Finished part', 'About 7.3 m (24 ft)'), ('Longer runs', 'Jointed sections'), ('Joint position', 'On straight sections')]),
    chapter('<p class="ts-num">01 — LENGTHS</p><h2>How long one piece can be</h2>' + diagram(svg_lengths(), 'The finished length is set by the coating or anodizing line. Most projects choose shorter handling sections that are easier to lift, finish and install.')),
    chapter('<p class="ts-num">02 — THE JOINT</p><h2>Three parts to a clean joint</h2>' + diagram(svg_joint()) +
            '<div style="margin-top: 28px">' + cards([
                {'big': '01', 'h': 'Matched pairs', 'p': 'Each section is numbered, so mating ends meet in sequence and the twist runs on without a step.'},
                {'big': '02', 'h': 'Internal insert block', 'p': 'Aligns the profile across the joint.'},
                {'big': '03', 'h': 'Flush countersunk screws', 'p': 'Pull the joint tight for a clean line.'},
            ]) + '</div>', style='background: var(--ta-sand)'),
    chapter(split(media('technical/countersunk-fixing.jpg', 'Machined countersunk hole for a flush joint screw', 'Countersunk holes let the screws sit flush'),
                  text('03 — PLANNED WITH THE PATTERN', 'Joints where you will not see them',
                       'Joints are planned with the twist pattern, so they fall on straight sections where they are least visible.',
                       'Every section is marked and matched to its place on the building, so the crew assembles each run in order.'), rev=True)),
)

P['engineering'] = page('engineering',
    hero('styne/styne-house-after-full.jpg', 'Styne House with twisted fins across the façade – design render', '', 'Engineering',
         'Every installation is engineered for where it will stand – wind loads, analysis and a package ready for your engineer to stamp.'),
    tnav('engineering'),
    intro('We calculate wind and structural loads for the project location, check stress and deflection in the twisted profile, and design each connection to suit local code requirements.'),
    chapter('<p class="ts-num">THE PROCESS</p><h2>From site to stamped drawings</h2>' + steps([
        ('Site', 'Location, exposure and building geometry.'),
        ('Wind loads', 'Zones and design pressures for the façade.'),
        ('Analysis', 'Stress and deflection in the twisted profile.'),
        ('Connections', 'Brackets and anchors designed to suit.'),
        ('Code check', 'Against local requirements.'),
        ('PE-ready package', 'Calculations and drawings for stamping.'),
    ], six=True), cls='ts-dark'),
    chapter(split(media('technical/wind-zone-model.jpg', 'Building model used to set wind zones on a fin façade', 'Wind zones and design pressures', 'contain tall'),
                  text('01 — WIND', 'Loads for the actual site',
                       'Wind loads are set for the project location and the building’s shape. A building model splits the façade into zones, each with its own design pressure, so fins at corners and edges are checked for the higher loads they see.'))),
    chapter('<div class="ts-split" style="margin-bottom: 32px; align-items: end"><div class="ts-text"><p class="ts-num">02 — ANALYSIS</p><h2>Stress and deflection in the twist</h2></div>'
            '<div class="ts-text"><p>A twisted profile does not behave like a straight one. We model the actual twisted shape with finite element analysis and check stress and deflection under the design load.</p></div></div>'
            '<div class="ts-pair">' + media('technical/fea-equivalent-stress.jpg', 'Finite element analysis of a twisted fin showing equivalent stress', 'Equivalent stress', 'contain') +
            media('technical/fea-total-deformation.jpg', 'Finite element analysis showing total deformation of a twisted fin under load', 'Total deformation under design load', 'contain') + '</div>', style='background: var(--ta-sand)'),
    chapter(split('<div class="ts-text"><p class="ts-num">03 — THE PACKAGE</p><h2>A PE-ready package</h2><p>We prepare calculations and drawings ready for review and stamping by the project’s licensed Professional Engineer, so your engineer of record starts from a complete, checked design.</p><p class="ts-note">Stamping is by the project’s licensed Professional Engineer.</p></div>',
                  ticks(['Load calculations for the site', 'Analysis of the profile and its connections', 'Shop drawings and connection details', 'Code check against local requirements', 'A package ready for PE review and stamping']), align='start')),
)

P['system-and-installation'] = page('system-and-installation',
    hero('plugin:carpark-fins-test-build.jpg', 'Test build of twisted fins inside the factory', '', 'System and installation',
         'Every twisted profile ships with the brackets and fixings to install it, designed together so the system goes up as engineered.'),
    tnav('system-and-installation'),
    chapter(split(media('technical/connection-detail-drawing.jpg', 'Exploded connection drawing of a twisted fin bracket', 'Typical connection detail', 'contain tall'),
                  text('01 — ONE SYSTEM', 'Fins, brackets and fixings designed together',
                       '<strong>Variable brackets</strong> take up site tolerances and suit different wall fixings. <strong>Fixed brackets</strong> are designed and engineered to suit a specific fixing point.',
                       'Every component is marked and matched, so the crew can work quickly and accurately.'))),
    chapter('<p class="ts-num">02 — COMPONENTS</p><h2>What is in the box</h2>' + cards([
        {'h': 'Structure connectors', 'p': 'Fix the system back to the slab or structure.'},
        {'h': 'Support beams', 'p': 'Carry the profiles; connectors align beam to beam.'},
        {'h': 'Base bracket', 'p': 'Locates each profile at its starting level.'},
        {'h': 'Angled profile brackets', 'p': 'Set fin angles such as 0°, 15°, 30° and 45°.'},
        {'h': 'Alignment guide', 'p': 'Keeps every profile true during installation.'},
        {'h': 'End caps', 'p': 'Close profile and beam ends neatly.'},
        {'h': 'Stainless steel fixings', 'p': 'Bolts, washers and nuts for each connection.'},
        {'h': 'Isolation sheets', 'p': 'Separate dissimilar metals against galvanic corrosion.'},
    ]), style='background: var(--ta-sand)'),
    chapter('<p class="ts-num">03 — INSTALLATION</p><h2>Five steps on site</h2>' + steps([
        ('Connectors', 'Fix the structure connectors to the slab.'),
        ('Beams', 'Mount the support beams, with isolation sheets between dissimilar metals.'),
        ('Base brackets', 'Set the base brackets at the starting level.'),
        ('Profiles', 'Connect each profile and align it with the guide.'),
        ('Finish off', 'Fix the angled brackets, then the end caps.'),
    ]), cls='ts-dark'),
    chapter(split(media('plugin:carpark-fins-polished-2.jpg', 'Polished twisted fins installed on a car park', 'Installed and aligned', 'tall'),
                  text('04 — WHO DOES WHAT', 'We supply, your contractor installs',
                       'Every system ships with a step-by-step installation guide written for that project.',
                       'Large projects can be trial-assembled in our factory first, so the fit is proven before anything goes to site.'), rev=True)),
)

SW = lambda items: '<div class="ts-swatches">' + ''.join(f'<div><i style="background: {c}"></i><span>{n}</span></div>' for n, c in items) + '</div>'

P['finishes'] = page('finishes',
    hero('styne/styne-polished-fins.jpg', 'Light running along polished twisted aluminum fins', '', 'Finishes',
         'Powder coat, anodizing and polishing – applied after every twist and hole, so the finish is never stressed by forming.'),
    tnav('finishes'),
    facts([('Powder coat', 'AAMA 2604 / 2605'), ('Anodizing', 'AAMA 611 Class I / II'), ('Applicators', 'QUALICOAT-approved only'), ('Polished', 'By robot')]),
    chapter(split(media('technical/robot-polishing.jpg', 'Robot polishing a twisted aerofoil fin', 'Polished by robot, so every fin matches'),
                  text('01 — FINISH LAST', 'Formed first, finished after',
                       'Every part is twisted, machined and fabricated before it is finished, so the coating is never stretched by forming.',
                       'Coating is carried out only by QUALICOAT-approved applicators, to AAMA standards.'))),
    chapter('<div class="ts-split" style="align-items: start"><div class="ts-text"><p class="ts-num">02 — POWDER COAT</p><h2>AAMA 2604 and 2605</h2>'
            '<p><strong>AAMA 2604</strong> high-performance powder for most exterior and interior work. <strong>AAMA 2605</strong> fluoropolymer powder for high-rise, coastal or harsh exposure. Custom color matching is available.</p>'
            + SW([('White', '#f3f2ee'), ('Silver gray', '#a7abaf'), ('Charcoal', '#3d3f41'), ('Black', '#141414'), ('Bronze', '#6b4b33'), ('Terracotta', '#b4562f')]) +
            '</div><div class="ts-text"><p class="ts-num">03 — ANODIZING</p><h2>AAMA 611</h2>'
            '<p><strong>Class I</strong> for exteriors and <strong>Class II</strong> for interiors, keeping the metallic character of the aluminum.</p>'
            + SW([('Clear', 'linear-gradient(135deg,#d9dcdf,#b7bbbf)'), ('Champagne', 'linear-gradient(135deg,#d8c7a4,#b9a37c)'), ('Bronze', 'linear-gradient(135deg,#7a5a3f,#53392a)'), ('Black', 'linear-gradient(135deg,#3a3a3a,#111)')]) +
            '</div></div><p class="ts-note" style="margin-top: 28px">Colors on screen are indicative only. Physical samples on request.</p>', style='background: var(--ta-sand)'),
    chapter('<p class="ts-num">04 — SELECTION GUIDE</p><h2>Which finish where</h2>' + spec([
        ['Powder coat', 'AAMA 2604', 'Most exterior and interior uses', 'Both'],
        ['Fluoropolymer powder', 'AAMA 2605', 'High-rise, coastal, harsh exposure', 'Exterior'],
        ['Anodize Class I', 'AAMA 611', 'Exteriors and high-wear areas', 'Both'],
        ['Anodize Class II', 'AAMA 611', 'Interiors', 'Interior'],
        ['Polished', '–', 'Feature and interior work', 'Both']], ['Finish', 'Standard', 'Best for', 'Use'])),
    chapter(split('<div class="ts-text"><p class="ts-num">05 — WARRANTIES</p><h2>Coating warranties, backed by the coater</h2>'
                  '<p>We subcontract coating only to QUALICOAT-approved applicators, who guarantee the finish they apply – so the coating warranty is backed by the coater’s own certified process. The period depends on the coating, the exposure and how the façade is looked after, and is confirmed with your quote.</p></div>',
                  '<div class="ts-text"><p>Longer coating warranties require a maintenance plan to be in place – typically regular cleaning and inspection of the coated surfaces, recorded through the life of the building. We will set out what is needed for the warranty you are after.</p>'
                  + ticks(['Clean periodically with mild detergent, water and a soft cloth, then rinse', 'Avoid abrasive pads and solvents', 'Keep a record of cleaning and inspection']) + '</div>', align='start'), cls='ts-dark'),
    chapter('<p class="ts-num">06 — SPECIALTY</p><h2>Beyond solid colors</h2>' + cards([
        {'svg': svg_wrap(320, 70, '<defs><pattern id="wg" width="40" height="70" patternUnits="userSpaceOnUse"><rect width="40" height="70" fill="#a8774c"/><path d="M0 10 Q20 4 40 10 M0 28 Q20 34 40 28 M0 48 Q20 42 40 48" stroke="#8a5d38" stroke-width="3" fill="none"/></pattern></defs><rect width="320" height="70" rx="10" fill="url(#wg)"/>', 'Wood grain swatch'), 'h': 'Wood grain', 'p': 'The look of timber with the durability of aluminum.'},
        {'svg': svg_wrap(320, 70, '<defs><linearGradient id="mt" x1="0" x2="1"><stop offset="0" stop-color="#6c6f73"/><stop offset=".5" stop-color="#d6d9dc"/><stop offset="1" stop-color="#7d8186"/></linearGradient></defs><rect width="320" height="70" rx="10" fill="url(#mt)"/>', 'Metallic swatch'), 'h': 'Metallic powders', 'p': 'Metallic and anodized-look effects in a powder finish.'},
        {'svg': svg_wrap(320, 70, '<defs><pattern id="tx" width="8" height="8" patternUnits="userSpaceOnUse"><rect width="8" height="8" fill="#55585b"/><circle cx="2" cy="2" r="1.2" fill="#6c7074"/><circle cx="6" cy="6" r="1.2" fill="#46494c"/></pattern></defs><rect width="320" height="70" rx="10" fill="url(#tx)"/>', 'Textured swatch'), 'h': 'Textured', 'p': 'A tactile surface that softens reflections.'},
    ])),
)

P['manufacturing-and-shipping'] = page('manufacturing-and-shipping',
    hero('technical/factory-interior.jpg', 'Inside an Alubend factory', '', 'Manufacturing and shipping',
         'Twisting, heat treatment, machining, finishing and packing – all within the Alubend group, so tolerances, schedules and quality stay in our hands.'),
    tnav('manufacturing-and-shipping'),
    facts([('Factories', 'USA · UK · Vietnam'), ('Alloy', '6063, T4 → T6'), ('Machining', '5-axis CNC'), ('Shipping', 'Worldwide, in custom crates')]),
    chapter('<p class="ts-num">THE PROCESS</p><h2>From extrusion to crate</h2>' + steps([
        ('Twist', 'Set angle over a set length, fin by fin.'),
        ('Heat treat', 'Twisted in T4, aged to T6.'),
        ('Machine', 'Holes and joints on 5-axis CNC.'),
        ('Finish', 'Powder coat, anodize or polish.'),
        ('Inspect', 'Checked fin against fin.'),
        ('Crate', 'Foam, timber frame, wrap.'),
    ], six=True), cls='ts-dark'),
    chapter(split(media('styne/styne-twisting-line-crop.jpg', 'A batch of twisted fins laid out on trestles', 'Each batch checked fin against fin', 'tall'),
                  text('01 — TWISTING', 'On our own machines',
                       'Profiles are twisted on our own machines to a set angle over a set length, then laid out with the rest of their batch and checked against each other.'))),
    chapter(split(media('technical/heat-treatment-oven.jpg', 'Twisted aluminum profiles loaded into a heat treatment oven', 'Aged in our ovens after twisting'),
                  text('02 — HEAT TREATMENT', 'Twist soft, then harden',
                       'We twist 6063 aluminum in the T4 temper, when it forms cleanly, then age it to T6 for full strength.'), rev=True), style='background: var(--ta-sand)'),
    chapter(split(media('technical/five-axis-machining-profile.jpg', 'A profile being machined on a 5-axis CNC machine', '5-axis CNC machining'),
                  text('03 — 5-AXIS MACHINING', 'Holes that line up on a curved surface',
                       'Fixing holes, joint pockets and end details are machined on 5-axis CNC machines, so they line up on a twisted surface.',
                       'Powder coating, anodizing and robot polishing follow, after all forming and machining.'))),
    chapter('<div class="ts-split" style="margin-bottom: 32px; align-items: end"><div class="ts-text"><p class="ts-num">04 — PACKING AND SHIPPING</p><h2>Crates built around the fins</h2></div>'
            '<div class="ts-text"><p>Twisted fins do not stack like straight lengths, so every shipment gets crates built around its fins. Each fin is wrapped in foam and supported in a timber frame, then the crate is closed and wrapped. We ship worldwide.</p></div></div>'
            '<div class="ts-row3">'
            f'<figure>{img("technical/packing-twisted-fins.jpg", "Twisted fins laid in a packing frame", "Supported in a timber frame")}</figure>'
            f'<figure>{img("styne/styne-packing-foam.jpg", "Twisted fins wrapped in foam", "Wrapped in foam")}</figure>'
            f'<figure>{img("technical/crates.jpg", "Finished timber crates wrapped in film ready to ship", "Crated and wrapped")}</figure>'
            '</div>', style='background: var(--ta-sand)'),
)

if __name__ == '__main__':
    order = [k for k, *_ in PAGES]
    titles = {k: t for k, s, n, t in PAGES}
    json.dump({'order': order, 'pages': {k: {'title': titles[k], 'html': P[k]} for k in order}},
              open(os.path.join(HERE, 'pages.json'), 'w'), ensure_ascii=False)
    for k in order:
        open(os.path.join(HERE, k + '.html'), 'w').write(P[k])
    print(len(P), 'pages')
