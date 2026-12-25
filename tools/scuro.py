#!/usr/bin/env python3
"""Genera il CSS della modalita' scura dai CSS chiari (che non si toccano).

Uso:  python3 tools/scuro.py USCITA.css EXTRA.css CHIARO1.css [CHIARO2.css ...]
      con --controlla davanti, dice solo se USCITA e' da rigenerare (esce con 1).

Ogni regola che contiene colori viene riscritta sotto html.bn-dark, colori invariati compresi:
cosi' l'ordine di precedenza tra le regole resta quello del tema chiaro. EXTRA (a mano) va in fondo.
"""
import colorsys
import re
import sys

P = dict(surf='#131D31', raised='#1C2942', line='#2B3A56', text='#E8EDF5', muted='#9FACC1')
VARS = {  # colori di theme.json; quelli definiti nei CSS si leggono da soli
    '--wp--preset--color--primary': '#3C95D1', '--wp--preset--color--accent': '#2F7FB6',
    '--wp--preset--color--primary-text': '#226FA6', '--wp--preset--color--navy': '#0A1222',
    '--wp--preset--color--orange': '#EEA700', '--wp--preset--color--green': '#389C04',
    '--wp--preset--color--ink': '#1D2433', '--wp--preset--color--testo': '#333333',
    '--wp--preset--color--muted': '#5D6676', '--wp--preset--color--line': '#E6E9EF',
    '--wp--preset--color--surface': '#F4F6F9', '--wp--preset--color--footer': '#0A1222',
    '--wp--preset--color--white': '#FFFFFF',
}
COLORE = re.compile(r'url\([^)]*\)|#[0-9a-fA-F]{3,8}\b|rgba?\([^)]*\)|\b(?:white|black)\b')
PROP = re.compile(r'^(?:color|fill|stroke|caret-color|accent-color|-webkit-text-fill-color|background(?:-color|-image)?|border(?:-(?:top|right|bottom|left))?(?:-color)?|outline(?:-color)?|box-shadow|text-decoration-color)$')
TESTO = ('color', 'fill', 'stroke', 'caret-color', '-webkit-text-fill-color', 'text-decoration-color')


def leggi(c):
    c = {'white': '#fff', 'black': '#000'}.get(c, c)
    if c[0] == '#':
        h = c[1:]
        h = ''.join(x * 2 for x in h) if len(h) < 5 else h
        return [int(h[i:i + 2], 16) for i in (0, 2, 4)] + [int(h[6:8], 16) / 255 if len(h) == 8 else 1.0]
    n = [float(x) for x in re.findall(r'[\d.]+', c)]
    return n[:3] + [n[3] if len(n) > 3 else 1.0]


def hls(c):
    r, g, b = (x / 255 for x in c[:3])
    h, l, s = colorsys.rgb_to_hls(r, g, b)
    return h * 360, l, s, max(r, g, b) - min(r, g, b)


def scrivi(h, l, s):
    return '#%02X%02X%02X' % tuple(round(x * 255) for x in colorsys.hls_to_rgb(h / 360, l, s))


def con_alfa(esa, a):
    return esa if a >= 1 else 'rgba(%d,%d,%d,%g)' % (*leggi(esa)[:3], round(a, 3))


def sfondo(c):
    v = leggi(c)
    h, l, s, croma = hls(v)
    if l < 0.82 or v[3] < 0.5:
        return c
    if croma > 0.04 and s > 0.3 and (h < 190 or h > 235):  # tinte: verde, giallo, rosso
        return con_alfa(scrivi(152 if 70 < h < 190 else h, 0.16, 0.36), v[3])
    return con_alfa(P['surf' if l > 0.995 else 'raised'], v[3])


def testo(c):
    h, l, s, croma = hls(leggi(c))
    if croma < 0.13 or s < 0.35:
        return P['text'] if l < 0.28 else P['muted'] if l < 0.7 else c
    return scrivi(h, 0.68, min(s, 0.8)) if l < 0.62 else c


def bordo(c):
    v = leggi(c)
    return con_alfa(P['line'], v[3]) if hls(v)[1] > 0.75 and v[3] >= 0.5 else c


def risolvi(v):
    for _ in range(3):
        v = re.sub(r'var\(\s*(--[\w-]+)\s*(?:,\s*(?:[^()]|\([^()]*\))*)?\)', lambda m: VARS.get(m[1], m[0]), v)
    return v


def dichiarazioni(corpo):
    # i ; dentro url("data:...") e le parentesi non separano
    for d in re.findall(r'(?:[^;"\'(]|"[^"]*"|\'[^\']*\'|\((?:[^()"\']|"[^"]*"|\'[^\']*\'|\([^()]*\))*\))+', corpo):
        if ':' in d:
            p, v = d.split(':', 1)
            yield p.strip().lower(), v.strip()


def regola(sel, corpo):
    decl = [(p, risolvi(v)) for p, v in dichiarazioni(corpo) if PROP.match(p)]
    # sfondo pieno che non cambia (pulsante blu, arancio...): il suo testo resta com'e'
    fermo = any(p.startswith('background') and any(
        c[:3] != 'url' and leggi(c)[3] > 0.5 and sfondo(c) == c for c in COLORE.findall(v)) for p, v in decl)
    out = []
    for p, v in decl:
        f = (lambda c: c) if fermo and p in TESTO else testo if p in TESTO else sfondo if p.startswith('background') else bordo
        # url(...) si copia uguale: il file generato sta nella stessa cartella dei chiari
        out.append(p + ':' + COLORE.sub(lambda m: m[0] if m[0][:3] == 'url' else f(m[0]), v))
    if not out:
        return ''
    return ','.join(prefisso(s) for s in separa(sel)) + '{' + ';'.join(out) + '}\n'


def separa(sel):
    out, liv, cur = [], 0, ''
    for ch in sel:
        liv += (ch in '([') - (ch in ')]')
        if ch == ',' and not liv:
            out.append(cur.strip())
            cur = ''
        else:
            cur += ch
    return out + [cur.strip()]


def prefisso(s):
    s = re.sub(r'\s+', ' ', s)
    if s == ':root' or s == 'html':
        return 'html.bn-dark'
    return 'html.bn-dark' + s[4:] if re.match(r'html[.\s:\[]', s) else 'html.bn-dark ' + s


def blocco(css):
    out, i = '', 0
    while True:
        m = re.compile(r'[^{};]*[{;]').match(css, i)
        if not m:
            return out
        testa = m[0][:-1].strip()
        i = m.end()
        if m[0][-1] == ';':
            continue
        liv, j, q = 1, i, ''
        while liv:
            ch = css[j]
            if q:
                q = '' if ch == q else q
            elif ch in '"\'':
                q = ch
            else:
                liv += (ch == '{') - (ch == '}')
            j += 1
        corpo, i = css[i:j - 1], j
        while i < len(css) and css[i] in ' \n\t\r':
            i += 1
        if testa.startswith(('@media', '@supports')):
            dentro = blocco(corpo)
            out += testa + '{\n' + dentro + '}\n' if dentro else ''
        elif not testa.startswith('@'):
            out += regola(testa, corpo)


def genera(extra, chiari):
    out = '/* Generato da tools/scuro.py di betnero-core: non modificare a mano, le correzioni vanno in %s. */\n' % extra.split('/')[-1]
    css = [re.sub(r'/\*.*?\*/', '', open(f, encoding='utf-8').read(), flags=re.S) for f in chiari]
    trovate = {}
    for n, v in re.findall(r'(--[\w-]+)\s*:\s*([^;{}]+)', ''.join(css)):
        trovate.setdefault(n, set()).add(v.strip())
    # una variabile con piu' valori diversi (--c) cambia da elemento a elemento: resta variabile
    VARS.update({n: next(iter(v)) for n, v in trovate.items() if len(v) == 1 and COLORE.search(next(iter(v)))})
    for c in css:
        out += blocco(c)
    return out + open(extra, encoding='utf-8').read()


if __name__ == '__main__':
    a = sys.argv[1:]
    controlla = a[0] == '--controlla'
    a = a[controlla:]
    nuovo = genera(a[1], a[2:])
    if controlla:
        if open(a[0], encoding='utf-8').read() != nuovo:
            sys.exit(a[0] + ' da rigenerare con tools/scuro.py')
        print('ok ' + a[0])
    else:
        open(a[0], 'w', encoding='utf-8').write(nuovo)
