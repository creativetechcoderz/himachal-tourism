"""Apply rules-*.json swaps to the page sources, so a rebuild matches the live pages.

Each swap only touches the section of its own page (from its "@@ key|" line to the next "@@").
Pages marked live_only have no source here (older pages), so they are changed only on the site.
Source notes in sources-*.json are swapped too. Safe to run again: old wording that is gone is skipped.
"""
import glob, json, re

for rf in sorted(glob.glob('rules-*.json')):
    rules = json.load(open(rf, encoding='utf-8'))['pages']
    for fn in sorted(glob.glob('a*.txt')):
        text = open(fn, encoding='utf-8').read()
        parts = re.split(r'(?m)^(?=@@ )', text)
        changed = False
        for i, part in enumerate(parts):
            m = re.match(r'@@ ([^|]+)\|', part)
            if not m or m.group(1) not in rules: continue
            for old, new in rules[m.group(1)]['swap']:
                if old in part:
                    part = part.replace(old, new); changed = True
            parts[i] = part
        if changed:
            open(fn, 'w', encoding='utf-8', newline='').write(''.join(parts)); print('updated', fn)
    for fn in sorted(glob.glob('sources-*.json')):
        text = open(fn, encoding='utf-8').read(); new_text = text
        for page in rules.values():
            for old, new in page['swap']:
                if '](' not in new and old in new_text and 'SP Kangra' in old:
                    new_text = new_text.replace(old, new)
        if new_text != text:
            open(fn, 'w', encoding='utf-8', newline='').write(new_text); print('updated', fn)
