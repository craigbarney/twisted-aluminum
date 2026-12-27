"""Builds the Technical guide page HTML for twistedaluminum.com.
Figures use {{file|alt|caption}} placeholders, swapped for Media-library URLs on upload."""
import json, os

HERE = os.path.dirname(os.path.abspath(__file__))
W_OPEN = '<section style="padding: 56px 5% 72px"><div style="max-width: 860px; margin: 0 auto; font-size: 17px; line-height: 1.65; color: #2b2b2a">'
W_CLOSE = '</div></section>'
NAV = ('<div style="margin-top: 48px; padding: 24px 26px; background: #f4f3f1; border-radius: 10px"><strong>Technical guide</strong><br>'
       '<a href="/technical/twisting-guide/">Twisting guide</a> · <a href="/technical/profiles/">Profiles and custom extrusions</a> · '
       '<a href="/technical/lengths-and-jointing/">Lengths and jointing</a> · <a href="/technical/engineering/">Engineering</a> · '
       '<a href="/technical/system-and-installation/">System and installation</a> · <a href="/technical/finishes/">Finishes</a> · '
       '<a href="/technical/manufacturing-and-shipping/">Manufacturing and shipping</a>'
       '<p style="margin: 14px 0 0">Ready to try it? <a href="/designer/">Open the Wall Designer</a> or <a href="/request-a-quote/">request a quote</a>.</p></div>')


def lead(t):
    return f'<p style="font-size: 20px; color: #4a4a48; margin-top: 0">{t}</p>'


def fig(f, alt, cap):
    return '<figure>{{' + f + '|' + alt + '|' + cap + '}}</figure>'


def table(rows):
    out = []
    for i, cells in enumerate(rows):
        tag = 'th' if i == 0 else 'td'
        st = 'padding: 10px 12px; border-bottom: 1px solid #e2e0dc; text-align: left; vertical-align: top' + ('; background: #2b2b2a; color: #fff' if i == 0 else '')
        out.append('<tr>' + ''.join(f'<{tag} style="{st}">{c}</{tag}>' for c in cells) + '</tr>')
    return '<table style="width: 100%; border-collapse: collapse; font-size: 15px; margin: 18px 0">' + ''.join(out) + '</table>'


def page(*parts):
    return W_OPEN + ''.join(parts) + NAV + W_CLOSE


P = {}
P['technical'] = ('Technical guide to twisted aluminum fins', page(
    lead('Everything an architect, engineer or contractor needs to specify twisted aluminum fins – how twisting works, the profiles we use, how long runs are jointed, how each installation is engineered, the finishes, and how the parts are made and shipped.'),
    fig('fins-on-trestles.jpg', 'Twisted hollow aerofoil fins on trestles', 'Hollow aerofoil fins after twisting.'),
    '<h2>Key figures</h2>',
    table([['Item', 'Typical value'],
           ['Alloy', '6063 aluminum, twisted in T4 and aged to T6'],
           ['Profile widths', 'Standard profiles up to 500 mm (20 in) wide'],
           ['Twist anywhere along the fin', 'Profiles up to 420 mm (16.5 in) wide – the width of our twisting clamp'],
           ['Twist end to end', 'Up to 762 mm (30 in) with standard tooling; up to 1 m (39 in) with dedicated tooling'],
           ['Tightest twist', '90° over 4 × the profile width; down to 3 × after a trial'],
           ['Twists per fin', 'Several, with changes of direction along one length'],
           ['Length', 'Up to 12 m (39 ft) in one piece, mill finish'],
           ['Finished length', 'About 7.3 m (24 ft) per part, set by the finishing line; longer runs are jointed'],
           ['Finishes', 'AAMA 2604 / 2605 powder coat, AAMA 611 anodizing'],
           ['Engineering', 'Site wind loads, structural analysis, PE-ready calculation package']]),
    '<h2>In this guide</h2><ul><li><a href="/technical/twisting-guide/">Twisting guide</a> – angle, pitch, direction and the width rule</li>'
    '<li><a href="/technical/profiles/">Profiles and custom extrusions</a></li><li><a href="/technical/lengths-and-jointing/">Lengths and jointing</a></li>'
    '<li><a href="/technical/engineering/">Engineering</a> – wind loads, FEA and stamping</li><li><a href="/technical/system-and-installation/">System and installation</a> – brackets, fixings, assembly</li>'
    '<li><a href="/technical/finishes/">Finishes</a> – powder coat, anodizing, selection guide</li><li><a href="/technical/manufacturing-and-shipping/">Manufacturing and shipping</a></li></ul>'))

P['twisting-guide'] = ('Twisting guide: angle, pitch, direction and the width rule', page(
    lead('A twisted fin is defined by four things: its width, how far it turns, the length the turn happens over, and which way it turns. Get those right and almost any pattern can be made.'),
    fig('twisted-fins-light.jpg', 'Light reflecting along several twisted aluminum fins', 'As the light moves, each twisted fin reads differently.'),
    '<h2>The four settings</h2>',
    table([['Setting', 'What it means'],
           ['<strong>Width</strong>', 'The face width of the profile. Up to 420 mm (16.5 in) the twist can sit anywhere along the fin; wider profiles twist end to end.'],
           ['<strong>Angle</strong>', 'How far the profile turns: 45°, 90°, 180° or more.'],
           ['<strong>Pitch</strong>', 'The length over which the turn happens.'],
           ['<strong>Direction</strong>', 'Left- or right-hand, centered on the bar, or reversing along it.']]),
    '<h2>The width rule</h2><p>How hard a twist is depends on the width compared with the twist length – not on degrees per foot. A 100 mm (4 in) blade turned 90° over 1 m (39 in) is exactly as hard as a 200 mm (8 in) blade over 2 m (79 in).</p><p>We rate every twist by one figure:</p>'
    '<p style="font-size: 20px; text-align: center; padding: 16px; background: #f4f3f1; border-radius: 10px"><strong>k = twist length ÷ (width × angle ÷ 90°)</strong></p>',
    table([['k', 'Rating', 'What it means'],
           ['10 or more', 'Easy', 'e.g. 200 mm (8 in) wide, 90° over 2,000 mm (79 in)'],
           ['4.5 – 10', 'Standard', 'Routine production'],
           ['4 – 4.5', 'Hard', 'Close to the typical limit'],
           ['3 – 4', 'Very hard', 'Possible on some profiles after a paid trial'],
           ['below 3', 'Beyond limit', 'Not offered']]),
    '<p>The <strong>typical tightest twist is k = 4</strong>: a 200 mm (8 in) blade turned 90° over 800 mm (32 in). On some profiles we can go to k = 3 – 600 mm (24 in) – after a trial; that is the absolute limit.</p>'
    '<h2>How wide can a twisted fin be?</h2>'
    + table([['Profile width', 'What is possible'], ['Up to 420 mm (16.5 in)', 'The twist can sit anywhere along the fin, with straight sections either side – the profile passes through our 420 mm twisting clamp.'], ['420 – 762 mm (16.5 – 30 in)', 'End-to-end twists, with our standard tooling.'], ['762 mm – 1 m (30 – 39 in)', 'End-to-end twists with dedicated tooling – call us to discuss the tooling cost.']]) +
    '<h2>Several twists on one fin</h2><p>A single fin can twist more than once and change direction along its length. Leave at least 3 × the profile width of straight between twists. Each extra twist is a separate operation, so it adds cost.</p>'
    '<h2>Design for value</h2><ul><li>Every different twist needs its own machine set-up. Repeating the same few twists keeps cost down.</li><li>Round angles to 15° steps and twist lengths to 100 mm (4 in).</li><li>In a random pattern, keep to 3–5 different twist lengths; fin heights can still vary freely.</li></ul>'
    '<p>The <a href="/designer/">Wall Designer</a> checks every fin against these limits as you draw, and marks anything too tight in amber or red.</p>'))

P['profiles'] = ('Profiles and custom extrusions for twisting', page(
    lead('We twist from a family of proven extrusions designed for twisting, joining and fixing – and design bespoke sections with you when a standard one is not the right fit.'),
    fig('aerofoil-profile-ends.jpg', 'Ends of twisted multi-cell aerofoil profiles', 'Multi-cell aerofoil profiles: stiff, light and made to twist.'),
    '<h2>Standard range</h2>',
    table([['Profile', 'Best for'],
           ['<strong>Flat blade</strong>', 'Light screens and interiors; the simplest and most economical twist.'],
           ['<strong>Rectangular hollow</strong>', 'Stiffer fins for longer spans and exterior screens.'],
           ['<strong>Multi-cell aerofoil</strong>', 'Large façade fins – stiff enough to span between floors, with crisp leading and trailing edges.']]),
    fig('aerofoil-section-drawing.jpg', 'Cross-section drawing of a multi-cell aerofoil profile', 'Cross-section of a standard multi-cell aerofoil.'),
    '<p>Our standard profiles go up to 500 mm (20 in) wide. Up to 420 mm (16.5 in) the twist can sit anywhere along the fin; wider profiles twist end to end – up to 1 m (39 in) with dedicated tooling. Every profile in the range has internal features for joining and fixing, so brackets and joints are already worked out.</p>',
    fig('500mm-mock-up.jpg', 'Full-height mock-up of 500 mm wide twisted profiles in the factory', 'A full-height mock-up of 500 mm (20 in) wide twisted profiles.'),
    '<h2>Custom extrusions</h2><p>When a standard section is not right, we design a bespoke extrusion with your team – shaped for the twist you want, for strength under load, for how it fixes back to the structure and for the finish you specify.</p>'
    '<ol><li><strong>Concept</strong> – your design intent, sightlines and key dimensions.</li><li><strong>Section design</strong> – wall thickness, cells and fixing features modeled for twisting and for load.</li>'
    '<li><strong>Die</strong> – the extrusion die is made to the approved section.</li><li><strong>First article</strong> – a trial twist is made and inspected before production begins.</li></ol>'
    '<h2>CAD and BIM</h2><p>CAD models of our standard profiles are available from the <a href="/architects-engineers-contractors/#downloads">downloads library</a>. A BIM library is in development.</p>'))

P['lengths-and-jointing'] = ('Lengths and jointing of twisted fins', page(
    lead('We can twist any length that can be transported. Most projects choose shorter handling sections that are easier to lift, finish and install – and join them neatly on site.'),
    '<h2>Lengths</h2>',
    table([['', 'Typical maximum'],
           ['Single twisted length, mill finish', '12 m (39 ft)'],
           ['Finished part (powder coated or anodized)', 'About 7.3 m (24 ft), set by the finishing line'],
           ['Longer finished runs', 'Jointed sections']]),
    '<h2>The joint</h2>',
    fig('countersunk-fixing.jpg', 'Machined countersunk hole for a flush joint screw', 'Countersunk holes let the joint screws sit flush.'),
    '<ol><li><strong>Matched pairs</strong> – each section is numbered, so mating ends meet in sequence and the twist runs on without a step.</li>'
    '<li><strong>Internal insert block</strong> – aligns the profile across the joint.</li><li><strong>Flush countersunk screws</strong> – pull the joint tight for a clean line.</li></ol>'
    '<p>Joints are planned with the twist pattern, so they fall on straight sections where they are least visible.</p>'))

P['engineering'] = ('Engineering twisted fins: wind loads, analysis and PE-ready calculations', page(
    lead('Every installation is engineered for where it will stand. We calculate wind and structural loads for the project location, check stresses and deflection in the twisted profile, and design each connection to suit local code requirements.'),
    fig('wind-zone-model.jpg', 'Building model used to set wind zones on a fin façade', 'Building model used to set wind zones and design pressures.'),
    '<h2>What we check</h2><ul><li>Site-specific wind loads</li><li>Structural analysis of the twisted profile</li><li>Stress and deflection under design load</li><li>Connection and anchor design</li><li>Local code requirements</li></ul>',
    fig('fea-equivalent-stress.jpg', 'Finite element analysis of a twisted fin showing equivalent stress', 'Finite element analysis: equivalent stress in a twisted fin.'),
    fig('fea-total-deformation.jpg', 'Finite element analysis showing total deformation of a twisted fin under load', 'Total deformation under design load.'),
    '<h2>A PE-ready package</h2><p>We prepare calculations and drawings ready for review and stamping by the project’s licensed Professional Engineer, so your engineer of record starts from a complete, checked design.</p>'
    '<ul><li>Load calculations for the site</li><li>Analysis of the profile and its connections</li><li>Shop drawings and connection details</li><li>A package ready for PE review and stamping</li></ul>'
    '<p><em>Stamping is by the project’s licensed Professional Engineer.</em></p>'))

P['system-and-installation'] = ('Twisted fin system: brackets, fixings and installation', page(
    lead('Every twisted profile ships with the brackets and fixings to install it, designed together so the system goes up as engineered.'),
    fig('connection-detail-drawing.jpg', 'Exploded connection drawing of a twisted fin bracket', 'Typical connection detail.'),
    '<h2>System components</h2>',
    table([['Component', 'Purpose'],
           ['Structure connectors', 'Fix the system back to the slab or structure.'],
           ['Support beams', 'Carry the profiles; connectors align beam to beam.'],
           ['Base bracket', 'Locates each profile at its starting level.'],
           ['Angled profile brackets', 'Set fin angles such as 0°, 15°, 30° and 45°.'],
           ['Alignment guide', 'Keeps every profile true during installation.'],
           ['End caps', 'Close profile and beam ends neatly.'],
           ['Stainless steel fixings', 'Bolts, washers and nuts for each connection.'],
           ['Isolation sheets', 'Separate dissimilar metals against galvanic corrosion.']]),
    '<p><strong>Variable brackets</strong> take up site tolerances and suit different wall fixings. <strong>Fixed brackets</strong> are designed and engineered to suit a specific fixing point.</p>'
    '<h2>Installation sequence</h2><ol><li>Fix the structure connectors to the slab.</li><li>Mount the support beams, with isolation sheets between dissimilar metals.</li><li>Set the base brackets at the starting level.</li><li>Connect each profile and align it with the guide.</li><li>Fix the angled brackets, then the end caps.</li></ol>'
    '<p>Alubend supplies; your contractor installs. Every system ships with a step-by-step installation guide written for that project, and every component is marked and matched so the crew can work quickly and accurately.</p>'))

P['finishes'] = ('Finishes for twisted aluminum: powder coating and anodizing', page(
    lead('Every part is twisted, machined and fabricated before it is finished, so the coating is never stressed by forming. Coating is carried out only by QUALICOAT-approved applicators, to AAMA standards.'),
    fig('robot-polishing.jpg', 'Robot polishing a twisted aerofoil fin', 'Polished finishes are done by robot, so every fin matches.'),
    '<h2>Powder coating</h2><p><strong>AAMA 2604</strong> high-performance powder for most exterior and interior work. <strong>AAMA 2605</strong> fluoropolymer powder for high-rise, coastal or harsh exposure. Standard colors include white, silver gray, charcoal, black, bronze and terracotta; custom color matching is available.</p>'
    '<h2>Anodizing</h2><p><strong>AAMA 611 Class I</strong> for exteriors and <strong>Class II</strong> for interiors, keeping the metallic character of the aluminum. Clear, champagne, bronze and black.</p>'
    '<h2>Selection guide</h2>',
    table([['Finish', 'Standard', 'Best for', 'Use'],
           ['Powder coat', 'AAMA 2604', 'Most exterior and interior uses', 'Both'],
           ['Fluoropolymer powder', 'AAMA 2605', 'High-rise, coastal, harsh exposure', 'Exterior'],
           ['Anodize Class I', 'AAMA 611', 'Exteriors and high-wear areas', 'Both'],
           ['Anodize Class II', 'AAMA 611', 'Interiors', 'Interior'],
           ['Polished', '–', 'Feature and interior work', 'Both']]),
    '<h2>Coating warranties</h2><p>We subcontract coating only to QUALICOAT-approved applicators, who guarantee the finish they apply – so the coating warranty is backed by the coater’s own certified process. The period depends on the coating, the exposure and how the façade is looked after, and is confirmed with your quote.</p><p>Longer coating warranties require a maintenance plan to be in place – typically regular cleaning and inspection of the coated surfaces, recorded through the life of the building. We will set out what is needed for the warranty you are after.</p>'
    '<h2>Specialty finishes</h2><ul><li><strong>Wood grain</strong> – the look of timber with the durability of aluminum.</li><li><strong>Metallic powders</strong> – metallic and anodized-look effects in a powder finish.</li><li><strong>Textured</strong> – a tactile surface that softens reflections.</li></ul>'
    '<h2>Care and maintenance</h2><p>Clean periodically with mild detergent, water and a soft cloth, then rinse. Avoid abrasive pads and solvents.</p>'
    '<p><em>Colors are indicative only; physical samples on request. Finished parts are limited to about 7.3 m (24 ft) by the finishing line.</em></p>'))

P['manufacturing-and-shipping'] = ('Manufacturing and shipping twisted aluminum fins', page(
    lead('Twisting, heat treatment, machining, fabrication and packing are done within the Alubend group, across our factories in the USA, the UK and Vietnam – so tolerances, schedules and quality stay in our hands.'),
    fig('factory-interior.jpg', 'Inside an Alubend factory', 'Inside one of our factories.'),
    '<h2>Twisting</h2><p>Profiles are twisted on our own machines to a set angle over a set length, then laid out with the rest of their batch and checked against each other.</p>'
    '<h2>Heat treatment</h2>',
    fig('heat-treatment-oven.jpg', 'Twisted aluminum profiles loaded into a heat treatment oven', 'Profiles are aged in our ovens after twisting.'),
    '<p>We twist 6063 aluminum in the T4 temper, when it forms cleanly, then age it to T6 for full strength.</p>'
    '<h2>5-axis machining</h2>',
    fig('five-axis-machining-profile.jpg', 'A profile being machined on a 5-axis CNC machine', '5-axis CNC machining of a profile.'),
    '<p>Fixing holes, joint pockets and end details are machined on 5-axis CNC machines, so they line up on a twisted surface.</p>'
    '<h2>Finishing</h2><p>Powder coating, anodizing and robot polishing are done after all forming and machining.</p>'
    '<h2>Packing and shipping</h2>',
    fig('packing-twisted-fins.jpg', 'Twisted fins laid in a packing frame', 'Twisted fins being packed.'),
    '<p>Twisted fins do not stack like straight lengths, so every shipment gets crates built around its fins. Each fin is wrapped in foam and supported in a timber frame, then the crate is closed and wrapped. We ship worldwide.</p>',
    fig('crates.jpg', 'Finished timber crates wrapped in film ready to ship', 'Crated and wrapped, ready to ship.')))

CRUMB = ('<p style="margin: 0 0 8px; font-size: 14px; letter-spacing: .06em; text-transform: uppercase; color: #c25a2c; font-weight: 700">'
         '<a href="/technical/" style="color: inherit; text-decoration: none">Technical guide</a></p>')
for _k, (_t, _h) in list(P.items()):
    _h1 = ('' if _k == 'technical' else CRUMB) + f'<h1 style="font-family: Archivo, sans-serif; font-size: 44px; line-height: 1.1; margin: 0 0 18px">{_t}</h1>'
    P[_k] = (_t, _h.replace(W_OPEN, W_OPEN + _h1, 1))

if __name__ == '__main__':
    order = list(P)
    json.dump({'order': order, 'pages': {k: {'title': t, 'html': h} for k, (t, h) in P.items()}},
              open(os.path.join(HERE, 'pages.json'), 'w'), ensure_ascii=False)
    for k, (t, h) in P.items():
        open(os.path.join(HERE, k + '.html'), 'w').write(h)
    print(len(P), 'pages')
