#!/usr/bin/env bash
# Writes the Changelog section of readme.txt (the Changelog tab on WordPress.org) from changelog.txt, the only source.
# WordPress.org cuts that section after 5,000 words: the latest versions are shown whole up to 4,500 words; a version too
# long alone shows its "New features" only. The CI runs it and fails if readme.txt changes.
# Usage: .github/scripts/readme-changelog.sh (from the root of the plugin).
set -euo pipefail
python3 - <<'PY'
import re
LIMIT = 4500
URL = 'https://weather.station.software/handbook/changelog/'
TYPES = [('New language:', 'New', False), ('New:', 'New', True), ('Improvement:', 'Improved', True),
         ('Bug fix:', 'Fix', True), ('Changed:', 'Changed', True), ('Removed:', 'Removed', True),
         ('Security:', 'Security', True)]

def item(text):
    for prefix, word, strip in TYPES:
        if text.startswith(prefix):
            if strip:
                text = text[len(prefix):].strip()
                text = text[:1].upper() + text[1:]
            return '* **%s** · %s' % (word, text)
    return '* ' + text

versions = []
for line in open('changelog.txt', encoding='utf-8').read().split('\n'):
    m = re.match(r'#(\d[\d.]*)\s*/', line)
    if m:
        versions.append({'version': m.group(1), 'groups': []})
        continue
    if not versions:
        continue
    groups = versions[-1]['groups']
    if line.startswith('####'):
        groups.append([line[4:].strip(), []])
    elif line.startswith('* '):
        if not groups:
            groups.append(['', []])
        groups[-1][1].append(item(line[2:].strip()))
    elif line.strip() and groups and groups[-1][1]:
        groups[-1][1][-1] += ' ' + line.strip()

def render(version, only=None):
    out = ['= %s =' % version['version'], '']
    for title, items in version['groups']:
        if only and title != only:
            continue
        if title and not only:
            out += ['**%s**' % title, '']
        out += items + ['']
    return '\n'.join(out)

blocks, words = [], 0
for n, version in enumerate(versions):
    text = render(version)
    count = len(text.split())
    if words + count <= LIMIT:
        blocks.append(text)
        words += count
        continue
    if n == 0:
        # Too long alone: its new features, the rest on the site.
        blocks.append(render(version, 'New features') + 'Every other change of %s, grouped by theme, in the [full changelog](%s).\n' % (version['version'], URL))
    break
section = '== Changelog ==\n\n' + '\n'.join(blocks).rstrip('\n') + '\n\nOlder versions: see the [full changelog](%s).\n\n' % URL
readme = open('readme.txt', encoding='utf-8').read()
start, end = readme.index('== Changelog =='), readme.index('== Upgrade Notice ==')
open('readme.txt', 'w', encoding='utf-8').write(readme[:start] + section + readme[end:])
PY
