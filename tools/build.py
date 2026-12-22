#!/usr/bin/env python3
"""يبني ملف القالب المضغوط وملف معلومات التحديث بعد التحقق منهما.
   الاستعمال: python tools/build.py <theme> [--prev X.Y] [--repo owner/name] [--out dist]"""
import argparse, hashlib, json, os, re, sys, zipfile
ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
THEMES = {'wqar': 'wqar', 'rewaq-theme': 'rewaq', 'sada-radio': 'sada-radio', 'wqar-kids': 'wqar-kids'}
def fail(m): sys.exit('خطأ: ' + m)
def next_version(v):
    a, b = map(int, v.split('.')); return f'{a}.{b+1}' if b < 9 else f'{a+1}.0'
def main():
    sys.stdout.reconfigure(encoding='utf-8'); sys.stderr.reconfigure(encoding='utf-8')
    p = argparse.ArgumentParser(); p.add_argument('theme', choices=THEMES); p.add_argument('--prev', default=''); p.add_argument('--repo', default=''); p.add_argument('--out', default=os.path.join(ROOT, 'dist')); p.add_argument('--notes', default='')
    a = p.parse_args(); src = os.path.join(ROOT, 'themes', a.theme)
    css = open(os.path.join(src, 'style.css'), encoding='utf-8').read(4000)
    g = lambda k: (re.search(rf'^{k}:\s*(.+?)\s*$', css, re.M) or [None, ''])[1]
    v = g('Version')
    if not re.fullmatch(r'\d+\.\d', v) or float(v) < 2: fail(f'رقم الإصدار «{v}» غير مقبول (المسموح 2.0 ثم 2.1 … 2.9 ثم 3.0)')
    if a.prev and v != next_version(a.prev): fail(f'بعد {a.prev} يجب أن يكون الإصدار {next_version(a.prev)} لا {v}')
    if g('Text Domain') != THEMES[a.theme]: fail('Text Domain تغيّر')
    if g('Update URI') != 'https://themes.wqargroup.com/' + a.theme: fail('Update URI ناقص أو خاطئ')
    for f in ('site-core.php', 'mu-rescue.php'):
        if open(os.path.join(ROOT, 'shared', f), 'rb').read() != open(os.path.join(src, 'inc', f), 'rb').read(): fail(f'inc/{f} يختلف عن shared/{f}')
    os.makedirs(a.out, exist_ok=True); name = f'{a.theme}-{v}.zip'; out = os.path.join(a.out, name)
    files = []
    for r, d, fs in os.walk(src):
        d[:] = sorted(x for x in d if not x.startswith('.') and x != 'node_modules')
        files += [os.path.join(r, x) for x in sorted(fs) if not x.startswith('.') and not x.endswith('.zip')]
    with zipfile.ZipFile(out, 'w', zipfile.ZIP_DEFLATED, compresslevel=9) as z:
        for f in files:
            i = zipfile.ZipInfo(a.theme + '/' + os.path.relpath(f, src).replace(os.sep, '/'), (2026, 1, 1, 0, 0, 0)); i.compress_type = zipfile.ZIP_DEFLATED; i.external_attr = 0o100644 << 16
            z.writestr(i, open(f, 'rb').read())
    with zipfile.ZipFile(out) as z:
        if z.testzip() or len(z.namelist()) != len(files): fail('الملف المضغوط غير سليم')
    m = {'theme': a.theme, 'version': v, 'package': f'https://github.com/{a.repo}/releases/download/{a.theme}-v{v}/{name}' if a.repo else '', 'sha256': hashlib.sha256(open(out, 'rb').read()).hexdigest(), 'requires': g('Requires at least'), 'requires_php': g('Requires PHP'), 'notes': a.notes}
    json.dump(m, open(os.path.join(a.out, a.theme + '.json'), 'w', encoding='utf-8'), ensure_ascii=False, indent=1)
    print(name, os.path.getsize(out), 'bytes', len(files), 'files', m['sha256'][:12])
main()
