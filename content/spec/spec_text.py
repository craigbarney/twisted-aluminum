"""Specification text for twisted aluminum fins (CSI MasterFormat 10 71 13), as structured data.
Used for the website Specification page, the Word download and the plain-text download."""

TITLE = 'SECTION 10 71 13 – EXTERIOR SUN CONTROL DEVICES: TWISTED ALUMINUM FINS'
NOTE = ('Guide specification. Edit to suit the project. Items in [brackets] are choices or values for the specifier to complete. '
        'Delete notes and options that do not apply.')

PROFILES = '100 × 22.5, 150 × 30, 200 × 35, 225 × 40, 250 × 40, 275 × 45, 300 × 45, 400 × 56 or 500 × 69 mm'

SPEC = [
    ('PART 1 – GENERAL', [
        ('1.1 SUMMARY', [
            'Section includes twisted extruded aluminum fins used as an exterior sun-control and screening system, with brackets, fixings, joints and accessories.',
            'Related sections: [structural steel or concrete supports], [curtain wall / glazing], [building management system – where motorised fins are specified].',
        ]),
        ('1.2 REFERENCES', [
            'ASTM B221 – Aluminum and aluminum-alloy extruded bars, rods, wire, profiles and tubes.',
            'ASTM F593 / F594 – Stainless steel bolts, hex cap screws, studs and nuts.',
            'ASCE 7 – Minimum design loads for buildings and other structures (or the code in force at the project location).',
            'AAMA 2604 and AAMA 2605 – Organic coatings on aluminum extrusions and panels.',
            'AAMA 611 – Voluntary specification for anodized architectural aluminum.',
            'QUALICOAT – Quality label for paint, lacquer and powder coatings on aluminum for architectural applications.',
        ]),
        ('1.3 SUBMITTALS', [
            'Product data for the selected profile, brackets, fixings and finish.',
            'Shop drawings: fin layout and numbering, twist schedule (angle, twist length, position and direction for each fin type), joint positions, bracket and fixing details, and connections to the structure.',
            'Structural calculations for site-specific wind loads, stress and deflection of the twisted fins and their connections, prepared for review and stamping by a Professional Engineer licensed in the project jurisdiction.',
            'Finish samples for each specified color and finish.',
            'First-article sample: one twisted fin, or a section of one, of each critical twist, for approval before production. [Delete if not required.]',
        ]),
        ('1.4 QUALITY ASSURANCE', [
            'Manufacturer: a single source carrying out twisting, heat treatment, machining and packing within its own group, with a minimum of [10] years’ experience in profile bending and twisting.',
            'Twist limits: each twist rated by k = twist length ÷ (width × angle ÷ 90°). Typical tightest twist k = 4; k = 3 only after a successful trial.',
            'Mock-up: [trial assembly in the manufacturer’s factory] [on-site mock-up of one bay]. [Delete if not required.]',
        ]),
        ('1.5 DELIVERY, STORAGE AND HANDLING', [
            'Deliver fins in crates built around the twisted profiles, each fin wrapped and supported, marked and matched to its position on the building.',
            'Store crates off the ground, under cover and away from damage until installation.',
        ]),
        ('1.6 WARRANTY', [
            'Coating warranty: provided by the QUALICOAT-approved applicator. Period [__ years], to suit the coating, the exposure and the maintenance plan; confirmed with the quotation.',
            'Extended coating warranties require a maintenance plan of regular cleaning and inspection, recorded through the life of the building.',
        ]),
    ]),
    ('PART 2 – PRODUCTS', [
        ('2.1 MANUFACTURER', [
            'Basis of design: Twisted Aluminum, a brand of Alubend USA LLC, 1220 Claussen Drive, Woodstock, IL 60098, USA. Tel. +1 (815) 475-1900. www.twistedaluminum.com.',
            'Substitutions: [in accordance with Division 01] [not permitted].',
        ]),
        ('2.2 PERFORMANCE REQUIREMENTS', [
            'Design the fins, brackets and connections for the wind loads at the project site, including corner and edge zones, to [ASCE 7] [local code].',
            'Deflection of fins under design wind load: not to exceed [span / ___] or [__ mm (__ in)], as set by the engineer of record.',
            'Spans: fins span [floor to floor] [double height, between the floors above and below] as shown on the drawings; each span checked by calculation.',
        ]),
        ('2.3 TWISTED FINS', [
            f'Profile: hollow extruded aluminum aerofoil with internal ribs. Standard section [{PROFILES}] [custom extrusion to approved drawings].',
            'Material: aluminum alloy 6063 to ASTM B221, twisted in the T4 temper and aged to T6 after twisting.',
            'Twists: angle, twist length, position and direction for each fin type as scheduled on the drawings. Profiles up to 420 mm (16.5 in) wide may be twisted at any point along their length; wider profiles are twisted end to end.',
            'Lengths: single twisted lengths up to 12 m (39 ft) in mill finish; finished parts up to approximately 7.3 m (24 ft). Longer finished runs jointed.',
            'Joints: matched, numbered sections with an internal aluminum insert block and flush countersunk Type 316L stainless steel screws, located on straight parts of the fin.',
            'Fin ends: [closed with end caps] [open].',
        ]),
        ('2.4 BRACKETS AND FIXINGS', [
            'Brackets: Type 316L stainless steel, [variable – to take up site tolerances] [fixed – engineered for the specific fixing point].',
            'Fin angle at brackets: [0°] [15°] [30°] [45°], as scheduled.',
            'Fixings: Type 316L stainless steel bolts, washers and nuts to ASTM F593 / F594.',
            'Isolation: isolation sheets between dissimilar metals to prevent galvanic corrosion.',
        ]),
        ('2.5 FINISHES', [
            'Finish: [powder coat to AAMA 2604] [fluoropolymer powder coat to AAMA 2605] [anodized to AAMA 611 Class I] [anodized to AAMA 611 Class II] [polished]. Color: [________].',
            'Coating thickness: in accordance with the specification of the selected coating.',
            'Apply all finishes after twisting, heat treatment and machining are complete, by a QUALICOAT-approved applicator.',
        ]),
        ('2.6 MOTORISED FINS [OPTIONAL – DELETE IF NOT REQUIRED]', [
            'Fins to rotate on their own axis by motorised drive, [following the sun path] [controlled by sun and wind sensors] [integrated with the building management system].',
            'Drive, controls and wiring designed by the manufacturer for the project and coordinated with [Division 25 / 26].',
        ]),
        ('2.7 FABRICATION', [
            'Machine fixing holes, joint pockets and end details on 5-axis CNC machines after twisting.',
            'Check each batch fin against fin for twist and alignment before finishing.',
            'Mark each fin and component to match the shop drawings.',
        ]),
    ]),
    ('PART 3 – EXECUTION', [
        ('3.1 EXAMINATION', [
            'Verify that supporting structure, embedments and fixing points are in place, at the correct positions and within tolerance before installation.',
        ]),
        ('3.2 INSTALLATION', [
            'Install in accordance with the manufacturer’s project-specific installation guide and the approved shop drawings.',
            'Sequence: fix structure connectors; mount support beams with isolation sheets between dissimilar metals; set base brackets at the starting level; connect and align each fin with the alignment guide; fix angled brackets, then end caps.',
            'Install fins in their numbered positions so that twists and joints run on without a step.',
        ]),
        ('3.3 CLEANING AND PROTECTION', [
            'Clean finished surfaces with mild detergent, water and a soft cloth, then rinse. Do not use abrasive pads or solvents.',
            'Protect installed fins from damage until handover.',
        ]),
        ('3.4 MAINTENANCE', [
            'Provide the owner with the cleaning and inspection plan required for the coating warranty.',
        ]),
    ]),
]


def plain():
    out = [TITLE, '', NOTE, '']
    for part, arts in SPEC:
        out += [part, '']
        for art, items in arts:
            out.append(art)
            for i, t in enumerate(items):
                out.append(f'  {chr(65 + i)}. {t}')
            out.append('')
    out.append('END OF SECTION 10 71 13')
    return '\n'.join(out)


def html():
    h = f'<div class="ts-specdoc" id="ts-specdoc"><h3>{TITLE}</h3><p class="ts-note">{NOTE}</p>'
    for part, arts in SPEC:
        h += f'<h4>{part}</h4>'
        for art, items in arts:
            h += f'<h5>{art}</h5><ol type="A">' + ''.join(f'<li>{t}</li>' for t in items) + '</ol>'
    return h + '<p><strong>END OF SECTION 10 71 13</strong></p></div>'


def docx(path):
    from docx import Document
    from docx.shared import Pt, RGBColor, Cm
    d = Document()
    for s in d.sections:
        s.left_margin = s.right_margin = Cm(2.2)
        s.top_margin = s.bottom_margin = Cm(2)
    st = d.styles['Normal']
    st.font.name = 'Arial'
    st.font.size = Pt(10.5)
    p = d.add_paragraph()
    r = p.add_run(TITLE)
    r.bold = True
    r.font.size = Pt(13)
    p = d.add_paragraph()
    r = p.add_run(NOTE)
    r.italic = True
    r.font.size = Pt(9)
    r.font.color.rgb = RGBColor(0x5f, 0x5f, 0x5c)
    for part, arts in SPEC:
        p = d.add_paragraph()
        p.paragraph_format.space_before = Pt(12)
        r = p.add_run(part)
        r.bold = True
        r.font.color.rgb = RGBColor(0xc2, 0x5a, 0x2c)
        for art, items in arts:
            p = d.add_paragraph()
            p.paragraph_format.space_before = Pt(6)
            p.add_run(art).bold = True
            for i, t in enumerate(items):
                q = d.add_paragraph(f'{chr(65 + i)}.\t{t}')
                q.paragraph_format.left_indent = Cm(1)
                q.paragraph_format.first_line_indent = Cm(-0.6)
                q.paragraph_format.space_after = Pt(3)
    p = d.add_paragraph()
    p.paragraph_format.space_before = Pt(12)
    p.add_run('END OF SECTION 10 71 13').bold = True
    sec = d.sections[0]
    sec.footer.paragraphs[0].text = 'Twisted Aluminum by Alubend USA LLC · 1220 Claussen Drive, Woodstock, IL 60098 · +1 (815) 475-1900 · twistedaluminum.com'
    sec.footer.paragraphs[0].runs[0].font.size = Pt(8)
    d.save(path)


if __name__ == '__main__':
    import os
    here = os.path.dirname(os.path.abspath(__file__))
    open(os.path.join(here, 'twisted-aluminum-spec-10-71-13.txt'), 'w').write(plain())
    docx(os.path.join(here, 'twisted-aluminum-spec-10-71-13.docx'))
    print('ok')
