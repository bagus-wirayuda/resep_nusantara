from pathlib import Path
import subprocess, math
from PIL import Image, ImageDraw, ImageFont

ROOT=Path(__file__).resolve().parents[2]
FIG=ROOT/'docs/report/diagrams'
FIG.mkdir(parents=True,exist_ok=True)
INK='#25392f'; LINE='#61746b'; PALE='#f1f5f1'; GREEN='#dfeae1'
DOT=r'C:\Program Files (x86)\Graphviz\bin\dot.exe'
def dot(name,body,extra=''):
    source='digraph G { graph [bgcolor="white",pad="0.18",nodesep="0.35",ranksep="0.45",dpi=240]; node [fontname="Arial",fontsize=12,shape=box,style="filled",fillcolor="#f1f5f1",color="#61746b",margin="0.15,0.10"]; edge [fontname="Arial",fontsize=10,color="#61746b",arrowsize=0.7];'+extra+body+'}'
    path=FIG/(name+'.dot');path.write_text(source,encoding='utf-8')
    subprocess.run([DOT,'-Tpng',str(path),'-o',str(FIG/(name+'.png'))],check=True,capture_output=True)

dot('flowchart','''
 node [fontsize=15]; edge [fontsize=12]; graph [ranksep="0.30"];
 s [label="Mulai",shape=oval,fillcolor="#dfeae1"];
 a [label="Anggota masuk dan menulis resep"];
 b [label="Data dan foto valid?",shape=diamond];
 c [label="Simpan resep berstatus Pending"];
 d [label="Admin meninjau resep"];
 e [label="Disetujui?",shape=diamond];
 r [label="Rejected dan catatan perbaikan"];
 f [label="Approved dan tampil di katalog\nPoin serta notifikasi dicatat"];
 z [label="Selesai",shape=oval,fillcolor="#dfeae1"];
 s->a->b; b->a [label="Tidak / perbaiki"]; b->c [label="Ya"]; c->d->e;
 e->r [label="Tidak"]; r->a [label="Revisi"]; e->f [label="Ya"]; f->z;
 ''')
def entity(key,title,attrs):
    lines=''.join('<TR><TD ALIGN="LEFT">'+x+'</TD></TR>' for x in attrs)
    return f'{key} [shape=plain,label=<<TABLE BORDER="1" CELLBORDER="0" CELLSPACING="0" CELLPADDING="6" COLOR="#61746b"><TR><TD BGCOLOR="#dfeae1"><B>{title}</B></TD></TR>{lines}</TABLE>>];'
dot('erd_resep',''.join([
 entity('u','users',['PK id','username','role']),
 entity('r','resep',['PK id','FK creator_user_id','nama_resep','moderation_status']),
 entity('f','favorit',['PK id','FK user_id','FK resep_id']),
 entity('c','komentar',['PK id','FK user_id','FK resep_id','REF parent_id']),
 entity('rr','recipe_ratings',['PK FK user_id','PK FK recipe_id','rating']),
 entity('p','points_transactions',['PK id','FK user_id','points_delta','REF source_id']),
 entity('n','notifications',['PK id','REF user_id','title, is_read']),
 ])+'''
 u->r [taillabel="0..1",headlabel="0..N",label="pembuat",dir=none];
 u->f [taillabel="1",headlabel="0..N",dir=none]; r->f [taillabel="1",headlabel="0..N",dir=none];
 u->c [taillabel="1",headlabel="0..N",dir=none]; r->c [taillabel="1",headlabel="0..N",dir=none];
 u->rr [taillabel="1",headlabel="0..N",dir=none]; r->rr [taillabel="1",headlabel="0..N",dir=none];
 u->p [taillabel="1",headlabel="0..N",dir=none];u->n [taillabel="1",headlabel="0..N",style=dashed,dir=none];
 c->c [label="balasan 0..N",style=dashed,dir=none];
 ''','rankdir=TB; graph [ranksep="0.65",nodesep="0.55"];')
dot('erd_belanja',''.join([
 entity('u','users',['PK id','role']),entity('r','resep',['PK id','FK creator_user_id']),
 entity('p','products',['PK id, REF owner_user_id','name, price, stock, is_active']),
 entity('s','product_submissions',['PK id, FK submitted_by','FK recipe_id','REF approved_product_id','name, price, stock, status']),
 entity('rp','recipe_products',['PK FK recipe_id + product_id']),
 entity('o','orders',['PK id, FK user_id','order_code, total, request_key','payment_status, order_status']),
 entity('i','order_items',['PK id, FK order_id','FK product_id, REF seller_user_id','product_name, unit_price','quantity, line_total']),
 entity('sm','stock_movements',['PK id, FK product_id','movement_type, quantity','REF reference_type + reference_id']),
 ])+'''
 u->s [label="1 : 0..N",dir=none];r->s [label="1 : 0..N",dir=none];
 s->p [label="0..N : 0..1",style=dashed,dir=none];u->p [label="0..1 : 0..N",style=dashed,dir=none];
 r->rp [label="1 : 0..N",dir=none];p->rp [label="1 : 0..N",dir=none];
 u->o [label="1 : 0..N",dir=none];o->i [label="1 : 1..N",dir=none];
 p->i [label="0..1 : 0..N",dir=none];p->sm [label="1 : 0..N",dir=none];
 u->i [label="penjual 0..1 : 0..N",style=dashed,dir=none];
 ''','rankdir=TB; graph [ranksep="0.55",nodesep="0.5"];')
dot('erd_keuangan',''.join([
 entity('u','users',['PK id']),entity('r','resep',['PK id']),entity('p','products',['PK id']),
 entity('d','donations',['PK id, FK donor_user_id','FK recipe_id','REF recipe_creator_user_id','amount, orphanage_amount','status, request_key']),
 entity('e','cash_expenses',['PK id, REF created_by','REF product_id','expense_date, amount','stock_quantity']),
 ])+'''
 u->d [label="1 : 0..N donor",dir=none];r->d [label="0..1 : 0..N",dir=none];
 u->e [label="1 : 0..N admin",style=dashed,dir=none];p->e [label="0..1 : 0..N",style=dashed,dir=none];
 ''','rankdir=LR;')
dot('dfd_context','''
 g [label="Pengunjung",fillcolor="white"];m [label="Anggota termasuk penjual",fillcolor="white"];a [label="Admin",fillcolor="white"];
 s [label="0\nSistem Resep Nusantara",shape=ellipse,fillcolor="#dfeae1",width=2.4,height=1.1];
 g->s [label="pencarian / registrasi"];s->g [label="katalog / hasil registrasi"];
 m->s [label="resep, produk, checkout, donasi"];s->m [label="status, pesanan, bukti simulasi"];
 a->s [label="validasi, status, pengeluaran"];s->a [label="antrean, pengguna, rekap"];
 {rank=same;g;m;a;}
 ''','rankdir=TB;')

def font(size,bold=False):return ImageFont.truetype('C:/Windows/Fonts/arial'+('bd' if bold else '')+'.ttf',size)
def canvas(w,h):
    im=Image.new('RGB',(w,h),'white');return im,ImageDraw.Draw(im)
def text(d,b,label,size=30,bold=False,color=INK):
    x0,y0,x1,y1=b;ft=font(size,bold);lines=[]
    for para in label.split('\n'):
        line=''
        for word in para.split():
            trial=(line+' '+word).strip()
            if d.textlength(trial,font=ft)>x1-x0-20 and line:lines.append(line);line=word
            else:line=trial
        lines.append(line)
    y=y0+(y1-y0-len(lines)*(size+8))/2
    for line in lines:
        w=d.textlength(line,font=ft);d.text((x0+(x1-x0-w)/2,y),line,font=ft,fill=color);y+=size+8
def box(d,b,label,shape='rect',size=30,fill=PALE):
    if shape=='ellipse':d.ellipse(b,fill=fill,outline=LINE,width=3)
    elif shape=='diamond':
        x0,y0,x1,y1=b;d.polygon([(x0,(y0+y1)/2),((x0+x1)/2,y0),(x1,(y0+y1)/2),((x0+x1)/2,y1)],fill=fill,outline=LINE,width=3)
    else:d.rectangle(b,fill=fill,outline=LINE,width=3)
    text(d,b,label,size)
def arrow(d,points,label=None,labelbox=None,size=25):
    d.line(points,fill=LINE,width=3);x,y=points[-1];px,py=points[-2];ang=math.atan2(y-py,x-px)
    d.polygon([(x,y),(x-14*math.cos(ang-.45),y-14*math.sin(ang-.45)),(x-14*math.cos(ang+.45),y-14*math.sin(ang+.45))],fill=LINE)
    if label and labelbox:d.rectangle(labelbox,fill='white');text(d,labelbox,label,size)

im,d=canvas(2100,1750)
rows=[
 ('Pengunjung\nAnggota','1.0\nAkses akun','D1 Akun\nusers, password_resets\nlogin_attempts','identitas / kredensial','hasil autentikasi / profil'),
 ('Pengunjung\nAnggota dan Admin','2.0\nResep dan interaksi','D2 Resep\nresep, favorit, komentar\nratings, poin, notifikasi','pencarian / resep / interaksi','resep terbit / status / favorit'),
 ('Pengunjung\nPenjual dan Admin','3.0\nProduk dan validasi','D3 Produk\nproducts, recipe_products\nproduct_submissions','pencarian / pengajuan / validasi','katalog / hasil validasi'),
 ('Pembeli\nPenjual dan Admin','4.0\nTransaksi belanja','D4 Pesanan\norders, order_items\nD3 Produk dan stok','keranjang / alamat / pembayaran','pesanan / status / item penjual'),
 ('Anggota\nAdmin','5.0\nDonasi dan keuangan','D5 Keuangan\ndonations, cash_expenses\nstock_movements','donasi / pengeluaran / restok','bukti simulasi / rekap keuangan'),
]
for j,(actor,process,store,request,response) in enumerate(rows):
    y=35+j*340
    box(d,(20,y+85,360,y+245),actor,size=35,fill='white')
    box(d,(815,y+65,1225,y+265),process,'ellipse',36,GREEN)
    box(d,(1645,y+55,2075,y+275),store,size=33,fill='white');d.line([(1645,y+75),(2075,y+75)],fill=LINE,width=3)
    arrow(d,[(360,y+130),(815,y+130)],request,(375,y+30,800,y+125),29)
    arrow(d,[(815,y+205),(360,y+205)],response,(375,y+220,800,y+315),29)
    arrow(d,[(1225,y+130),(1645,y+130)],'data tersimpan',(1240,y+40,1630,y+120),30)
    arrow(d,[(1645,y+205),(1225,y+205)],'data dibaca',(1240,y+220,1630,y+305),30)
text(d,(800,1690,2090,1750),'4.0 membaca harga dan memperbarui stok D3. 5.0 membaca pesanan Paid D4.',25)
im.save(FIG/'dfd_level1.png')

im,d=canvas(2000,2280)
for j,lane in enumerate(['Pembeli','Sistem','Penjual','Admin']):
    d.rectangle((j*500,0,(j+1)*500-1,2279),outline='#d5ddd7',width=2)
    d.rectangle((j*500,0,(j+1)*500-1,120),fill=GREEN,outline=LINE,width=2)
    text(d,(j*500,0,(j+1)*500,120),lane,35,True)
def lane(col,row,label,shape='rect'):
    x=col*500+55;y=180+row*235;box(d,(x,y,x+390,y+145),label,shape,35)
lane(0,0,'Pilih bumbu dan jumlah');lane(1,0,'Tampilkan keranjang\nHarga dari database')
lane(0,1,'Isi alamat dan checkout');lane(1,1,'Validasi formulir\nKunci stok dalam transaksi')
lane(1,2,'Stok cukup?','diamond');lane(0,2,'Perbaiki jumlah\natau keranjang')
lane(1,3,'Simpan pesanan Pending\nReservasi stok');lane(2,3,'Lihat item miliknya\nAlamat belum ditampilkan')
lane(0,4,'Bayar melalui simulasi');lane(1,4,'Catat pembayaran Paid')
lane(2,5,'Lihat item dan alamat\nSiapkan produk');lane(3,5,'Kelola pesanan\nPaid ke Processing')
lane(3,6,'Catat Shipped\nlalu Completed');lane(1,6,'Simpan status\nKirim notifikasi')
lane(0,7,'Pantau status\ndi Pesanan saya');lane(1,7,'Rekap penjualan Paid\nuntuk Keuangan')
for points in [[(445,252),(555,252)],[(250,325),(250,415)],[(445,487),(555,487)],[(750,560),(750,650)],[(945,957),(1055,957)],[(555,957),(490,957),(490,1192),(445,1192)],[(445,1192),(555,1192)],[(945,1192),(1250,1192),(1250,1355)],[(945,1192),(1750,1192),(1750,1355)],[(1750,1500),(1750,1590)],[(1555,1662),(945,1662)],[(555,1662),(250,1662),(250,1825)],[(750,1735),(750,1825)]]:arrow(d,points)
arrow(d,[(555,722),(445,722)],'Tidak',(445,670,555,720),23)
arrow(d,[(750,795),(750,885)],'Ya',(755,798,850,870),24)
text(d,(50,2070,1950,2245),'Pesanan Pending dapat dibatalkan pembeli sebelum pembayaran; sistem mengembalikan stok satu kali. Penjual memantau itemnya, sedangkan perubahan status pemenuhan dicatat admin.',29)
im.save(FIG/'flowmap.png')

im,d=canvas(2100,2200);d.rectangle((430,35,1670,2165),outline=LINE,width=3)
text(d,(450,45,1650,130),'Sistem Resep Nusantara',40,True)
def actor(x,y,label):
    d.ellipse((x-25,y,x+25,y+50),outline=INK,width=4)
    for pts in [[(x,y+50),(x,y+130)],[(x-55,y+80),(x+55,y+80)],[(x,y+130),(x-45,y+185)],[(x,y+130),(x+45,y+185)]]:d.line(pts,fill=INK,width=4)
    text(d,(x-150,y+192,x+150,y+270),label,36,True)
actor(190,180,'Pengunjung');actor(190,760,'Anggota');actor(190,1500,'Penjual');actor(1900,1580,'Admin')
labels=['Cari dan baca resep\nLihat bumbu instan','Daftar dan masuk\nPulihkan kata sandi','Kirim dan revisi resep','Favorit, komentar\ndan penilaian','Keranjang, checkout\ndan pesanan saya','Donasi simulasi\ndan bukti donasi','Profil dan pengaturan','Ajukan produk\nLihat produk saya','Lihat pesanan masuk\nItem milik penjual','Validasi resep\ndan produk','Kelola produk dan stok\nCatat pengeluaran','Kelola status pesanan\nLihat rekap dan pengguna']
centers=[]
for k,label in enumerate(labels):
    x=550;y=160+k*163;box(d,(x,y,x+1000,y+125),label,'ellipse',38,'white');centers.append((x,y))
def assoc(ax,ay,k,right=False):
    x,y=centers[k];d.line([(ax,ay),(x+1000 if right else x,y+62)],fill='#9bab9f',width=3)
for k in [0,1]:assoc(245,260,k)
for k in [2,3,4,5,6]:assoc(245,840,k)
for k in [7,8]:assoc(245,1580,k)
for k in [9,10,11]:assoc(1845,1660,k,True)
def generalize(x,y0,y1):
    d.line([(x,y0),(x,y1+24)],fill=LINE,width=3);d.polygon([(x,y1),(x-16,y1+25),(x+16,y1+25)],fill='white',outline=LINE,width=3)
generalize(190,760,470);generalize(190,1500,1050)
text(d,(1690,980,2080,1320),'Admin juga dapat memakai fungsi anggota.',32)
im.save(FIG/'usecase.png')

EDGES=[(1,2),(2,9),(2,3),(3,10),(3,4),(4,5),(4,7),(5,10),(5,6),(6,4),(7,8),(8,11),(9,11),(10,11)]
dot('flowgraph','''
 node [shape=circle,fontsize=22,fixedsize=true,width="0.65"]; edge [fontsize=13];
 1 [label="1"];2 [label="2"];3 [label="3"];4 [label="4"];5 [label="5"];6 [label="6"];
 7 [label="7"];8 [label="8"];9 [label="9"];10 [label="10"];11 [label="11"];
 1->2;2->9 [label="Ya"];2->3 [label="Tidak"];3->10 [label="Ya"];3->4 [label="Tidak"];
 4->5 [label="Ya"];4->7 [label="Tidak"];5->10 [label="Tidak"];5->6 [label="Ya"];6->4;
 7->8->11;9->11;10->11;
 ''')
print('Diagram sistem selesai')
