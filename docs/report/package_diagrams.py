"""Package only the audited diagrams from the current revision."""
from pathlib import Path
from zipfile import ZipFile, ZIP_DEFLATED
from xml.etree import ElementTree as ET
import json
from PIL import Image

ROOT=Path(__file__).resolve().parents[2]
FIG=ROOT/'docs/report/diagrams'
items=json.loads((FIG/'refined-manifest.json').read_text(encoding='utf-8'))
assert len(items)==9 and not any(item['issues'] for item in items), 'Diagram audit must pass'
paths=[]
for item in items:
    name=item['name']
    for suffix in ['svg','png']:
        path=FIG/f'{name}.{suffix}'
        assert path.is_file() and path.stat().st_size>0, path
        paths.append(path)
    with Image.open(FIG/f'{name}.png') as picture:
        picture.verify()
    svg=ET.parse(FIG/f'{name}.svg')
    for line in svg.findall('.//{http://www.w3.org/2000/svg}polyline'):
        points=[tuple(map(float,point.split(','))) for point in line.attrib['points'].split()]
        assert all(a[0]==b[0] or a[1]==b[1] for a,b in zip(points,points[1:])), name

note='''DIAGRAM RESEP NUSANTARA REVISI

PNG beresolusi tinggi dapat dimasukkan ke laporan atau dicetak.
SVG merupakan gambar vektor yang tetap tajam ketika diperbesar.
Semua konektor memakai garis lurus horizontal dan vertikal.

Isi:
1. flowchart: pengajuan dan publikasi resep anggota.
2. erd_resep: akun, resep, favorit, komentar, dan penilaian.
3. erd_produk: kepemilikan produk, pengajuan, dan tautan resep.
4. erd_pesanan: pembeli, pesanan, item, produk, dan penjual.
5. erd_keuangan: donasi, pengeluaran, dan mutasi stok.
6. erd_akun: poin, notifikasi, dan pemulihan akun.
7. dfd_context: sistem di tengah, Admin di kiri, Pengguna di kanan.
8. dfd_level1_a: proses akun, resep, dan produk.
9. dfd_level1_b: proses belanja dan keuangan.

Notasi ERD Chen:
Kotak = entitas; belah ketupat = relasi; oval = atribut.
PK digarisbawahi. Garis putus = referensi logis tanpa foreign key fisik.
1 = satu; 0..1 = opsional satu; 0..N = nol atau banyak;
1..N = satu atau banyak. Atribut utama ditampilkan, bukan seluruh kolom.
ERD dibagi per modul; entitas berulang merujuk tabel yang sama.

Pengguna mencakup pengunjung dan anggota. Penjual menggunakan akun anggota.
Pembayaran belanja dan donasi pada implementasi ini berupa simulasi.
'''
out=ROOT/'output/Diagram_Resep_Nusantara_Revisi.zip'
with ZipFile(out,'w',ZIP_DEFLATED) as archive:
    archive.writestr('Keterangan.txt',note)
    for path in paths:
        archive.write(path,path.suffix[1:].upper()+'/'+path.name)
with ZipFile(out) as archive:
    assert archive.testzip() is None
    assert len(archive.namelist())==19
print(f'{out}: 9 PNG + 9 SVG; audit dan arsip valid')
