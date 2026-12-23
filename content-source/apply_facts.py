"""Turn fact-check findings into source edits, live 'fix' updates and the Corrections page log.

Usage: python apply_facts.py findings1.json findings2.json ...
Each finding: {"file","key","old","new","why","source","confidence"}; a trailing {"unverified":[...]} is ignored.
Writes facts.json (read by build.py) and edits the a*.txt / hand-written HTML sources in place.
Run it once per batch of findings: an 'old' that is no longer in the source is reported and skipped.
"""
import json, os, re, sys, html
os.chdir(os.path.dirname(os.path.abspath(__file__)))
OUT = '../himachal-tourism/content-updates/'
HAND = {  # hand-written pages: key -> (type, slug, title, path)
    'bilaspur': ('district', 'bilaspur', 'Bilaspur district guide', '/districts/bilaspur/'),
    'kasol': ('destination', 'kasol', 'Kasol', '/destinations/kasol/'),
    'camping': ('activity', 'camping', 'Camping in Himachal', '/things-to-do/camping/'),
    'safety': ('travel_guide', 'himachal-travel-safety-tips', 'Himachal travel safety tips', '/travel-guides/himachal-travel-safety-tips/'),
}
BASE = {'destination': 'destinations', 'district': 'districts', 'travel_guide': 'travel-guides', 'activity': 'things-to-do'}
BAD = re.compile(r'[*|\[\]#`]|[\u2013\u2014]')

facts = json.load(open('facts.json', encoding='utf-8')) if os.path.exists('facts.json') else {'pages': {}, 'items': []}
facts.setdefault('items', [])
seen = {(i['key'], i['old']) for i in facts['items']}

def page_info(fname, key, text):
    """type, slug, title, path for one page entry in a source file."""
    if fname.endswith('.html'):
        return HAND[key]
    m = re.search(r'^@@ ' + re.escape(key) + r'\|([^|]*)\|([^|]*)\|([^|]*)\|([^|]*)\|([^|]*)\|', text, re.M)
    if not m: return None
    typ, slug, label, mode, title = m.groups()
    path = '/%s/%s/' % (BASE[typ], slug) if typ in BASE else '/%s/' % slug
    return typ, slug, title or re.sub(r'\s*(guide|district guide|\(new page\))$', '', label).strip(), path

skipped = []
for fn in sys.argv[1:]:
    for f in json.load(open(fn, encoding='utf-8')):
        if 'old' not in f: continue
        key, old, new = f['key'], f['old'], f['new']
        if (key, old) in seen: continue
        if f.get('confidence') not in ('high', 'medium'): skipped.append((key, old, 'confidence')); continue
        if BAD.search(old) or BAD.search(new) or not old.strip(): skipped.append((key, old, 'markdown or dash in text')); continue
        src = f['file'] if f['file'].endswith('.txt') else OUT + f['file']
        if not os.path.exists(src): skipped.append((key, old, 'no file ' + f['file'])); continue
        text = open(src, encoding='utf-8').read()
        info = page_info(f['file'], key, text)
        if not info: skipped.append((key, old, 'page key not found')); continue
        if f['file'].endswith('.txt'):
            parts = re.split(r'(?=^@@ )', text, flags=re.M)
            idx = [i for i, p in enumerate(parts) if p.startswith('@@ ' + key + '|')][0]
            chunk = parts[idx]
            if chunk.count(old) != 1: skipped.append((key, old, 'found %d times in its page' % chunk.count(old))); continue
            parts[idx] = chunk.replace(old, new)
            text = ''.join(parts)
        else:
            if text.count(html.escape(old, False)) != 1 and text.count(old) != 1: skipped.append((key, old, 'not found once in html')); continue
            text = text.replace(old, new) if old in text else text.replace(html.escape(old, False), html.escape(new, False))
        open(src, 'w', encoding='utf-8').write(text)
        typ, slug, title, path = info
        pg = facts['pages'].setdefault(key, {'type': typ, 'slug': slug, 'label': title, 'path': path, 'swap': []})
        pg['swap'].append([old, new])
        facts['items'].append({'key': key, 'title': title, 'path': path, 'old': old, 'new': new, 'why': f.get('why', ''), 'source': f.get('source', '')})
        seen.add((key, old))

# Corrections page log, newest first, grouped by page.
lines = ['## Corrections made in December 2026', '',
         'In December 2026 we checked every guide on the site again against official and reliable sources. These facts were corrected on 24 December 2026.', '']
# Real page titles, from the site's public listing saved during research (falls back to the label).
TITLES = {}
for t in ('destination', 'district', 'activity', 'travel_guide', 'posts'):
    fn = 'C:/Users/suddi/AppData/Local/Temp/claude/s/786185246109/scratchpad/api-%s.json' % t
    if os.path.exists(fn):
        for p in json.load(open(fn, encoding='utf-8')): TITLES[p['slug']] = html.unescape(re.sub('<[^>]+>', '', p['title']['rendered']))
groups = {}
for i in facts['items']:
    slug = i['path'].strip('/').split('/')[-1]
    groups.setdefault((TITLES.get(slug, i['title']), i['path']), []).append(i)
for (title, path), its in sorted(groups.items()):
    lines.append('### [%s](%s)' % (title, path)); lines.append('')
    for i in its:
        lines.append('- We said "%s" It now says "%s"%s' % (i['old'].rstrip('.') + '.', i['new'].rstrip('.') + '.', ' ([source](%s))' % i['source'] if i['source'].startswith('http') else ''))
    lines.append('')
facts['log'] = '\n'.join(lines) if facts['items'] else ''
json.dump(facts, open('facts.json', 'w', encoding='utf-8'), ensure_ascii=False, indent=1)
print('applied', len(facts['items']), 'pages', len(facts['pages']))
for s in skipped: print('SKIPPED', *s)
