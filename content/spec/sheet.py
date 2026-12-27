import sys, os, json, base64
sys.path.insert(0, '../technical')
os.chdir('../technical'); import build as B; os.chdir('../spec')
A='/home/claude/twisted-aluminum/twisted-aluminum/assets'
def b64(p,mime): return f'data:{mime};base64,'+base64.b64encode(open(p,'rb').read()).decode()
fonts=''.join(f"@font-face{{font-family:{fam};font-weight:{w};src:url({b64(f'{A}/fonts/{fam.lower()}-latin-{w}-normal.woff2','font/woff2')})}}" for fam,ws in [('Archivo',[700,800]),('Inter',[400,500,600])] for w in ws)
logo=b64(f'{A}/img/twisted-aluminum-logo-light.png','image/png')
hero=b64('/home/claude/twisted-aluminum/content/images/styne/styne-polished-fins.jpg','image/jpeg')
rows=''.join(f'<tr><td><b>{n.replace("x"," × ")}</b></td><td>{B.inch(B.PROF[n]["w"])} × {B.inch(B.PROF[n]["h"])}</td><td>{"1" if c==1 else "3"}</td><td>{kg:.2f}</td><td>{kg*0.67197:.2f}</td><td>{m2:.3f}</td><td>{"Anywhere" if B.PROF[n]["w"]<=420 else "End to end"}</td></tr>' for n,kg,m2,c in B.PDATA)
lineup=B.prof_symbols()+B.prof_lineup()
html=f'''<!DOCTYPE html><html><head><meta charset="utf-8"><style>{fonts}
@page{{size:Letter;margin:0}} *{{box-sizing:border-box}} body{{margin:0;font:9.5pt/1.45 Inter,sans-serif;color:#2b2b2a}}
.pg{{width:8.5in;height:11in;position:relative;overflow:hidden;page-break-after:always}}
.top{{background:#2b2b2a;color:#fff;padding:.32in .5in;display:flex;justify-content:space-between;align-items:center}}
.top img{{height:.3in}} .top span{{font:600 8pt Inter;letter-spacing:.14em;text-transform:uppercase;color:#f0b088}}
.hero{{height:3.1in;background:url({hero}) center/cover;position:relative}}
.hero>div{{position:absolute;left:.5in;bottom:.3in;color:#fff;text-shadow:0 1px 12px rgba(0,0,0,.4)}}
h1{{font:800 30pt/1.02 Archivo;margin:0}} .sub{{font-size:11pt;margin-top:6px;max-width:5.4in}}
.in{{padding:.32in .5in}} h2{{font:800 14pt/1.15 Archivo;margin:0 0 8px;color:#1d1d1c}} .k{{font:800 8pt Archivo;letter-spacing:.12em;color:#c25a2c;margin:0 0 4px}}
.stats{{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin:4px 0 6px}} .stats div{{border-top:2px solid #1d1d1c;padding-top:8px}}
.stats b{{display:block;font:800 22pt/1 Archivo;color:#1d1d1c}} .stats b small{{font-size:10pt;color:#c25a2c;margin-left:2px}} .stats span{{font-size:8pt;color:#4a4a48;display:block;margin-top:4px}}
.cols{{display:grid;grid-template-columns:1fr 1fr;gap:.35in}} .lineup svg{{width:100%;height:auto}}
table{{width:100%;border-collapse:collapse;font-size:8.6pt}} th{{text-align:left;font:600 7pt Inter;letter-spacing:.1em;text-transform:uppercase;color:#5f5f5c;border-bottom:1.5px solid #1d1d1c;padding:0 6px 5px 0}}
td{{padding:5px 6px 5px 0;border-bottom:1px solid #dcdad6;vertical-align:top}} td:first-child{{color:#1d1d1c}}
.foot{{position:absolute;left:0;right:0;bottom:0;background:#c25a2c;color:#fff;padding:.18in .5in;display:flex;justify-content:space-between;font-size:8.5pt}}
.foot b{{font:800 11pt Archivo}} p{{margin:0 0 6px}} .note{{font-size:7.5pt;color:#5f5f5c}}
</style></head><body>
<div class="pg"><div class="top"><img src="{logo}"><span>Specification sheet</span></div>
<div class="hero"><div><h1>Twisted aluminum fins</h1><div class="sub">Hollow aerofoil fins, twisted to your pattern – engineered, finished and crated by Alubend in the USA, the UK and Vietnam.</div></div></div>
<div class="in"><p class="k">KEY FIGURES</p><div class="stats">
<div><b>420<small>mm</small></b><span>(16.5 in) widest profile that twists anywhere along its length</span></div>
<div><b>1<small>m</small></b><span>(39 in) widest end-to-end twist, with dedicated tooling</span></div>
<div><b>4×<small></small></b><span>width – typical tightest 90° twist; 3× after a trial</span></div>
<div><b>12<small>m</small></b><span>(39 ft) single twisted length, mill finish</span></div></div></div>
<div class="in" style="padding-top:0"><div class="cols"><div><p class="k">THE STANDARD RANGE</p><h2>Nine aerofoil sections, 100 – 500 mm</h2>
<p>Every standard profile is a hollow aluminum aerofoil. From 150 mm (6 in) up, two internal ribs make three cells – stiff enough to span floor to floor, light enough to twist cleanly. Fixing channels run along each section.</p>
<p>Fins usually span floor to floor; they can run double height past floors with large windows. Every span is checked for the site wind load.</p>
<p class="k" style="margin-top:12px">HOW TIGHT A TWIST CAN BE</p><p><b>k = twist length ÷ (width × angle ÷ 90°)</b>. Typical tightest twist k = 4 (e.g. 200 mm / 8 in blade, 90° over 800 mm / 32 in); k = 3 on some profiles after a trial. Several twists per fin, with changes of direction.</p></div>
<div class="lineup">{lineup}<p class="note">All nine sections to the same scale. Dashed line: 420 mm twisting clamp.</p></div></div></div>
<div class="foot"><b>twistedaluminum.com</b><span>Alubend USA LLC · 1220 Claussen Drive, Woodstock, IL 60098 · +1 (815) 475-1900</span></div></div>
<div class="pg"><div class="top"><img src="{logo}"><span>Specification sheet · 2</span></div>
<div class="in"><p class="k">SIZES AND WEIGHTS</p><h2>Standard profiles</h2>
<table><tr><th>Profile (mm)</th><th>Size (in)</th><th>Cells</th><th>kg/m</th><th>lb/ft</th><th>Surface m²/m</th><th>Twist</th></tr>{rows}</table>
<p class="note" style="margin-top:5px">Bare extrusion. Custom extrusions designed on request. CAD models at twistedaluminum.com.</p></div>
<div class="in" style="padding-top:0"><div class="cols"><div>
<p class="k">MATERIALS AND LENGTHS</p><table>
<tr><td><b>Fins</b></td><td>Extruded aluminum 6063 aerofoil with internal ribs, twisted in T4 and aged to T6</td></tr>
<tr><td><b>Brackets</b></td><td>316L stainless steel; variable or fixed; fin angles 0°, 15°, 30°, 45°</td></tr>
<tr><td><b>Fixings</b></td><td>316L stainless bolts, washers and nuts; isolation between dissimilar metals</td></tr>
<tr><td><b>Lengths</b></td><td>12 m (39 ft) mill finish; about 7.3 m (24 ft) finished; longer runs jointed with insert block and flush countersunk screws</td></tr>
<tr><td><b>Kinetic option</b></td><td>Motorised fins that turn on their axis to follow the sun</td></tr></table>
<p class="k" style="margin-top:12px">FINISHES</p><table>
<tr><td><b>Powder coat</b></td><td>AAMA 2604; AAMA 2605 fluoropolymer for high-rise, coastal or harsh exposure</td></tr>
<tr><td><b>Anodizing</b></td><td>AAMA 611 Class I (exterior) or Class II (interior)</td></tr>
<tr><td><b>Polished</b></td><td>By robot, so every fin matches</td></tr></table>
<p class="note" style="margin-top:5px">Applied after all forming and machining, by QUALICOAT-approved applicators only. Coating thickness to the selected coating specification. Coating warranties are given by the applicator; longer warranties need a maintenance plan.</p></div>
<div><p class="k">ENGINEERING AND SERVICES</p><table>
<tr><td><b>Wind loads</b></td><td>Calculated for the project site, by façade zone</td></tr>
<tr><td><b>Analysis</b></td><td>Stress and deflection of the twisted profile and connections</td></tr>
<tr><td><b>Package</b></td><td>Calculations and shop drawings ready for review and stamping by the project’s licensed PE</td></tr>
<tr><td><b>Design tools</b></td><td>Online Wall Designer with twist checks and sun and shade study</td></tr>
<tr><td><b>Trial assembly</b></td><td>Larger projects can be assembled in our factory first</td></tr>
<tr><td><b>Installation</b></td><td>Project-specific installation guide; every part marked and matched</td></tr>
<tr><td><b>Sustainability</b></td><td>Recyclable aluminum; recycled content depends on billet source – often high, confirmed per project</td></tr>
<tr><td><b>Specification</b></td><td>Guide specification, section 10 71 13, at twistedaluminum.com/technical/specification</td></tr></table></div></div></div>
<div class="foot"><b>twistedaluminum.com</b><span>Information is indicative and subject to project engineering. © Alubend USA LLC</span></div></div>
</body></html>'''
open('sheet.html','w').write(html)
