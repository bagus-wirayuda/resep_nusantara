"""Create the short application report and embed the system diagrams."""
from pathlib import Path
import sys
from PIL import Image
from docx import Document
from docx.shared import Inches, Pt, RGBColor
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.enum.section import WD_SECTION, WD_ORIENT
from docx.enum.table import WD_TABLE_ALIGNMENT, WD_CELL_VERTICAL_ALIGNMENT
from docx.oxml import OxmlElement
from docx.oxml.ns import qn

ROOT=Path(__file__).resolve().parents[2]
OUT=ROOT/'output';OUT.mkdir(exist_ok=True)
FIG=ROOT/'docs/report/diagrams'
EDGES=[(1,2),(2,9),(2,3),(3,10),(3,4),(4,5),(4,7),(5,10),(5,6),(6,4),(7,8),(8,11),(9,11),(10,11)]
doc=Document();section=doc.sections[0]
section.page_width=Inches(8.5);section.page_height=Inches(11)
section.top_margin=section.bottom_margin=Inches(.65)
section.left_margin=section.right_margin=Inches(.7)
section.footer_distance=Inches(.3)
for name in ['Normal','Title','Subtitle','Heading 1','Heading 2','Caption']:
    st=doc.styles[name];st.font.name='Arial';st.font.color.rgb=RGBColor(0,0,0)
    st.element.get_or_add_rPr().rFonts.set(qn('w:ascii'),'Arial');st.element.rPr.rFonts.set(qn('w:hAnsi'),'Arial')
doc.styles['Normal'].font.size=Pt(11)
doc.styles['Normal'].paragraph_format.line_spacing=1.15
doc.styles['Normal'].paragraph_format.space_after=Pt(8)
for name,size in [('Title',24),('Heading 1',18),('Heading 2',12.5)]:
    doc.styles[name].font.size=Pt(size)
    doc.styles[name].paragraph_format.space_before=Pt(12)
    doc.styles[name].paragraph_format.space_after=Pt(8)
doc.styles['Caption'].font.size=Pt(9.5);doc.styles['Caption'].font.italic=False;doc.styles['Caption'].font.bold=False
footer=section.footer.paragraphs[0];footer.alignment=WD_ALIGN_PARAGRAPH.RIGHT
r=footer.add_run();r.font.size=Pt(9)
fld=OxmlElement('w:fldSimple');fld.set(qn('w:instr'),'PAGE');r._r.addnext(fld)
doc.core_properties.title='Laporan Alur Aplikasi Resep Nusantara'
doc.core_properties.subject='Alur aplikasi dan diagram sistem PHP native MVC dengan MySQL'
doc.core_properties.author='Resep Nusantara'
def p(value,style=None):return doc.add_paragraph(value,style)
def h(value):doc.add_heading(value,2)
def page(title,landscape=False):
    current=doc.sections[-1]
    is_landscape=current.page_width>current.page_height
    if is_landscape!=landscape:
        current=doc.add_section(WD_SECTION.NEW_PAGE)
        current.orientation=WD_ORIENT.LANDSCAPE if landscape else WD_ORIENT.PORTRAIT
        current.page_width=Inches(11 if landscape else 8.5)
        current.page_height=Inches(8.5 if landscape else 11)
        current.left_margin=current.right_margin=Inches(.55 if landscape else .7)
        current.top_margin=current.bottom_margin=Inches(.4 if landscape else .65)
        current.footer_distance=Inches(.18 if landscape else .3)
        heading=doc.add_heading(title,1)
    else:
        heading=doc.add_heading(title,1);heading.paragraph_format.page_break_before=True
def fig(name,width=7.05,maxheight=7.3):
    path=FIG/(name+'.png');im=Image.open(path);w=min(width,maxheight*im.width/im.height)
    para=doc.add_paragraph();para.alignment=WD_ALIGN_PARAGRAPH.CENTER
    para.paragraph_format.line_spacing=1
    para.paragraph_format.space_before=Pt(0);para.paragraph_format.space_after=Pt(4)
    pic=para.add_run().add_picture(str(path),width=Inches(w));pic._inline.docPr.set('descr',name.replace('_',' '))
def widefig(name,maxheight=6):fig(name,width=9.8,maxheight=min(maxheight,6))
def table(headers,rows,widths,small=10):
    t=doc.add_table(rows=1,cols=len(headers));t.alignment=WD_TABLE_ALIGNMENT.CENTER;t.autofit=False
    for i,w in enumerate(widths):t.columns[i].width=Inches(w)
    for i,value in enumerate(headers):t.rows[0].cells[i].text=str(value)
    for row in rows:
        for cell,value in zip(t.add_row().cells,row):cell.text=str(value)
    for ri,row in enumerate(t.rows):
        for ci,cell in enumerate(row.cells):
            cell.width=Inches(widths[ci]);cell.vertical_alignment=WD_CELL_VERTICAL_ALIGNMENT.CENTER
            tcpr=cell._tc.get_or_add_tcPr();borders=OxmlElement('w:tcBorders')
            for edge in ['top','left','bottom','right']:
                el=OxmlElement('w:'+edge);el.set(qn('w:val'),'single');el.set(qn('w:sz'),'4');el.set(qn('w:color'),'D9D9D9');borders.append(el)
            tcpr.append(borders);margins=OxmlElement('w:tcMar')
            for edge in ['top','left','bottom','right']:
                el=OxmlElement('w:'+edge);el.set(qn('w:w'),'90');el.set(qn('w:type'),'dxa');margins.append(el)
            tcpr.append(margins);shade=OxmlElement('w:shd');shade.set(qn('w:fill'),'34454F' if ri==0 else ('F2F5F7' if ri%2==0 else 'FFFFFF'));tcpr.append(shade)
            for para in cell.paragraphs:
                para.paragraph_format.space_after=Pt(2);para.paragraph_format.space_before=Pt(2);para.paragraph_format.line_spacing=1.05
                para.alignment=WD_ALIGN_PARAGRAPH.LEFT if ci==0 else WD_ALIGN_PARAGRAPH.CENTER
                for run in para.runs:
                    run.font.size=Pt(small);run.font.bold=ri==0;run.font.color.rgb=RGBColor.from_string('FFFFFF' if ri==0 else '000000')
        trpr=row._tr.get_or_add_trPr();trpr.append(OxmlElement('w:cantSplit'))
    t.rows[0]._tr.get_or_add_trPr().append(OxmlElement('w:tblHeader'));p('')

doc.add_paragraph('Laporan Alur Aplikasi Resep Nusantara','Title')
p('Alur penggunaan dan diagram sistem','Subtitle');p('1 Desember 2026')
p('Resep Nusantara menggabungkan berbagi resep masakan dan penjualan bumbu. Pengunjung dapat mencari resep terbit dan melihat toko. Setelah masuk, anggota dapat mengelola resep, menyimpan favorit, berbelanja, serta mengajukan produk dari resep miliknya yang telah disetujui.')
h('Alur anggota')
p('Anggota menulis resep melalui Resep saya. Sistem memeriksa formulir dan gambar, lalu menyimpan pengajuan sebagai Pending. Admin menyetujui atau menolak beserta catatan. Resep yang disetujui masuk katalog; revisi oleh anggota kembali melalui validasi. Favorit, komentar, balasan, dan penilaian tersedia setelah masuk.')
p('Belanja dimulai dari Bumbu instan, dilanjutkan ke Keranjang dan checkout. Harga dihitung dari database. Sistem mengunci stok, membuat pesanan, lalu mereservasi jumlah barang. Pembeli membayar melalui simulasi atau membatalkan pesanan yang masih Pending. Pembatalan mengembalikan stok satu kali.')
h('Alur penjual dan admin')
p('Anggota menjadi penjual melalui pengajuan produk terkait resep terbit miliknya. Setelah validasi admin, produk muncul di toko. Produk saya menampilkan produk terbit dan pengajuan. Pesanan masuk hanya menampilkan item milik penjual tersebut, termasuk pada pesanan dari beberapa penjual. Alamat penerima baru tampil setelah pembayaran Paid.')
p('Admin mengelola validasi, produk, stok, pengguna, serta status pesanan berurutan dari Paid ke Processing, Shipped, dan Completed. Keuangan merangkum pesanan Paid, pengeluaran, dan mutasi stok. Donasi dicatat terpisah dengan bukti simulasi; tidak ada pemindahan uang atau pencairan otomatis.')
h('Navigasi aplikasi')
p('Sidebar anggota memiliki Dashboard dengan Resep saya dan Favorit; Belanja dengan Bumbu instan, Keranjang, dan Pesanan saya; serta Penjualan dengan Pesanan masuk dan Produk saya. Sidebar admin memiliki Dashboard, Kelola resep, Keuangan, Pesanan, dan Pengguna. Kelola resep memuat daftar resep, validasi resep, validasi produk, dan produk bumbu. Donasi berada di Keuangan.')
p('Avatar kanan atas membuka profil dan tombol Keluar. Pengaturan berada di bawah sidebar. Pencarian di bar atas mengarah ke katalog resep.')

page('Flowchart publikasi resep')
p('Diagram menunjukkan jalur pengajuan anggota. Admin juga dapat menulis resep yang langsung terbit sesuai hak aksesnya.')
fig('flowchart',maxheight=7.5)
p('Keputusan validasi menentukan apakah resep muncul di katalog. Penolakan dapat ditindaklanjuti dengan revisi; produk terkait resep diajukan secara terpisah melalui Produk saya.','Caption')

page('ERD resep dan interaksi',True)
p('Notasi Chen menggunakan kotak entitas, belah ketupat relasi, dan oval atribut. Kunci utama digarisbawahi; angka menyatakan kardinalitas. Atribut utama ditampilkan.')
widefig('erd_resep',6.3)
p('Status pada resep mengacu pada moderation_status. Favorit dan penilaian dibatasi satu pasangan pengguna dan resep; parent_id menghubungkan komentar balasan ke komentar induk.','Caption')

page('ERD produk dan pengajuan',True)
p('Pengajuan berasal dari resep milik pengaju. Produk yang disetujui ditautkan ke resep melalui recipe_products. Garis putus menunjukkan referensi logis yang tidak memiliki foreign key fisik.')
widefig('erd_produk',6.3)
p('Pemilik produk mengikuti owner_user_id. approved_product_id pada pengajuan bersifat opsional; alur persetujuan aplikasi membuat satu produk baru untuk pengajuan yang diterima.','Caption')

page('ERD pesanan dan rincian pembelian',True)
p('Pembeli memiliki pesanan; setiap pesanan memuat satu atau lebih item. Produk merujuk katalog, sedangkan identitas penjual saat checkout disimpan pada seller_user_id.')
widefig('erd_pesanan',6.3)
p('Nama, harga satuan, jumlah, dan subtotal item merupakan snapshot transaksi. Garis putus MENANGANI menyatakan referensi penjual pada setiap item, yang dipakai untuk memfilter Pesanan masuk.','Caption')

page('ERD donasi pengeluaran dan stok',True)
p('Donasi terkait donor dan resep. Pengeluaran dicatat admin dan dapat terkait produk. Mutasi stok mencatat setiap perubahan jumlah produk beserta pelakunya.')
widefig('erd_keuangan',6.3)
p('Restok mencatat pengeluaran dan mutasi purchase dalam satu transaksi. Saldo stok memperhitungkan stok awal, penjualan, restok, dan pengembalian pembatalan. Pembayaran serta donasi tetap simulasi.','Caption')

page('ERD akun dan data pendukung',True)
p('Pengguna memiliki catatan poin, notifikasi, dan token pemulihan. Garis putus pada notifikasi menunjukkan referensi user_id yang dijaga aplikasi.')
widefig('erd_akun',5.65)
p('source_id pada poin dibaca bersama source_type. Tabel login_attempts dan store_settings menyimpan pembatasan login serta konfigurasi. Tabel migrasi dan tabel warisan yang tidak dipakai alur MVC tidak ditampilkan.','Caption')

page('Diagram konteks sistem',True)
p('Sistem berada di tengah dengan Admin dan Pengguna sebagai entitas luar. Pengguna mencakup pengunjung dan anggota; anggota dapat berbelanja serta menjual produk.')
widefig('dfd_context',5.75)
p('Panah atas membawa data ke sistem; panah bawah mengembalikan informasi kepada aktor. Fitur privat memerlukan login. Tidak ada payment gateway eksternal pada implementasi simulasi.','Caption')

page('DFD level satu akun resep dan produk',True)
p('Proses 1.0 sampai 3.0 menangani akun, resep, serta produk. Aktor dan data store yang sama boleh ditampilkan ulang; penomorannya tetap merujuk bagian sistem yang sama.')
widefig('dfd_level1_a',6.3)
p('D1 memuat akun dan pemulihan; D2 memuat resep, interaksi, poin, dan notifikasi; D3 memuat produk, pengajuan, dan tautan produk. Proses 3.0 membaca resep terbit dari D2 sebelum menerima pengajuan.','Caption')

page('DFD level satu belanja dan keuangan',True)
p('Proses 4.0 membuat pesanan serta mereservasi stok. Proses 5.0 menangani donasi, pengeluaran, dan restok, serta membaca pesanan Paid untuk rekap penjualan.')
widefig('dfd_level1_b',6.3)
p('D4 memuat orders dan order_items. D5 memuat donations, cash_expenses, serta stock_movements. Panah membedakan pembacaan harga dan stok, pencatatan pesanan, serta mutasi persediaan.','Caption')

page('Flowmap sistem belanja')
p('Kolom menunjukkan pelaku dan sistem yang menerima atau menghasilkan informasi pada alur belanja. Perubahan status pemenuhan dicatat admin.')
fig('flowmap',maxheight=7.7)

page('Use case aplikasi')
p('Penjual merupakan anggota yang memiliki produk. Admin juga dapat memakai fungsi anggota; fungsi administrasi memerlukan peran admin.')
fig('usecase',maxheight=7.55)
p('Garis menghubungkan aktor dengan fungsi yang digunakan. Segitiga kosong menunjukkan pewarisan peran. Semua proses privat memerlukan sesi masuk.','Caption')

page('Flowgraph checkout')
p('Flowgraph memodelkan kontrol pada Shop checkout. Validasi formulir di controller dan kegagalan SQL tidak diperinci. Penyimpanan order, loop penyimpanan item, dan mutasi stok dirangkum pada simpul 7. Rincian simpul tersedia pada halaman matriks.')
fig('flowgraph',maxheight=6.6)
p('Graf memiliki 11 simpul dan 14 sisi dengan satu komponen terhubung. Kompleksitas siklomatik V G = E - N + 2 = 14 - 11 + 2 = 5. Nilai berlaku untuk abstraksi ini, bukan seluruh fungsi PHP.','Caption')

page('Matriks ketetanggaan flowgraph')
p('Baris adalah simpul asal dan kolom adalah simpul tujuan. Nilai 1 berarti ada sisi langsung; 0 berarti tidak ada. Penomoran sama dengan flowgraph checkout.')
matrix=[[str(i)]+[1 if (i,j) in EDGES else 0 for j in range(1,12)] for i in range(1,12)]
table(['Dari ke']+list(range(1,12)),matrix,[.8]+[.565]*11,9)
h('Pemetaan simpul')
table(['Simpul','Proses'],[
 ('1 dan 2','Mulai transaksi dan periksa request yang sudah diproses'),
 ('3 dan 4','Periksa keranjang kosong dan iterasi item'),
 ('5 dan 6','Kunci produk, periksa stok, dan hitung total'),
 ('7 dan 8','Simpan pesanan serta stok lalu commit hasil baru'),
 ('9','Kembalikan pesanan lama untuk request berulang'),
 ('10 dan 11','Rollback saat validasi gagal dan keluar dari proses'),
 ],[1,6],10)
h('Skenario pemeriksaan')
p('Skenario meliputi request berulang, keranjang kosong, stok gagal, dan satu atau beberapa produk valid. Request berulang tidak membuat pesanan baru; kegagalan stok membatalkan transaksi. Matriks memuat 14 sisi, sehingga V G = 14 - 11 + 2 = 5.')

page('Matriks hak akses dan arsitektur')
p('Hak penjual mengikuti akun anggota dan dibatasi kepemilikan produk. Semua akses admin diperiksa pada server.')
table(['Fungsi','Pengunjung','Anggota','Admin'],[
 ('Resep terbit dan toko','Lihat','Lihat','Lihat'),
 ('Resep Pending atau Rejected','Tidak','Milik sendiri','Semua'),
 ('Kirim edit dan hapus resep','Tidak','Milik sendiri','Semua'),
 ('Favorit komentar dan rating','Tidak','Ya','Ya'),
 ('Keranjang','Ya','Ya','Ya'),
 ('Checkout dan pesanan saya','Tidak','Milik sendiri','Milik sendiri'),
 ('Produk saya dan pesanan masuk','Tidak','Produk sendiri','Produk sendiri'),
 ('Validasi resep dan produk','Tidak','Tidak','Ya'),
 ('Pengelolaan semua pesanan','Tidak','Tidak','Ya'),
 ('Produk stok keuangan pengguna','Tidak','Tidak','Ya'),
 ('Donasi simulasi dan bukti','Tidak','Milik sendiri','Milik sendiri'),
 ('Rekap seluruh donasi','Tidak','Tidak','Ya'),
 ('Profil kata sandi dan keluar','Tidak','Akun sendiri','Akun sendiri'),
 ],[3.05,1.05,1.5,1.4],9.5)
h('Penerapan MVC')
p('index.php menerima permintaan dan Router memilih controller dari app/routes.php. Controller memeriksa sesi, peran, CSRF, serta formulir. Model menangani kueri dan transaksi melalui PDO. View menghasilkan halaman HTML menggunakan layout dan sidebar bersama. MySQL menyimpan data; gambar diolah menjadi WebP dan ditempatkan pada penyimpanan unggahan.')
h('Acuan implementasi')
p('Diagram mengacu pada app/routes.php, AccountController.php, RecipeController.php, ShopController.php, AdminController.php, DonationController.php, app/Models/Shop.php, database/schema.sql, dan database/migrate.php. Status pembayaran, hak akses, serta alur pemenuhan mengikuti implementasi tersebut.')
for root in [doc._element,doc.styles.element]:
    for node in list(root.iter(qn('w:pBdr'))):node.getparent().remove(node)
path=OUT/(sys.argv[1] if len(sys.argv)>1 else 'Laporan_Alur_Resep_Nusantara.docx');doc.save(path);print(path)
