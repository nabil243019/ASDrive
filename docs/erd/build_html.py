# -*- coding: utf-8 -*-
"""Membuat ERD_ASDrive.html (satu berkas, tanpa ketergantungan) dari schema.json, meta.py, dan erd_*.svg."""
import json, os, html, re
from meta import DOMAINS, TABLES, COLUMN_NOTES
H = os.path.dirname(os.path.abspath(__file__))
S = json.load(open(os.path.join(H, "schema.json"), encoding="utf-8"))
e = lambda x: html.escape(str(x))
def svg(k):
    t = open(os.path.join(H, f"erd_{k}.svg"), encoding="utf-8").read()
    return re.sub(r'(<svg[^>]*?) width="\d+" height="\d+"', r'\1', t, 1)
tabs = [("peta_utama", "Peta utama", "#1B2230")] + [(d[0], d[1], d[2]) for d in DOMAINS]
tab_btns = "".join(f'<button class="tab" role="tab" data-k="{k}" style="--c:{c}">{e(n)}</button>' for k, n, c in tabs)
panels = "".join(f'<div class="panel" data-k="{k}" hidden><div class="canvas">{svg(k)}</div></div>' for k, _, _ in tabs)
status_lbl = {"aktif": "Aktif", "sistem": "Sistem", "tidur": "Tidak aktif"}
dd = []
for key, title, color, desc, names in DOMAINS:
    items = []
    for t in names:
        info = TABLES[t]; sc = S[t]
        fks = {f["col"]: f for f in sc["fks"]}; uq = {u[0] for u in sc["uniques"] if len(u) == 1}
        rows = []
        for c in sc["columns"]:
            m = []
            if c["pk"]: m.append('<b class="k pk">PK</b>')
            if c["name"] in fks: m.append('<b class="k fk">FK</b>')
            if c["name"] in uq and not c["pk"]: m.append('<b class="k uq">UQ</b>')
            ref = f'<span class="ref">→ {e(fks[c["name"]]["ref_table"])}.{e(fks[c["name"]]["ref_col"])}</span>' if c["name"] in fks else ""
            note = COLUMN_NOTES.get(f"{t}.{c['name']}", "")
            legacy = note.startswith("KOLOM LAMA")
            rows.append(f'<tr class="{"legacy" if legacy else ""}"><td class="mk">{"".join(m)}</td><td><code>{e(c["name"])}</code></td><td class="ty">{e(c["type"])}</td><td>{"boleh kosong" if c["null"] else "wajib"}</td><td>{ref}{e(note)}</td></tr>')
        items.append(f'<details class="tbl" data-s="{e(t+" "+info[0]+" "+info[2])}"><summary><code>{e(t)}</code><span class="ti">{e(info[0])}</span><span class="st st-{info[1]}">{status_lbl[info[1]]}</span><span class="n">{len(sc["columns"])} kolom</span></summary><p class="d">{e(info[2])}</p><div class="sc"><table><thead><tr><th></th><th>Kolom</th><th>Tipe</th><th>Isi</th><th>Keterangan</th></tr></thead><tbody>{"".join(rows)}</tbody></table></div></details>')
    dd.append(f'<section class="grp" style="--c:{color}"><h3>{e(title)}</h3><p class="gd">{e(desc)}</p>{"".join(items)}</section>')
card = {}
for t, v in S.items():
    for f in v["fks"]:
        col = next(c for c in v["columns"] if c["name"] == f["col"])
        one = any(u == [f["col"]] for u in v["uniques"])
        card[(t, f["col"])] = ("1 : 0..1" if one and col["null"] else "1 : 1" if one else "1 : 0..N" if col["null"] else "1 : N")
rel = []
for t in sorted(S):
    for f in S[t]["fks"]:
        od = {"CASCADE": "ikut terhapus", "SET NULL": "dikosongkan", "RESTRICT": "ditolak"}[f["on_delete"]]
        rel.append(f'<tr data-s="{e(t+" "+f["ref_table"])}"><td><code>{e(t)}.{e(f["col"])}</code></td><td><code>{e(f["ref_table"])}.{e(f["ref_col"])}</code></td><td>{card[(t,f["col"])]}</td><td>{od}</td></tr>')
nfk = sum(len(v["fks"]) for v in S.values())
page = open(os.path.join(H, "template.html"), encoding="utf-8").read()
for k, v in {"{{TABS}}": tab_btns, "{{PANELS}}": panels, "{{DICT}}": "".join(dd), "{{REL}}": "".join(rel), "{{NT}}": str(len(S)), "{{NFK}}": str(nfk)}.items():
    page = page.replace(k, v)
open(os.path.join(H, "ERD_ASDrive.html"), "w", encoding="utf-8").write(page)
print(len(page) // 1024, "KB")
