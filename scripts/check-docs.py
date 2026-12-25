"""Check tracked Markdown, local relative targets, screenshot alternatives and fences."""
import re
import subprocess
import sys
from pathlib import Path
from urllib.parse import unquote, urlsplit

files = set(subprocess.check_output(['git', 'ls-files', '-z']).decode().strip('\0').split('\0'))
directories = {str(parent) for file in files for parent in Path(file).parents}
errors = []
count = 0
for name in sorted(files):
    if not name.endswith('.md'):
        continue
    path = Path(name)
    text = path.read_text(encoding='utf-8')
    if not text.strip() or '\x00' in text:
        errors.append(f'{path}: empty or invalid Markdown')
    fence = ''
    for number, line in enumerate(text.splitlines(), 1):
        marker = re.match(r'^\s*(`{3,}|~{3,})', line)
        if marker:
            if not fence:
                fence = marker[1]
            elif line.strip().startswith(fence) and not line.strip().strip(fence[0]):
                fence = ''
            continue
        if fence:
            continue
        for image, label, target in re.findall(r'(!?)\[([^\]]*)\]\(([^)\s]+)\)', line):
            where = f'{path}:{number}'
            if image and not label.strip():
                errors.append(f'{where}: missing alternative')
            url = urlsplit(target)
            if url.scheme or url.netloc or not url.path:
                continue
            count += 1
            dest = (path.parent / unquote(url.path)).resolve()
            local = str(dest.relative_to(Path.cwd())) if dest.is_relative_to(Path.cwd()) else ''
            if local not in files | directories or not dest.exists():
                errors.append(f'{where}: missing target {target}')
    if fence:
        errors.append(f'{path}: unclosed fence')
print(f'Checked {sum(p.endswith(".md") for p in files)} Markdown files and {count} local paths')
if errors:
    sys.exit('\n'.join(errors))
