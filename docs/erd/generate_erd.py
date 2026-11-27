# -*- coding: utf-8 -*-
"""Pembuat diagram ERD ASDrive (SVG murni, tata letak manual, garis siku).

Jalankan:  python3 generate_erd.py
Hasil:     erd_peta_utama.svg dan erd_<kelompok>.svg
Struktur tabel dibaca dari schema.json (hasil ekstraksi database asli); keterangan dari meta.py.
Perbarui schema.json bila skema berubah (lihat README_ERD.md).
"""
import html, json, os, sys
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from meta import DOMAINS, TABLES

HERE = os.path.dirname(os.path.abspath(__file__))
SCHEMA = json.load(open(os.path.join(HERE, "schema.json"), encoding="utf-8"))
COLOR = {d[0]: d[2] for d in DOMAINS}
DOM_OF = {t: d[0] for d in DOMAINS for t in d[4]}
DOM_TITLE = {d[0]: d[1] for d in DOMAINS}

SANS = "Inter, 'Segoe UI', Helvetica, Arial, sans-serif"
MONO = "ui-monospace, SFMono-Regular, Menlo, Consolas, 'Liberation Mono', monospace"
CW = 6.65          # lebar karakter monospace 11px
HEAD, ROW, PADX = 46, 22, 12
GUTTER, STUBLEN, GAP = 150, 26, 44
INK, MUTED, LINE = "#1B2230", "#8A9099", "#6B7586"


def esc(s):
    return html.escape(str(s), quote=True)


def short_type(t):
    return t.replace("tinyint(1)", "boolean").replace(" unsigned", "")


def single_unique(t):
    return {u[0] for u in SCHEMA[t]["uniques"] if len(u) == 1}


class Node:
    def __init__(self, table, col, full=True, need=None):
        self.table, self.col, self.full = table, col, full
        cols = SCHEMA[table]["columns"]
        if not full:
            cols = [c for c in cols if c["pk"] or (need and c["name"] in need)]
        self.cols = cols
        fks = {f["col"] for f in SCHEMA[table]["fks"]}
        uq = single_unique(table)
        # lebar
        w = 0
        for c in cols:
            line = 36 + len(c["name"]) * CW + 14 + len(short_type(c["type"]) + (" ?" if c["null"] else "")) * CW
            w = max(w, line)
        title = TABLES[table][0]
        w = max(w, len(table) * 7.6 + 24, len(title) * 6.2 + 24, 230 if full else 200)
        self.w = int(w + PADX * 2)
        self.h = HEAD + ROW * len(cols) + 6
        self.x = self.y = 0
        self.fks, self.uq = fks, uq

    def row_y(self, colname):
        i = next(i for i, c in enumerate(self.cols) if c["name"] == colname)
        return self.y + HEAD + ROW * i + ROW / 2

    def svg(self):
        t = self.table
        d = DOM_OF[t]
        color = COLOR[d] if self.full else "#9AA2AE"
        status = TABLES[t][1]
        title = TABLES[t][0] + (" · tidak aktif" if status == "tidur" else "") + ("" if self.full else " · dari kelompok lain")
        o = [f'<g class="tbl" data-table="{esc(t)}">']
        o.append(f'<rect x="{self.x}" y="{self.y}" width="{self.w}" height="{self.h}" rx="9" fill="#fff" stroke="#CBD1DA" stroke-width="1.2"/>')
        o.append(f'<path d="M{self.x} {self.y+HEAD} V{self.y+9} a9 9 0 0 1 9 -9 H{self.x+self.w-9} a9 9 0 0 1 9 9 V{self.y+HEAD} Z" fill="{color}"/>')
        o.append(f'<text x="{self.x+PADX}" y="{self.y+20}" font-family="{MONO}" font-size="13" font-weight="700" fill="#fff">{esc(t)}</text>')
        o.append(f'<text x="{self.x+PADX}" y="{self.y+36}" font-family="{SANS}" font-size="10.5" fill="#fff" fill-opacity=".88">{esc(title)}</text>')
        for i, c in enumerate(self.cols):
            ry = self.y + HEAD + ROW * i
            if i % 2 == 1:
                o.append(f'<rect x="{self.x+1}" y="{ry}" width="{self.w-2}" height="{ROW}" fill="#F6F8FB"/>')
            marks = []
            if c["pk"]:
                marks.append(("PK", "#B4281B"))
            if c["name"] in self.fks:
                marks.append(("FK", "#1D5FD1"))
            if c["name"] in self.uq and not c["pk"]:
                marks.append(("UQ", "#6B21A8"))
            mx = self.x + PADX
            for m, mc in marks:
                o.append(f'<text x="{mx}" y="{ry+15}" font-family="{SANS}" font-size="9" font-weight="700" fill="{mc}">{m}</text>')
                mx += 15
            nx = self.x + PADX + 36
            o.append(f'<text x="{nx}" y="{ry+15}" font-family="{MONO}" font-size="11" fill="{INK}"{" font-weight=\"700\"" if c["pk"] else ""}>{esc(c["name"])}</text>')
            ty = short_type(c["type"]) + (" ?" if c["null"] else "")
            o.append(f'<text x="{self.x+self.w-PADX}" y="{ry+15}" text-anchor="end" font-family="{MONO}" font-size="10" fill="{MUTED if c["null"] else "#4A5565"}">{esc(ty)}</text>')
        o.append("</g>")
        return "".join(o)


# ---------- simbol notasi crow's foot ----------
def sym_child(x, y, d, one):
    """Ujung pemegang FK. d = +1 bila garis keluar ke kanan dari tepi, -1 ke kiri."""
    o = []
    if one:  # tepat satu (relasi 1:1)
        o.append(f'<path d="M{x+d*9} {y-6} V{y+6} M{x+d*14} {y-6} V{y+6}" stroke="{LINE}" stroke-width="1.6" fill="none"/>')
    else:    # nol atau banyak
        o.append(f'<path d="M{x} {y-7} L{x+d*13} {y} L{x} {y+7} M{x} {y} L{x+d*13} {y}" stroke="{LINE}" stroke-width="1.6" fill="none"/>')
        o.append(f'<circle cx="{x+d*19}" cy="{y}" r="4.2" fill="#fff" stroke="{LINE}" stroke-width="1.6"/>')
    return "".join(o)


def sym_parent(x, y, d, optional):
    o = []
    if optional:  # nol atau satu
        o.append(f'<path d="M{x+d*8} {y-6} V{y+6}" stroke="{LINE}" stroke-width="1.6"/>')
        o.append(f'<circle cx="{x+d*16}" cy="{y}" r="4.2" fill="#fff" stroke="{LINE}" stroke-width="1.6"/>')
    else:         # tepat satu
        o.append(f'<path d="M{x+d*8} {y-6} V{y+6} M{x+d*13} {y-6} V{y+6}" stroke="{LINE}" stroke-width="1.6"/>')
    return "".join(o)


def render(layout, title, subtitle, key, dashed=None, notes=None):
    """layout: daftar kolom; tiap kolom = daftar spesifikasi ('t:nama' tabel penuh, 's:nama' stub)."""
    dashed = dashed or []
    cols_nodes = []
    # buat node
    full_tables = {s[2:] for col in layout for s in col if s.startswith("t:")}
    need = {}
    for t in full_tables:
        for f in SCHEMA[t]["fks"]:
            if f["ref_table"] not in full_tables:
                need.setdefault(f["ref_table"], set()).add(f["ref_col"])
    for ci, col in enumerate(layout):
        ns = []
        for s in col:
            kind, name = s.split(":")
            ns.append(Node(name, ci, full=(kind == "t"), need=need.get(name)))
        cols_nodes.append(ns)
    # posisi
    x = 40
    colx, colw = [], []
    for ns in cols_nodes:
        w = max(n.w for n in ns)
        colx.append(x); colw.append(w)
        x += w + GUTTER
    top = 92
    maxh = 0
    for ci, ns in enumerate(cols_nodes):
        y = top
        for n in ns:
            n.x = colx[ci]
            n.y = y
            y += n.h + GAP
        maxh = max(maxh, y - GAP)
    for ci, ns in enumerate(cols_nodes):   # lebar tabel disamakan per kolom agar rapi
        for n in ns:
            n.w = colw[ci]
    width = max(x - GUTTER + 40, 1000)
    # edge
    edges = []
    used = {}
    for ci, ns in enumerate(cols_nodes):
        for n in ns:
            if not n.full:
                continue
            for f in SCHEMA[n.table]["fks"]:
                cands = [(abs(cj - ci), cj, m) for cj, ms in enumerate(cols_nodes) for m in ms if m.table == f["ref_table"]]
                cands.sort(key=lambda c: (c[0] == 0, c[0], used.get(id(c[2]), 0)))
                _, cj, parent = cands[0]
                used[id(parent)] = used.get(id(parent), 0) + 1
                edges.append((n, f, parent, ci, cj))
    # kanal tiap lorong
    gut_count = {}
    paths, syms = [], []
    for n, f, p, ci, cj in edges:
        lo, hi = min(ci, cj), max(ci, cj)
        if lo == hi:
            raise SystemExit(f"relasi dalam satu kolom tidak didukung: {n.table}->{p.table}")
        gi = lo  # lorong antara kolom lo dan lo+1 (hanya relasi antar kolom bersebelahan)
        if hi - lo != 1:
            raise SystemExit(f"relasi tidak bersebelahan di layout {key}: {n.table}->{p.table}")
        k = gut_count.get(gi, 0)
        gut_count[gi] = k + 1
    # urutkan agar kanal tidak saling menimpa: urut berdasarkan y rata-rata
    per_gut = {}
    for e in edges:
        per_gut.setdefault(min(e[3], e[4]), []).append(e)
    for gi, es in per_gut.items():
        es.sort(key=lambda e: (e[0].row_y(e[1]["col"]) + e[2].row_y(e[1]["ref_col"])) / 2)
        left_edge = colx[gi] + colw[gi]
        usable = GUTTER - 2 * (STUBLEN + 6)
        step = min(14, usable / max(1, len(es) - 1)) if len(es) > 1 else 0
        for i, (n, f, p, ci, cj) in enumerate(es):
            chan = left_edge + GUTTER / 2 - (len(es) - 1) * step / 2 + i * step
            cy, py = n.row_y(f["col"]), p.row_y(f["ref_col"])
            cd = 1 if cj > ci else -1          # arah keluar dari anak
            cx0 = n.x + (n.w if cd == 1 else 0)
            px0 = p.x + (0 if cd == 1 else p.w)
            col = next(c for c in SCHEMA[n.table]["columns"] if c["name"] == f["col"])
            one_child = f["col"] in single_unique(n.table)
            tip = f'{n.table}.{f["col"]} → {p.table}.{f["ref_col"]} · hapus induk: {f["on_delete"]}'
            d = f"M{cx0} {cy} H{chan} V{py} H{px0}"
            paths.append(f'<path d="{d}" fill="none" stroke="{LINE}" stroke-width="1.4" stroke-linejoin="round"><title>{esc(tip)}</title></path>')
            syms.append(sym_child(cx0, cy, cd, one_child) + sym_parent(px0, py, -cd, col["null"]))
    # garis putus-putus (relasi logis tanpa kunci asing)
    for (a_t, a_col, b_t, b_col, label) in dashed:
        a = next(m for ms in cols_nodes for m in ms if m.table == a_t and m.full)
        b = next(m for ms in cols_nodes for m in ms if m.table == b_t)
        ai = next(i for i, ms in enumerate(cols_nodes) if a in ms)
        bi = next(i for i, ms in enumerate(cols_nodes) if b in ms)
        cd = 1 if bi > ai else -1
        ay, by = a.row_y(a_col), b.row_y(b_col)
        ax0 = a.x + (a.w if cd == 1 else 0); bx0 = b.x + (0 if cd == 1 else b.w)
        lo = min(ai, bi)
        gi = lo
        chan = colx[gi] + colw[gi] + GUTTER / 2 + 22
        paths.append(f'<path d="M{ax0} {ay} H{chan} V{by} H{bx0}" fill="none" stroke="#9AA2AE" stroke-width="1.3" stroke-dasharray="5 4"><title>{esc(label)}</title></path>')
    # tinggi total & legenda
    legend_y = maxh + 34
    height = legend_y + 96 + (len(notes or []) * 18)
    out = [f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {int(width)} {int(height)}" width="{int(width)}" height="{int(height)}" role="img" aria-label="{esc(title)}">',
           f'<rect width="100%" height="100%" fill="#fff"/>',
           f'<text x="40" y="44" font-family="{SANS}" font-size="22" font-weight="800" fill="{INK}">{esc(title)}</text>',
           f'<text x="40" y="68" font-family="{SANS}" font-size="12.5" fill="#566074">{esc(subtitle)}</text>']
    out += paths
    for ns in cols_nodes:
        for n in ns:
            out.append(n.svg())
    out += syms
    out.append(legend(40, legend_y, notes or []))
    out.append("</svg>")
    open(os.path.join(HERE, f"erd_{key}.svg"), "w", encoding="utf-8").write("\n".join(out))
    return int(width), int(height)


def legend(x, y, notes):
    o = [f'<g font-family="{SANS}" font-size="11" fill="#3A4150">',
         f'<line x1="{x}" y1="{y-14}" x2="{x+620}" y2="{y-14}" stroke="#E1E5EB"/>',
         f'<text x="{x}" y="{y+4}" font-weight="700" fill="{INK}">Cara membaca</text>']
    items = [
        ("PK", "#B4281B", "kunci utama (primary key)"), ("FK", "#1D5FD1", "kunci asing (menunjuk tabel lain)"),
        ("UQ", "#6B21A8", "nilai harus unik"),
    ]
    cx = x
    for m, c, t in items:
        o.append(f'<text x="{cx}" y="{y+26}" font-weight="700" font-size="9.5" fill="{c}">{m}</text><text x="{cx+18}" y="{y+26}">{t}</text>')
        cx += 18 + len(t) * 5.6 + 22
    o.append(f'<text x="{x}" y="{y+46}" fill="{MUTED}" font-family="{MONO}" font-size="10">tipe ?</text><text x="{x+50}" y="{y+46}">boleh kosong (NULL); teks abu-abu</text>')
    # simbol
    sx = x + 330
    o.append(sym_parent(sx, y+42, 1, False).replace("<path", f'<path transform="translate(0,0)"', 1))
    o.append(f'<line x1="{sx}" y1="{y+42}" x2="{sx+16}" y2="{y+42}" stroke="{LINE}" stroke-width="1.4"/>')
    o.append(f'<text x="{sx+24}" y="{y+46}">tepat satu</text>')
    sx2 = sx + 110
    o.append(f'<line x1="{sx2}" y1="{y+42}" x2="{sx2+24}" y2="{y+42}" stroke="{LINE}" stroke-width="1.4"/>' + sym_parent(sx2, y+42, 1, True))
    o.append(f'<text x="{sx2+30}" y="{y+46}">nol atau satu</text>')
    sx3 = sx2 + 130
    o.append(f'<line x1="{sx3}" y1="{y+42}" x2="{sx3+30}" y2="{y+42}" stroke="{LINE}" stroke-width="1.4"/>' + sym_child(sx3, y+42, 1, False))
    o.append(f'<text x="{sx3+36}" y="{y+46}">nol atau banyak</text>')
    o.append(f'<text x="{x}" y="{y+66}" fill="#566074">Garis menghubungkan kolom FK (ujung kaki ayam = sisi "banyak") ke kunci utama tabel induknya. Arahkan kursor ke garis untuk melihat aturan hapus.</text>')
    for i, n in enumerate(notes):
        o.append(f'<text x="{x}" y="{y+86+18*i}" fill="#566074">{esc(n)}</text>')
    o.append("</g>")
    return "".join(o)


LAYOUTS = {
    "pengguna": ([["t:device_tokens", "t:push_subscriptions", "t:frequent_destinations"], ["t:users"], ["t:personal_access_tokens", "t:password_reset_tokens"]],
                 [("personal_access_tokens", "tokenable_id", "users", "id", "polimorfik: tokenable_id → users.id"),
                  ("password_reset_tokens", "email", "users", "email", "dicocokkan lewat email")],
                 ["Garis putus-putus = hubungan logis tanpa kunci asing: personal_access_tokens.tokenable_id menunjuk users.id (polimorfik, bersama tokenable_type),",
                  "dan password_reset_tokens.email dicocokkan dengan users.email."]),
    "peminjaman": ([["s:users", "s:vehicles"], ["t:bookings"],
                    ["t:booking_status_histories", "t:booking_destination_changes", "t:planned_routes"], ["s:users", "t:planned_route_points"]], [], []),
    "inspeksi": ([["s:bookings", "s:users"], ["t:vehicle_checkouts", "t:vehicle_checkins"], ["t:vehicle_photos"],
                  ["s:bookings", "s:vehicles", "s:users"]], [], []),
    "armada": ([["t:vehicles", "s:bookings", "s:users"], ["t:trip_tracks", "t:trip_locations", "t:trip_alerts"], ["t:trip_alert_events"], ["s:users"]], [], []),
    "notifikasi": ([["s:users", "s:bookings", "s:users"], ["t:app_notifications", "t:notification_deliveries"]], [], []),
    "sistem": ([["s:users"], ["t:audit_logs", "t:integration_logs", "t:system_settings"], ["t:jobs", "t:failed_jobs", "t:migrations"]],
               [], ["audit_logs menunjuk objek apa pun secara polimorfik (auditable_type + auditable_id), jadi tanpa kunci asing."]),
}


def overview():
    """Peta utama: tabel inti di tengah, tabel lain mengelilingi menurut induknya. Relasi ke users sebagai pelaku/pemverifikasi ada di diagram per kelompok."""
    W, H = 1900, 1260
    pos = {  # pusat (x, y)
        "bookings": (880, 520), "users": (250, 520), "vehicles": (1510, 520),
        "booking_status_histories": (560, 250), "booking_destination_changes": (880, 190), "planned_routes": (1200, 250), "planned_route_points": (1200, 90),
        "vehicle_checkouts": (560, 800), "vehicle_checkins": (880, 860), "vehicle_photos": (1200, 800),
        "trip_locations": (560, 1060), "trip_tracks": (1500, 880), "trip_alerts": (1180, 1110), "trip_alert_events": (1560, 1120), "notification_deliveries": (400, 330), "app_notifications": (250, 190),
        "device_tokens": (-10, 380), "frequent_destinations": (-10, 240), "push_subscriptions": (-10, 520), "personal_access_tokens": (-10, 660), "audit_logs": (250, 850),
    }
    size = {"bookings": (230, 82), "users": (190, 74), "vehicles": (190, 74)}
    rels = [  # anak, induk, kolom, kardinalitas anak 'one'?, induk opsional?
        ("bookings", "users", "user_id"), ("bookings", "vehicles", "vehicle_id"),
        ("booking_status_histories", "bookings", "booking_id"), ("booking_destination_changes", "bookings", "booking_id"),
        ("planned_routes", "bookings", "booking_id"), ("planned_route_points", "planned_routes", "planned_route_id"),
        ("vehicle_checkouts", "bookings", "booking_id"), ("vehicle_checkins", "bookings", "booking_id"),
        ("vehicle_photos", "bookings", "booking_id"), ("vehicle_photos", "vehicle_checkouts", "checkout_id"), ("vehicle_photos", "vehicle_checkins", "checkin_id"),
        ("trip_locations", "bookings", "booking_id"), ("notification_deliveries", "bookings", "booking_id"),
        ("notification_deliveries", "users", "user_id"), ("app_notifications", "users", "user_id"), ("frequent_destinations", "users", "user_id"),
        ("device_tokens", "users", "user_id"), ("push_subscriptions", "users", "user_id"), ("audit_logs", "users", "user_id"),
        ("trip_tracks", "bookings", "booking_id"), ("trip_tracks", "vehicles", "vehicle_id"),
        ("trip_alerts", "bookings", "booking_id"), ("trip_alerts", "vehicles", "vehicle_id"), ("trip_alert_events", "trip_alerts", "trip_alert_id"),
    ]

    def box(t):
        w, h = size.get(t, (210, 54))
        cx, cy = pos[t]
        cx += 140
        return cx - w / 2, cy - h / 2, w, h

    def edge_pt(t, toward):
        x, y, w, h = box(t)
        cx, cy = x + w / 2, y + h / 2
        dx, dy = toward[0] - cx, toward[1] - cy
        if dx == 0 and dy == 0:
            return cx, cy, 1
        sx = (w / 2) / abs(dx) if dx else 1e9
        sy = (h / 2) / abs(dy) if dy else 1e9
        s = min(sx, sy)
        return cx + dx * s, cy + dy * s, s

    o = [f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {W} {H}" width="{W}" height="{H}" role="img" aria-label="Peta utama ERD ASDrive">',
         f'<rect width="100%" height="100%" fill="#fff"/>',
         f'<text x="40" y="52" font-family="{SANS}" font-size="24" font-weight="800" fill="{INK}">ASDrive · Peta utama relasi database</text>',
         f'<text x="40" y="78" font-family="{SANS}" font-size="13" fill="#566074">Tabel inti ada di tengah; tabel lain mengelilingi tabel induknya. Untuk detail kolom, lihat diagram per kelompok.</text>']
    import math
    lines, syms = [], []
    for child, parent, col in rels:
        pc, cc = (box(parent)[0] + box(parent)[2] / 2, box(parent)[1] + box(parent)[3] / 2), (box(child)[0] + box(child)[2] / 2, box(child)[1] + box(child)[3] / 2)
        x1, y1, _ = edge_pt(child, pc)
        x2, y2, _ = edge_pt(parent, cc)
        lines.append(f'<line x1="{x1:.1f}" y1="{y1:.1f}" x2="{x2:.1f}" y2="{y2:.1f}" stroke="{LINE}" stroke-width="1.5"/>')
        ang = math.atan2(y2 - y1, x2 - x1)
        one = col in single_unique(child)
        nullable = next(c for c in SCHEMA[child]["columns"] if c["name"] == col)["null"]

        def rot(px, py, a):
            return f'transform="translate({px:.1f},{py:.1f}) rotate({math.degrees(a):.1f})"'
        # ujung anak (di x1,y1, arah keluar = ang)
        syms.append(f'<g {rot(x1, y1, ang)}>{sym_child(0, 0, 1, one)}</g>')
        syms.append(f'<g {rot(x2, y2, ang + math.pi)}>{sym_parent(0, 0, 1, nullable)}</g>')
    pa=box('personal_access_tokens'); us=box('users')
    lines.append(f'<path d="M{pa[0]+pa[2]/2:.0f} {pa[1]:.0f} V{us[1]+us[3]+30:.0f} H{us[0]+us[2]/2-30:.0f} V{us[1]+us[3]:.0f}" fill="none" stroke="#9AA2AE" stroke-width="1.3" stroke-dasharray="5 4"/>')
    o += lines
    for t in pos:
        x, y, w, h = box(t)
        dom = DOM_OF[t]
        color = COLOR[dom]
        core = t in size
        o.append(f'<g><rect x="{x:.0f}" y="{y:.0f}" width="{w}" height="{h}" rx="{12 if core else 9}" fill="{color if core else "#fff"}" stroke="{color}" stroke-width="{2 if not core else 0}"/>')
        tc, sc = ("#fff", "#ffffffdd") if core else (INK, "#566074")
        o.append(f'<text x="{x+w/2:.0f}" y="{y+h/2-(2 if core else 1):.0f}" text-anchor="middle" font-family="{MONO}" font-size="{15 if core else 12}" font-weight="700" fill="{tc}">{esc(t)}</text>')
        o.append(f'<text x="{x+w/2:.0f}" y="{y+h/2+(18 if core else 15):.0f}" text-anchor="middle" font-family="{SANS}" font-size="{12 if core else 10.5}" fill="{sc}">{esc(TABLES[t][0])}</text></g>')
    o += syms
    # legenda kelompok
    lx, ly = 1130, 150
    o.append(f'<g font-family="{SANS}" font-size="11.5"><text x="{lx+420}" y="{ly-8}" font-weight="700" fill="{INK}" text-anchor="end" opacity="0">.</text>')
    items = [(DOM_TITLE[k], COLOR[k]) for k in ("pengguna", "peminjaman", "inspeksi", "armada", "notifikasi", "sistem")]
    lgx, lgy = 40, H - 80
    o.append(f'<text x="{lgx}" y="{lgy-16}" font-weight="700" fill="{INK}">Warna = kelompok tabel</text>')
    cx = lgx
    for t, c in items:
        o.append(f'<rect x="{cx}" y="{lgy-4}" width="14" height="14" rx="3" fill="{c}"/><text x="{cx+20}" y="{lgy+8}" fill="#3A4150">{esc(t)}</text>')
        cx += 36 + len(t) * 6.2
    o.append(f'<text x="{lgx}" y="{lgy+34}" fill="#566074">Relasi ke users sebagai pelaku, pemverifikasi, atau pemutus (performed_by, verified_by, decided_by, dan sebagainya) ada di diagram per kelompok.</text></g>')
    o.append("</svg>")
    open(os.path.join(HERE, "erd_peta_utama.svg"), "w", encoding="utf-8").write("\n".join(o))


if __name__ == "__main__":
    overview()
    for key, dtitle, color, desc, tabs in DOMAINS:
        layout, dashed, notes = LAYOUTS[key]
        size = render(layout, f"ASDrive · {dtitle}", desc, key, dashed, notes)
        print(key, size)
    print("selesai")
