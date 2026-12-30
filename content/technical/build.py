"""Builds the Technical guide pages for twistedaluminum.com in the magazine (.ts) layout.
Figures use {{path|alt|caption}} placeholders (path relative to content/images, or plugin:<file>),
swapped for Media-library URLs on upload. Diagrams are inline SVG drawn here."""
import json, math, os, sys
sys.path.insert(0, os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'spec'))
import spec_text

HERE = os.path.dirname(os.path.abspath(__file__))
CU, INK, MUTE, LINE = '#c25a2c', '#1d1d1c', '#5f5f5c', '#dcdad6'
FONT = "font-family='Inter,Arial,sans-serif'"

PAGES = [  # key, slug, short name, title
    ('technical', '/technical/', 'Overview', 'Technical guide to twisted aluminum fins'),
    ('twisting-guide', '/technical/twisting-guide/', 'Twisting guide', 'Twisting guide: angle, pitch, direction and the width rule'),
    ('design-options', '/technical/design-options/', 'Design options', 'Design options for twisted fin façades: patterns, spans, angles and kinetic fins'),
    ('profiles', '/technical/profiles/', 'Profiles', 'Profiles and custom extrusions for twisting'),
    ('lengths-and-jointing', '/technical/lengths-and-jointing/', 'Lengths and jointing', 'Lengths and jointing of twisted fins'),
    ('engineering', '/technical/engineering/', 'Engineering', 'Engineering twisted fins: wind loads, analysis and PE-ready calculations'),
    ('system-and-installation', '/technical/system-and-installation/', 'System and installation', 'Twisted fin system: brackets, fixings and installation'),
    ('finishes', '/technical/finishes/', 'Finishes', 'Finishes for twisted aluminum: powder coating and anodizing'),
    ('manufacturing-and-shipping', '/technical/manufacturing-and-shipping/', 'Manufacturing and shipping', 'Manufacturing and shipping twisted aluminum fins'),
    ('specification', '/technical/specification/', 'Specification', 'Twisted aluminum fin specification: spec sheet and guide specification 10 71 13'),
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



PROF = json.load(open(os.path.join(HERE, 'profiles.json')))
PDATA = [  # name, kg/m, surface m2/m, cells
    ('100x22.5', 1.230, 0.209, 1), ('150x30', 2.678, 0.311, 3), ('200x35', 3.991, 0.411, 3),
    ('225x40', 4.515, 0.464, 3), ('250x40', 4.914, 0.513, 3), ('275x45', 7.038, 0.566, 3),
    ('300x45', 7.559, 0.615, 3), ('400x56', 9.927, 0.818, 3), ('500x69', 12.467, 1.023, 3)]


def pid(n):
    return 'tp' + n.replace('.', '-')


def prof_symbols():
    syms = ''.join(f'<symbol id="{pid(n)}" viewBox="-2 -2 {v["w"] + 4} {v["h"] + 4}"><path d="{v["d"]}" fill="none" stroke="#3d4146" stroke-width="1.1" vector-effect="non-scaling-stroke"/></symbol>'
                   for n, v in PROF.items())
    return f'<svg width="0" height="0" style="position: absolute" aria-hidden="true">{syms}</svg>'


def inch(mm):
    v = mm / 25.4
    return f'{v:.1f}'.rstrip('0').rstrip('.')


def prof_lineup():
    y, body = 0, ''
    for n, v in PROF.items():
        w, h = v['w'], v['h']
        body += (f'<use href="#{pid(n)}" x="70" y="{y}" width="{w + 4}" height="{h + 4}"/>'
                 f'<text x="60" y="{y + h / 2 + 5:.1f}" text-anchor="end" {FONT} font-size="13" font-weight="700" fill="{INK}">{w:g}</text>')
        y += h + 14
    # 420 clamp line
    body += (f'<line x1="{70 + 420}" y1="-6" x2="{70 + 420}" y2="{y}" stroke="{CU}" stroke-width="1.5" stroke-dasharray="5 4"/>'
             f'<text x="{70 + 424}" y="{y - 4}" {FONT} font-size="12" font-weight="700" fill="{CU}">420 mm clamp</text>')
    return svg_wrap(590, y + 6, body, 'The nine standard aerofoil profiles drawn to the same scale')


def prof_table():
    rows = ''
    for n, kg, m2, cells in PDATA:
        v = PROF[n]
        w, h = v['w'], v['h']
        tw = 'Anywhere' if w <= 420 else 'End to end'
        rows += (f'<tr><td><svg class="ts-pthumb" viewBox="0 0 {w + 4} {h + 4}" style="width: {w / 500 * 100:.0f}%"><use href="#{pid(n)}"/></svg>'
                 f'<strong>{w:g} × {h:g}</strong></td>'
                 f'<td>{w:g} × {h:g} mm<br><span>{inch(w)} × {inch(h)} in</span></td>'
                 f'<td>{"Single cell" if cells == 1 else "3 cells, 2 ribs"}</td>'
                 f'<td>{kg:.2f} kg/m<br><span>{kg * 0.67197:.2f} lb/ft</span></td>'
                 f'<td>{m2:.3f} m²/m<br><span>{m2 * 3.28084:.2f} ft²/ft</span></td>'
                 f'<td>{tw}</td></tr>')
    return ('<div class="ts-tablewrap"><table class="ts-spec ts-ptable"><thead><tr><th>Profile</th><th>Size</th><th>Section</th><th>Weight</th><th>Surface</th><th>Twist</th></tr></thead>'
            f'<tbody>{rows}</tbody></table></div>')


def vfin_elev(starts, length=220, width=22, gap=44, ang=180, x0=30, y0=20, pitch=0.3):
    """Elevation of vertical fins; starts = position (0..1) of each fin's twist."""
    out = ''
    for i, st in enumerate(starts):
        a, b = max(0, st), min(1, st + pitch)
        g = ribbon(0, 0, length, width, ramp(a, b, ang), n=90, start=-25, view=20)
        out += f'<g transform="translate({x0 + i * gap} {y0 + length}) rotate(-90)">{g}</g>'
    return out


def svg_patterns():
    n = 8
    pats = [('Wave', [0.35 + 0.25 * math.sin(i / (n - 1) * 2 * math.pi) for i in range(n)]),
            ('Gradient', [0.1 + 0.55 * i / (n - 1) for i in range(n)]),
            ('Random', [0.55, 0.15, 0.4, 0.62, 0.22, 0.48, 0.3, 0.58]),
            ('Aligned', [0.35] * n)]
    body = ''
    for k, (lab, st) in enumerate(pats):
        ox = k * 440 % 880
        oy = (k // 2) * 300
        body += f'<g transform="translate({ox} {oy})">' + vfin_elev(st, x0=60, gap=44) + f'<text x="60" y="268" {FONT} font-size="16" font-weight="800" fill="{INK}">{lab}</text></g>'
    return svg_wrap(880, 590, body, 'Four twist patterns: wave, gradient, random and aligned')


def svg_spans():
    b = ''
    fl = [50, 175, 300]
    def fins(x0, y1, y2, n=7, w=24):
        out = ''
        for i in range(n):
            g = ribbon(0, 0, y2 - y1, w, ramp(0.3, 0.7, 180), n=70, start=-25, view=20)
            out += f'<g transform="translate({x0 + i * 46} {y2}) rotate(-90)">{g}</g>'
        return out
    # left panel
    for y in fl:
        b += f'<rect x="20" y="{y}" width="390" height="12" fill="#bdbab5"/>'
    b += fins(50, fl[0] + 12, fl[1]) + fins(50, fl[1] + 12, fl[2])
    b += f'<text x="20" y="34" {FONT} font-size="15" font-weight="800" fill="{INK}">Floor to floor</text>'
    # right panel
    b += f'<rect x="490" y="{fl[0] + 12}" width="390" height="{fl[2] - fl[0] - 12}" fill="#e3ebf0"/>'
    b += f'<rect x="490" y="{fl[1]}" width="40" height="12" fill="#bdbab5"/>'
    for y in (fl[0], fl[2]):
        b += f'<rect x="490" y="{y}" width="390" height="12" fill="#bdbab5"/>'
    b += fins(560, fl[0] + 12, fl[2], w=30)
    b += f'<text x="490" y="34" {FONT} font-size="15" font-weight="800" fill="{INK}">Double height – past a tall window</text>'
    b += f'<text x="880" y="{fl[2] + 36}" text-anchor="end" {FONT} font-size="13" fill="{MUTE}">fixed at the floors above and below</text>'
    b += f'<text x="20" y="{fl[2] + 36}" {FONT} font-size="13" fill="{MUTE}">fixed at each slab</text>'
    return svg_wrap(900, 350, b, 'Fins spanning floor to floor, and double height past a tall window')


def svg_kinetic():
    b = ''
    for k, (lab, rot) in enumerate([('Morning', -35), ('Midday', 0), ('Afternoon', 35)]):
        ox = 30 + k * 290
        b += f'<g transform="translate({ox} 0)">'
        for i in range(5):
            cx, cy = 40 + i * 48, 90
            b += f'<g transform="translate({cx} {cy}) rotate({rot})"><ellipse rx="21" ry="5" fill="#9aa0a6"/></g>'
        sx = 140 + rot * 3.2
        b += f'<circle cx="{sx:.0f}" cy="22" r="10" fill="#e9b949"/><text x="140" y="140" text-anchor="middle" {FONT} font-size="14" font-weight="700" fill="{INK}">{lab}</text></g>'
    b += f'<text x="450" y="172" text-anchor="middle" {FONT} font-size="13" fill="{MUTE}">Plan view – each fin turns on its own axis to follow the sun</text>'
    return svg_wrap(900, 184, b, 'Motorised fins turning to follow the sun through the day')



DOWNLOADS = ('<div class="ts-cards">'
    '<a class="ts-card ts-dl" href="[[file:spec/twisted-aluminum-spec-sheet.pdf]]" download><p class="ts-big">PDF</p><h3>Specification sheet</h3><p>Two pages: key figures, the nine standard profiles, materials, finishes and engineering.</p></a>'
    '<a class="ts-card ts-dl" href="[[file:spec/twisted-aluminum-spec-10-71-13.docx]]" download><p class="ts-big">DOCX</p><h3>Guide specification</h3><p>Section 10 71 13 in Word, ready to edit into your project specification.</p></a>'
    '<a class="ts-card ts-dl" href="[[file:spec/twisted-aluminum-spec-10-71-13.txt]]" download><p class="ts-big">TXT</p><h3>Plain text</h3><p>The same guide specification as plain text, for any spec-writing software.</p></a>'
    '</div>')



SECT = json.load(open(os.path.join(HERE, 'sections.json')))


def span_tool():
    data = []
    for n, kgm, m2, cells in PDATA:
        a_exp = kgm / 2.70 * 1000
        r = a_exp / SECT[n]['A']          # trim the drawing line width out of the computed section
        data.append({'n': n.replace('x', ' × '), 'w': PROF[n]['w'], 'I': round(SECT[n]['Ix'] * r), 'S': round(SECT[n]['Sx'] * r)})
    js = json.dumps(data).replace('"', '&quot;')
    return ('<div class="ts-span" data-ta-span="' + js + '">'
            '<div class="ts-span-in">'
            '<label>Design wind pressure on the fins <span><input type="number" data-k="p" value="1.0" step="0.1" min="0.1"> <select data-k="u"><option value="kpa">kPa</option><option value="psf">psf</option></select></span></label>'
            '<label>Deflection limit <span><select data-k="d"><option value="175">span ÷ 175</option><option value="240">span ÷ 240</option><option value="360">span ÷ 360</option></select></span></label>'
            '<label>Floor to floor height <span><input type="number" data-k="f" value="3.6" step="0.1" min="2"> <b data-k="fu">m</b></span></label>'
            '</div><div class="ts-span-out"></div>'
            '<p class="ts-note">Indicative only. Each fin is treated as a single span between two supports, with the wind on its full face and bending about its weaker axis – the worst case for a twisted fin. '
            'Aluminum 6063-T6, allowable bending stress 104 MPa (15.2 ksi), E = 69,600 MPa (10,100 ksi). Section properties are taken from our profile drawings. '
            'Every project is engineered for its own site, wind zones and fixings.</p></div>')


# ---------- pages ----------
P = {}


# ---------- System and installation diagrams ----------
def _fin(x, y, s, ang=0, cx=200, cy=28, stroke='#3d4146', fill='#e3e5e7', dash='', op=1):
    d = PROF['400x56']['d']
    da = f' stroke-dasharray="{dash}"' if dash else ''
    return (f'<g transform="translate({x},{y}) rotate({ang},{cx * s},{cy * s}) scale({s})" opacity="{op}">'
            f'<path d="{d}" fill="none" stroke="{stroke}" stroke-width="{1.4 / s:.2f}"{da}/></g>')


def _aerofoil(x, y, w, h, ang=0, fill='#e6e8ea', stroke='#6b7075', dash='', op=1, sw=1.6):
    """Simple aerofoil outline centred at (x, y), long axis horizontal before rotation."""
    a, b = w / 2, h / 2
    p = (f'M {-a} 0 C {-a} {-b * 1.05} {-a * .55} {-b} 0 {-b} C {a * .55} {-b} {a} {-b * .3} {a} 0 '
         f'C {a} {b * .3} {a * .55} {b} 0 {b} C {-a * .55} {b} {-a} {b * 1.05} {-a} 0 Z')
    da = f' stroke-dasharray="{dash}"' if dash else ''
    return f'<path d="{p}" transform="translate({x},{y}) rotate({ang})" fill="{fill}" stroke="{stroke}" stroke-width="{sw}"{da} opacity="{op}"/>'


def _tag(n, x, y, r=13):
    return (f'<circle cx="{x}" cy="{y}" r="{r}" fill="{CU}"/>'
            f'<text x="{x}" y="{y + 5}" text-anchor="middle" {FONT} font-size="14" font-weight="800" fill="#fff">{n}</text>')


def svg_system():
    """Plan section through one fin connection: slab, box bracket, wall beam, fin bracket, fin."""
    b = '<defs><pattern id="conc" width="22" height="22" patternUnits="userSpaceOnUse"><rect width="22" height="22" fill="#e9e7e3"/>' \
        '<circle cx="5" cy="6" r="1.6" fill="#b9b5ae"/><circle cx="15" cy="15" r="1.2" fill="#b9b5ae"/><path d="M14 4 l4 2 -4 2z" fill="#c8c4bd"/></pattern></defs>'
    # slab
    b += f'<rect x="20" y="392" width="960" height="70" fill="url(#conc)" stroke="#a9a59e" stroke-width="1.5"/>'
    b += f'<text x="36" y="438" {FONT} font-size="14" font-weight="700" fill="{MUTE}">SLAB OR STRUCTURE</text>'
    # box bracket (stainless) – base plate + two cheeks
    b += f'<rect x="372" y="380" width="96" height="12" fill="#b8bec4" stroke="#5d646b" stroke-width="1.4"/>'
    b += f'<rect x="378" y="296" width="10" height="84" fill="#b8bec4" stroke="#5d646b" stroke-width="1.4"/>'
    b += f'<rect x="452" y="296" width="10" height="84" fill="#b8bec4" stroke="#5d646b" stroke-width="1.4"/>'
    for x in (392, 448):  # anchors into slab
        b += f'<rect x="{x - 3}" y="392" width="6" height="40" fill="#5d646b"/>'
    # wall beam (aluminium box) sits between cheeks
    b += f'<rect x="388" y="232" width="64" height="64" fill="#dfe2e5" stroke="#4b5157" stroke-width="2"/>'
    b += f'<rect x="394" y="238" width="52" height="52" fill="#fff" stroke="#4b5157" stroke-width="1.2"/>'
    # isolation sheets
    b += f'<line x1="387" y1="298" x2="387" y2="378" stroke="{CU}" stroke-width="3"/><line x1="453" y1="298" x2="453" y2="378" stroke="{CU}" stroke-width="3"/>'
    b += f'<line x1="392" y1="230" x2="448" y2="230" stroke="{CU}" stroke-width="3"/>'
    # bolts through cheeks
    b += f'<line x1="368" y1="340" x2="472" y2="340" stroke="#30353a" stroke-width="3"/>'
    # fin bracket (T-plate) from beam to fin
    b += f'<rect x="396" y="219" width="48" height="10" fill="#b8bec4" stroke="#5d646b" stroke-width="1.4"/>'
    b += f'<rect x="415" y="160" width="10" height="59" fill="#b8bec4" stroke="#5d646b" stroke-width="1.4"/>'
    # fins: centre one plus neighbours, 10 mm apart (s = 0.8 px/mm)
    s = 0.8
    b += '<clipPath id="sysclip"><rect x="20" y="0" width="640" height="400"/></clipPath><g clip-path="url(#sysclip)">'
    for i, op in ((-1, .35), (1, .35)):
        b += _fin(260 + i * 328, 115, s, op=op)
    b += '</g>'
    b += _fin(260, 115, s)
    # ghost fin at 30°
    b += _fin(260, 115, s, ang=-30, cx=200, cy=56, stroke=CU, dash='6 5')
    b += f'<text x="560" y="52" {FONT} font-size="14" font-weight="700" fill="{CU}">fin angle set by the bracket</text>'
    # dims
    b += f'<line x1="486" y1="160" x2="486" y2="392" stroke="{MUTE}" stroke-width="1"/>'
    for y in (160, 232, 392):
        b += f'<line x1="480" y1="{y}" x2="492" y2="{y}" stroke="{MUTE}" stroke-width="1"/>'
    b += f'<text x="498" y="201" {FONT} font-size="13" fill="{MUTE}">fin offset to suit</text>'
    b += f'<text x="498" y="317" {FONT} font-size="13" fill="{MUTE}">set-out from slab</text>'
    # tags
    for n, x, y, lx, ly in ((1, 330, 360, 376, 360), (2, 330, 262, 388, 262), (3, 360, 190, 415, 190),
                            (4, 210, 92, 262, 118), (5, 520, 252, 455, 236), (6, 330, 318, 386, 318)):
        b += f'<line x1="{x}" y1="{y}" x2="{lx}" y2="{ly}" stroke="{INK}" stroke-width="1"/>' + _tag(n, x, y)
    # legend
    leg = ['Box bracket fixes to the slab', 'Aluminum wall beam', 'Fin bracket, fixed or adjustable angle',
           'Twisted fin', 'Isolation sheet between metals', '316 stainless bolts throughout']
    for i, t in enumerate(leg):
        yy = 194 + i * 30
        b += _tag(i + 1, 708, yy, 11) + f'<text x="728" y="{yy + 5}" {FONT} font-size="15" fill="{INK}">{t}</text>'
    b += f'<text x="20" y="26" {FONT} font-size="13" font-weight="700" letter-spacing="1.5" fill="{MUTE}">PLAN SECTION · TYPICAL FIN CONNECTION</text>'
    return svg_wrap(1000, 470, b, 'Plan section of a typical twisted fin connection: slab, box bracket, wall beam, fin bracket and fin')


def svg_angles():
    """Fixed-angle brackets, plan view."""
    b = ''
    for i, ang in enumerate((0, 11, 23, 34, 45)):
        ox = 10 + i * 196
        b += f'<rect x="{ox}" y="10" width="180" height="200" rx="12" fill="#f6f5f2"/>'
        b += f'<rect x="{ox + 72}" y="150" width="36" height="36" fill="#dfe2e5" stroke="#4b5157" stroke-width="1.6"/>'
        b += f'<rect x="{ox + 86}" y="112" width="8" height="38" fill="#b8bec4" stroke="#5d646b" stroke-width="1.2"/>'
        if ang:
            b += _aerofoil(ox + 90, 100, 140, 21, 0, fill='none', stroke='#b3b0aa', dash='4 4', sw=1.2)
        b += _aerofoil(ox + 90, 100, 140, 21, -ang, stroke='#3d4146')
        b += f'<text x="{ox + 90}" y="50" text-anchor="middle" {FONT} font-size="26" font-weight="800" fill="{CU}">{ang}°</text>'
    return svg_wrap(990, 220, b, 'Fixed-angle fin brackets at 0, 11, 23, 34 and 45 degrees')


def svg_concealed():
    """Concealed bracket idea: block inside the fin's centre cell, plate to the wall."""
    b = f'<rect x="10" y="150" width="300" height="16" fill="url(#conc2)" stroke="#a9a59e"/>'
    b = ('<defs><pattern id="conc2" width="16" height="16" patternUnits="userSpaceOnUse"><rect width="16" height="16" fill="#e9e7e3"/>'
         '<circle cx="4" cy="5" r="1.3" fill="#b9b5ae"/></pattern></defs>' + b)
    b += _aerofoil(160, 52, 240, 40, 0, stroke='#3d4146')
    b += f'<line x1="130" y1="34" x2="130" y2="70" stroke="#9aa0a6" stroke-width="1.2"/><line x1="190" y1="34" x2="190" y2="70" stroke="#9aa0a6" stroke-width="1.2"/>'
    b += f'<polygon points="140,40 180,44 180,62 140,66" fill="{CU}" opacity=".9"/>'
    b += f'<rect x="155" y="66" width="10" height="56" fill="#b8bec4" stroke="#5d646b"/>'
    b += f'<rect x="132" y="122" width="56" height="10" fill="#b8bec4" stroke="#5d646b"/><rect x="132" y="132" width="56" height="18" fill="#dfe2e5" stroke="#5d646b"/>'
    return svg_wrap(320, 172, b, 'Concealed bracket: a tapered block inside the fin with a single plate back to the wall')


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
    chapter('<p class="ts-num">IN THIS GUIDE</p><h2>Eight chapters, start anywhere</h2><div class="ts-guide">' + ''.join(
        f'<a class="ts-gcard" href="{SLUG[k]}"><figure>{img(p, a)}</figure><div><p class="ts-num">{i:02d}</p><h3>{h}</h3><p>{d}</p></div></a>'
        for i, (k, p, a, h, d) in enumerate([
            ('twisting-guide', 'styne/styne-twist-detail.jpg', 'Close-up of a twisted fin surface', 'Twisting guide', 'Angle, pitch, direction and the width rule that decides how tight a twist can be.'),
            ('design-options', 'plugin:carpark-fins-polished-1.jpg', 'Polished twisted fins on a car park', 'Design options', 'Patterns, spans, angles and spacing – and fins that move with the sun.'),
            ('profiles', 'technical/500mm-mock-up.jpg', 'Full-height mock-up of 500 mm wide twisted profiles', 'Profiles', 'Nine standard aerofoil sections, 100 to 500 mm (4 to 20 in).'),
            ('lengths-and-jointing', 'styne/styne-fins-row.jpg', 'A row of long twisted fins', 'Lengths and jointing', 'How long one piece can be, and how longer runs join without a step.'),
            ('engineering', 'technical/fea-equivalent-stress.jpg', 'Finite element analysis of a twisted fin', 'Engineering', 'Site wind loads, analysis and a PE-ready calculation package.'),
            ('system-and-installation', 'plugin:carpark-fins-test-build.jpg', 'Test build of twisted fins in the factory', 'System and installation', 'Brackets, fixings and the installation sequence.'),
            ('finishes', 'technical/robot-polishing.jpg', 'Robot polishing a twisted fin', 'Finishes', 'Powder coat, anodizing, polishing – and how coating warranties work.'),
            ('manufacturing-and-shipping', 'technical/crates.jpg', 'Crated twisted fins ready to ship', 'Manufacturing and shipping', 'Twisting, heat treatment, 5-axis machining and crating.'),
        ], 1)) + '</div>', style='background: var(--ta-sand)'),
    chapter('<p class="ts-num">SPECIFY IT</p><h2>Spec sheet and guide specification</h2>' + DOWNLOADS + '<p style="margin-top: 20px"><a href="/technical/specification/">Read the guide specification online →</a></p>', cls='ts-dark'),
    chapter(split('<div class="ts-text"><p class="ts-num">AT A GLANCE</p><h2>Specification summary</h2><p>The standard values we design to. Anything outside them is a conversation, not a no – call us and we will tell you what it takes.</p></div>',
                  spec([['Alloy', '6063 aluminum, twisted in T4 and aged to T6'],
                        ['Standard profiles', 'Nine aerofoil sections, 100 – 500 mm (4 – 20 in)'],
                        ['Brackets and fixings', '316L stainless steel'],
                        ['Spans', 'Floor to floor; double height where needed'],
                        ['Twist anywhere', 'Up to 420 mm (16.5 in) wide'],
                        ['Twist end to end', 'Up to 762 mm (30 in) standard tooling; 1 m (39 in) dedicated tooling'],
                        ['Tightest twist', '90° over 4 × width; 3 × after a trial'],
                        ['Twists per fin', 'Several, with changes of direction'],
                        ['Length', '12 m (39 ft) mill finish; about 7.3 m (24 ft) finished'],
                        ['Finishes', 'AAMA 2604 / 2605 powder coat, AAMA 611 anodizing, polished'],
                        ['Engineering', 'Site wind loads, analysis, PE-ready package'],
                        ['Kinetic option', 'Motorised fins that turn to follow the sun']]), align='start')),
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

P['design-options'] = page('design-options',
    hero('plugin:carpark-fins-polished-1.jpg', 'Polished twisted aerofoil fins on a car park façade', '', 'Design options',
         'Pattern, span, angle, spacing – and whether the fins move. The choices that shape a twisted fin façade.'),
    tnav('design-options'),
    intro('Every twisted fin wall starts with the same few decisions. Here they are in the order we usually make them with a design team – each one can be tried in the Wall Designer before you commit.'),
    chapter('<p class="ts-num">01 — PATTERN</p><h2>Where each fin turns</h2>'
            '<div class="ts-text"><p style="max-width: 46em">Moving the twist up or down from fin to fin is what makes a façade read as a wave, a gradient or a scatter. Fin heights can vary too.</p></div>' + diagram(svg_patterns())),
    chapter(split('<div class="ts-text"><p class="ts-num">02 — SPAN</p><h2>Floor to floor, or double height</h2>'
                  '<p>Fins usually span floor to floor, fixed at each slab. Where a floor has large windows, fins can run double height past it, fixed at the floors above and below.</p>'
                  '</div>', '<div class="ts-text"><p>Every span is checked for the site wind load as part of our <a href="/technical/engineering/">engineering</a>. Try the <a href="/technical/engineering/#span-checker">span checker</a> for an indicative figure.</p></div>', align='end') + '<div style="margin-top: 28px">' + diagram(svg_spans()) + '</div>', style='background: var(--ta-sand)'),
    chapter('<p class="ts-num">03 — ANGLE AND SPACING</p><h2>How the wall shades and how it frames the view</h2>' + cards([
        {'big': '0° – 45°', 'h': 'Fin angle', 'p': 'Angled brackets set the base angle of each fin – typically 0°, 15°, 30° or 45° – and the twist turns it from there.'},
        {'big': 'Spacing', 'h': 'Fin centers', 'p': 'Closer fins give more shade and privacy; wider spacing opens the view. The twist changes the balance from the bottom of each fin to the top.'},
        {'big': 'Width', 'h': 'Profile size', 'p': 'Choose from nine standard <a href="/technical/profiles/">aerofoil sections</a>, 100 to 500 mm (4 to 20 in), or a custom extrusion.'},
    ])),
    chapter(split('<div class="ts-text"><p class="ts-num">04 — FIXED OR KINETIC</p><h2>Fins that follow the sun</h2>'
                  '<p>Twisted fins can be motorised to turn on their own axis – following the sun through the day, closing for glare and opening for the view, or responding to the building management system.</p>'
                  '</div>', '<div class="ts-text"><p>The drive is added to the same fins and brackets, so a kinetic façade costs far less than it looks. We design the drive and controls for each project.</p></div>', align='end') + '<div style="margin-top: 28px">' + diagram(svg_kinetic()) + '</div>', cls='ts-dark'),
    chapter(split(media('plugin:carpark-fins-test-build.jpg', 'Twisted fins trial-assembled in the factory', 'Trial assembly in our factory', 'tall'),
                  text('05 — CORNERS, ENDS AND TOLERANCES', 'Details worked out before site',
                       'Corners, returns, fin ends and the junction with the building are detailed for each project, along with how the fixings take up site tolerances.',
                       'Larger projects can be trial-assembled in our factory first, so the fit is proven before anything ships.'), rev=True)),
)

P['profiles'] = page('profiles',
    hero('technical/500mm-mock-up.jpg', 'Full-height mock-up of 500 mm wide twisted profiles in the factory', '', 'Profiles and custom extrusions',
         'Nine standard aerofoil sections from 100 to 500 mm (4 to 20 in) – designed for twisting, joining and fixing – and bespoke sections when you need one.'),
    tnav('profiles'),
    prof_symbols(),
    facts([('Standard range', '9 aerofoil sections'), ('Widths', '100 – 500 mm (4 – 20 in)'), ('Material', 'Aluminum, internal ribs'), ('Brackets and fixings', '316L stainless steel')]),
    chapter(split('<div class="ts-text"><p class="ts-num">01 — THE STANDARD RANGE</p><h2>One family, nine sizes</h2>'
                  '<p>Every standard profile is a hollow aerofoil extrusion. From 150 mm (6 in) up, two internal ribs split the section into three cells – stiff enough to span floor to floor, light enough to twist cleanly.</p>'
                  '</div>', '<div class="ts-text"><p>Fixing channels run along each section, so brackets and joints are already worked out. All nine twist; up to 400 mm (16 in) the twist can sit anywhere along the fin, and the 500 mm (20 in) section twists end to end.</p></div>', align='end') +
            '<div style="margin: 32px auto 0; max-width: 760px">' + diagram(prof_lineup(), 'All nine sections drawn to the same scale. The dashed line is the width of our twisting clamp.') + '</div>'),
    chapter('<p class="ts-num">02 — SIZES AND WEIGHTS</p><h2>The range in numbers</h2>' + prof_table() +
            '<p class="ts-note" style="margin-top: 18px">Weights and surface areas are for the bare extrusion, per meter (per foot), from our section drawings. Twist “anywhere” means the profile fits our 420 mm (16.5 in) twisting clamp. For indicative spans, use the <a href="/technical/engineering/#span-checker">span checker</a>.</p>', style='background: var(--ta-sand)'),
    chapter(split(media('technical/aerofoil-profile-ends.jpg', 'Ends of twisted multi-cell aerofoil profiles', 'Ribbed aerofoil sections after twisting'),
                  '<div class="ts-text"><p class="ts-num">03 — MATERIALS</p><h2>Aluminum fins, stainless fixings</h2>' +
                  spec([['Fins', 'Extruded aluminum aerofoil with internal ribs – twisted in the T4 temper, then aged to T6'],
                        ['Brackets', '316L stainless steel'],
                        ['Fixings', '316L stainless steel bolts, washers and nuts'],
                        ['Isolation', 'Isolation sheets between dissimilar metals'],
                        ['Finish', 'Powder coat, anodizing or polished – see <a href="/technical/finishes/">Finishes</a>']]) + '</div>')),
    '<section class="ts-chapter" style="padding-top: 0"><div class="ts-wrap"><div class="ts-mosaic">'
    f'<figure>{img("technical/500mm-mock-up.jpg", "Full-height mock-up of 500 mm wide twisted profiles", "A full-height mock-up of 500 mm (20 in) profiles")}</figure>'
    f'<figure>{img("styne/styne-twist-detail.jpg", "Close-up of the smooth surface of twisted aerofoil fins", "No kinks, no flats")}</figure>'
    f'<figure>{img("styne/styne-twisting-line-crop.jpg", "Twisted hollow aerofoil fins on trestles", "Hollow sections after twisting")}</figure>'
    '</div></div></section>',
    chapter('<p class="ts-num">04 — CUSTOM EXTRUSIONS</p><h2>When standard is not right</h2><div class="ts-text"><p style="max-width: 46em">We design a bespoke extrusion with your team – shaped for the twist you want, for strength under load, for how it fixes back to the structure and for the finish you specify.</p></div>' + steps([
        ('Concept', 'Your design intent, sightlines and key dimensions.'),
        ('Section design', 'Wall thickness, cells and fixing features modeled for twisting and for load.'),
        ('Die', 'The extrusion die is made to the approved section.'),
        ('First article', 'A trial twist is made and inspected before production begins.'),
    ]), cls='ts-dark'),
    chapter(split('<div class="ts-text"><p class="ts-num">05 — CAD AND BIM</p><h2>Models for your drawings</h2><p>CAD models of our standard profiles are in the <a href="/architects-engineers-contractors/#downloads">downloads library</a>. A BIM library is in development.</p></div>',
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
    chapter(split('<div class="ts-text"><p class="ts-num">03 — SPANS</p><h2>Floor to floor, or double height</h2><p>Fins usually span floor to floor, fixed at each slab. Where a floor has large windows, fins can run double height past it.</p></div>',
                  '<div class="ts-text"><p>The span each profile can take depends on the wind load at that part of the façade, so we check every span for the site rather than quoting a single figure.</p></div>', align='end') + '<div style="margin-top: 28px">' + diagram(svg_spans()) + '</div>'),
    chapter('<span id="span-checker"></span><p class="ts-num">04 — SPAN CHECKER</p><h2>How far can each profile span?</h2>'
            '<div class="ts-text"><p style="max-width: 46em">Enter a design wind pressure to see an indicative maximum span for each standard profile, and whether it covers one floor or two.</p></div>' + span_tool(), style='background: var(--ta-sand)'),
    chapter(split('<div class="ts-text"><p class="ts-num">05 — THE PACKAGE</p><h2>A PE-ready package</h2><p>We prepare calculations and drawings ready for review and stamping by the project’s licensed Professional Engineer, so your engineer of record starts from a complete, checked design.</p><p class="ts-note">Stamping is by the project’s licensed Professional Engineer.</p></div>',
                  ticks(['Load calculations for the site', 'Analysis of the profile and its connections', 'Shop drawings and connection details', 'Code check against local requirements', 'A package ready for PE review and stamping']), align='start')),
)

def isteps(items):
    out = ''
    for i, (im, alt, h, t) in enumerate(items, 1):
        out += f'<div class="ts-istep"><figure>{img(im, alt)}</figure><div><b>{i:02d}</b><h3>{h}</h3><p>{t}</p></div></div>'
    return f'<div class="ts-isteps">{out}</div>'


def pagethumbs(items):
    return '<div class="ts-pages">' + ''.join(f'<figure>{img(im, alt)}<figcaption>{c}</figcaption></figure>' for im, alt, c in items) + '</div>'


def icards(items):
    out = ''
    for it in items:
        top = f'<figure>{img(it["img"], it["alt"])}</figure>' if it.get('img') else f'<div class="ts-icard-svg">{it["svg"]}</div>'
        tag = f'<p class="ts-num">{it["tag"]}</p>' if it.get('tag') else ''
        out += f'<div class="ts-icard">{top}<div>{tag}<h3>{it["h"]}</h3><p>{it["p"]}</p></div></div>'
    return f'<div class="ts-icards">{out}</div>'


P['system-and-installation'] = page('system-and-installation',
    hero('plugin:carpark-fins-test-build.jpg', 'Test build of twisted fins inside the factory', '', 'System and installation',
         'Fins, brackets, beams and fixings designed together, and shipped with a step-by-step installation guide written for your project.'),
    tnav('system-and-installation'),
    facts([('Brackets', '316L stainless steel'), ('Wall beams', 'Aluminum box section'), ('Fixings', '316 (A4) stainless'), ('Isolation', 'Rubber sheets at every joint'), ('Guide', 'Written for each project')]),
    chapter('<p class="ts-num">01 — ONE SYSTEM</p><h2>How a twisted fin wall goes together</h2>'
            '<div class="ts-text"><p style="max-width: 46em">Box brackets fix back to the slab. Aluminum wall beams run between them. Fin brackets set the angle of each fin and carry it, and rubber isolation sheets separate every stainless-to-aluminum contact. The set-out from the slab and the gap behind the fins are worked out for each project.</p></div>'
            + diagram(svg_system(), 'Typical arrangement. Bracket sizes, set-out and fixings are engineered for each project and shown in its drawings and guide.')),
    chapter('<p class="ts-num">02 — WHAT IS IN THE BOX</p><h2>Every part numbered, every fixing counted</h2>' + cards([
        {'big': '1', 'h': 'Box brackets', 'p': 'Stainless brackets that connect the wall beams to the slab, with slotted holes to take up site tolerances.'},
        {'big': '2', 'h': 'Wall beams and connectors', 'p': 'Aluminum box-section beams at each fixing level. Beam connectors align them end to end.'},
        {'big': '3', 'h': 'Fin brackets', 'p': 'Set each fin at its design angle. Separate brackets for the straight and twisted parts of a fin.'},
        {'big': '4', 'h': 'Fins and end caps', 'p': 'Twisted fins, numbered by position, with matching aluminum end caps.'},
        {'big': '5', 'h': 'Alignment guide', 'p': 'A jig that keeps every fin true and evenly spaced while the brackets are tightened.'},
        {'big': '6', 'h': 'Isolation sheets and fixings', 'p': 'Rubber isolation sheets plus every bolt, rivet nut, washer and nut, with about 10% spare.'},
    ]), style='background: var(--ta-sand)'),
    chapter('<p class="ts-num">03 — BRACKETS</p><h2>Fixed angle, adjustable or concealed</h2>'
            '<div class="ts-text"><p style="max-width: 46em">The bracket sets the angle of the fin and decides how much of the fixing shows. We design it around your fin, your structure and how visible the back of the wall will be.</p></div>'
            + diagram(svg_angles(), 'Fixed-angle brackets hold each fin at an exact angle, so the pattern goes up exactly as designed. These five angles come from one project; any angle can be made.')
            + '<div style="margin-top: 28px">' + icards([
                {'img': 'install/fin-bracket-family.jpg', 'alt': 'Fixed-angle stainless fin bracket', 'tag': 'FIXED ANGLE', 'h': 'Fixed-angle brackets',
                 'p': 'One bracket per angle, marked and matched to fin positions. Fast to install and impossible to set at the wrong angle.'},
                {'img': 'install/adjustable-fin-bracket.jpg', 'alt': 'Adjustable fin bracket with slotted holes', 'tag': 'ADJUSTABLE', 'h': 'Adjustable brackets',
                 'p': 'Slotted holes take up site tolerances and let the fin be fine-tuned. They can be kept behind the fin, out of sight.'},
                {'img': 'install/adjustable-wall-bracket.jpg', 'alt': 'Stainless box bracket connecting the wall beam to the slab', 'tag': 'TO THE STRUCTURE', 'h': 'Box brackets',
                 'p': 'Designed around the set-out the façade needs, fixed to concrete, steel or the curtain wall structure.'},
                {'svg': svg_concealed(), 'tag': 'CONCEALED', 'h': 'Concealed brackets',
                 'p': 'A tapered block inside the fin with a single plate back to the wall, for interiors and close-up work where no fixings should show.'},
            ]) + '</div>'),
    chapter(split(media('technical/connection-detail-drawing.jpg', 'A façade engineer’s connection drawing using an Alubend twisted profile', 'A façade engineer’s concealed connection, designed around our profile', 'contain tall'),
                  text('04 — YOUR DETAIL', 'Working to your engineer’s design',
                       'Some façade contractors prefer to design their own connection. This drawing is one of them: an internal tapered block, aluminum brackets and countersunk stainless fixings, all built around our profile.',
                       'We can supply the fins machined to suit a detail like this, or make the brackets to your drawings. Send us your detail and we will tell you what it takes.')), style='background: var(--ta-sand)'),
    chapter('<div class="ts-split" style="align-items: start"><div class="ts-text"><p class="ts-num">05 — THE INSTALLATION GUIDE</p><h2>A guide written for every project</h2>'
            '<p>Each project ships with its own installation guide, based on the system as it was engineered and trial-assembled. It is written for the crew on site: pictures first, a few words per step.</p>'
            + ticks(['A description of the system and the fin types on the job', 'A numbered parts list, matching the labels on the parts',
                     'Every fixing with its size, material and quantity', 'The tools and safety equipment needed',
                     'Step-by-step assembly, with a 3D view of every step', 'The order to install the fins in, top to bottom, by length']) +
            '</div>' + pagethumbs([
                ('install/jll-guide-cover.jpg', 'Cover of an Alubend twisted solar shade installation guide', 'Cover'),
                ('install/jll-guide-parts.jpg', 'Numbered parts list page of an installation guide', 'Parts list'),
                ('install/jll-guide-brackets-fixings.jpg', 'Fin brackets and fixings page of an installation guide', 'Brackets and fixings'),
                ('install/jll-guide-steps.jpg', 'Assembly step page of an installation guide', 'Assembly steps'),
            ]) + '</div><p class="ts-note" style="margin-top: 20px">Pages from the guide for a 420 mm (16.5 in) twisted solar shade.</p>'),
    chapter('<p class="ts-num">06 — STEP BY STEP</p><h2>A typical installation, in ten steps</h2>'
            '<p style="max-width: 46em; color: #cfcdc9">From the guide for a 420 mm (16.5 in) twisted solar shade, where each fin has a straight section and a twisted section. Your project’s guide follows the same pattern for its own system.</p>'
            + isteps([
                ('install/jll-step-01.jpg', 'Fin-to-beam connector fixed to the wall beam', 'Connectors to the beams', 'Fix the beam-to-fin connectors to the wall beams, with hex bolts, lock washers and washers.'),
                ('install/jll-step-02.jpg', 'Connector for twisted fins fixed to the wall beam', 'Connectors for twisted fins', 'Fit the connectors for the twisted fins to their beams in the same way.'),
                ('install/jll-step-03.jpg', 'Box bracket fixed to the wall beam', 'Box brackets', 'Fix the box brackets to the beams, ready to connect the beams to the slab.'),
                ('install/jll-step-04.jpg', 'Fin bracket and end cap on the straight fin', 'Brackets on straight fins', 'Fit the 0° fin bracket to each straight fin.'),
                ('install/jll-step-05.jpg', 'Fin bracket bolted to the straight fin', 'Twisted-position brackets', 'Fit the 0° brackets for the twisted position to the straight fins.'),
                ('install/jll-step-06.jpg', 'Angled fin brackets with rubber isolation sheets on a straight fin', 'Angled brackets', 'Add the angled brackets up the fin, with a rubber isolation sheet behind each one.'),
                ('install/jll-step-07.jpg', 'Angled fin brackets on a twisted fin', 'Brackets on twisted fins', 'Fit the angled brackets to the twisted fins, again over isolation sheets.'),
                ('install/jll-step-08.jpg', 'Bracket fitted to an off-center twisted fin', 'Off-center twists', 'Fit the 45° brackets to the off-center twisted fins.'),
                ('install/jll-step-09.jpg', 'Aluminum plate joining a straight fin to a twisted fin', 'Join the sections', 'Join each twisted fin to its straight fin with an aluminum connecting plate.'),
                ('install/jll-step-10.jpg', 'Fin bracket bolted to the beam connector', 'Hang the fins', 'Bolt each fin to the beam connectors, working from the top of the wall down in fin-length order.'),
            ]), cls='ts-dark'),
    chapter(split('<div class="ts-text"><p class="ts-num">07 — FIXINGS SCHEDULE</p><h2>Every fixing, sized and counted</h2>'
                  '<p>All fixings are 316 (A4) stainless steel. Blind fixings such as rivet nuts and Hollo-Bolts mean the crew only needs access from one side.</p>'
                  '<p>On one recent project with 2,639 fins, that came to more than 300,000 fixings, packed by type with 10% spare.</p></div>',
                  spec([['Fin to fin bracket', 'M10 rivet nuts in the fin, M10 × 25 hex screws, flat and lock washers'],
                        ['Fin bracket to beam', 'M10 × 30 hex screws with washers and nuts, or M10 × 50 Hollo-Bolts'],
                        ['Beam to box bracket', 'M10 × 50 Hollo-Bolts'],
                        ['Beam to beam', 'M10 × 50 Hollo-Bolts through the beam connectors'],
                        ['End caps', 'M6 × 25 countersunk screws'],
                        ['Between metals', 'Rubber isolation sheets']], ['Connection', 'Typical fixings']), align='start')),
    chapter(split(media('install/jll-mockup-fins.jpg', 'Full-height mock-up of twisted fins inside the Alubend factory', 'Full-height mock-up, assembled in our factory', 'tall'),
                  text('08 — PROVEN FIRST', 'Trial-assembled before it ships',
                       'On larger projects we build a full-height mock-up in our factory, with the real brackets, beams and fixings.',
                       'Anything awkward is fixed before it reaches site. On one project the mock-up led us to hide the fin brackets behind the fins, add slotted holes, and change the wall bracket to suit the set-out the customer needed.'), rev=True)),
    chapter(split(media('plugin:carpark-fins-polished-2.jpg', 'Polished twisted fins installed on a car park', 'Installed and aligned', 'tall'),
                  text('09 — WHO DOES WHAT', 'We supply, your contractor installs',
                       'We design, make and trial-assemble the system, then ship it numbered and packed by area, with the guide.',
                       'Your façade contractor installs it, following the guide.')), style='background: var(--ta-sand)'),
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
                       'Coating is carried out only by QUALICOAT-approved applicators, to AAMA standards. Coating thickness follows the specification of the coating chosen.'))),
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
    chapter(split('<div class="ts-text"><p class="ts-num">05 — SUSTAINABILITY</p><h2>Aluminum that comes back around</h2>'
                  '<p>Aluminum can be recycled again and again without losing its properties, so twisted fins can be recycled at the end of the building’s life.</p>'
                  '<p>Recycled content depends on where the extrusion billet is sourced for each project – it is often high, and we confirm it with the quote.</p></div>',
                  ticks(['Recyclable aluminum fins', '316L stainless brackets and fixings – long-lived and recyclable', 'Recycled content confirmed per project', 'Fins shade the glass, cutting solar gain and cooling load']), align='start'))
)


P['specification'] = page('specification',
    hero('technical/crates.jpg', 'Crated twisted fins ready to ship', '', 'Specification',
         'A two-page spec sheet and a guide specification, section 10 71 13, ready to drop into your project documents.'),
    tnav('specification'),
    chapter('<p class="ts-num">01 — DOWNLOADS</p><h2>Take it into your documents</h2>' + DOWNLOADS),
    chapter(split('<div class="ts-text"><p class="ts-num">02 — GUIDE SPECIFICATION</p><h2>Section 10 71 13 – Exterior sun control devices</h2>'
                  '<p>Written in the three-part CSI format. Items in [brackets] are choices or values for you to complete; delete options that do not apply. Our team will review your edited section with you.</p>'
                  '<p><button class="ta-btn" type="button" data-ta-copy="ts-specdoc">Copy the specification</button></p></div>',
                  '<div class="ts-text"><p>Basis of design is Twisted Aluminum by Alubend USA LLC. The structural calculations are prepared for review and stamping by the project’s licensed Professional Engineer.</p></div>', align='end') +
            '<div style="margin-top: 28px">' + spec_text.html() + '</div>', style='background: var(--ta-sand)'),
)

if __name__ == '__main__':
    order = [k for k, *_ in PAGES]
    titles = {k: t for k, s, n, t in PAGES}
    json.dump({'order': order, 'pages': {k: {'title': titles[k], 'html': P[k]} for k in order}},
              open(os.path.join(HERE, 'pages.json'), 'w'), ensure_ascii=False)
    for k in order:
        open(os.path.join(HERE, k + '.html'), 'w').write(P[k])
    print(len(P), 'pages')
