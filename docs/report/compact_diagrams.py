"""Five form-action diagrams following the supplied textbook reference."""
from pathlib import Path
from types import SimpleNamespace
from html import escape
import json, math
from process_diagrams import graph_analysis, matrix_svg, analysis_sheet
import process_diagrams as shared

ROOT=Path(__file__).resolve().parents[2]
OUT=ROOT/'docs/report/compact';OUT.mkdir(parents=True,exist_ok=True)
shared.OUT=OUT
NS='http://www.w3.org/2000/svg'
INK='#303431';GOLD='#bd952b';BLUE='#35729a';RED='#a44b45';PURPLE='#80678c'

MODELS=[
 dict(title='Pengelolaan resep',input='Input data\nresep',choices=['Simpan','Hapus','Batal','Keluar'],actions=['Simpan','Hapus','Batal'],data=['Data resep','Data resep',None],
      sources=['RecipeController::form','RecipeController::delete'],
      explanation='Anggota mengelola resep miliknya. Simpan menambah atau memperbarui resep dengan status Pending; hapus menghapus resep yang berhak diakses. Batal kembali ke daftar tanpa menyimpan. B membuka modul, X kembali ke input, dan A keluar dari modul.',
      checks='Data dan hak akses diperiksa sebelum perubahan; data tidak valid tidak disimpan.'),
 dict(title='Pengelolaan produk bumbu',input='Input data\nproduk',choices=['Simpan','Ubah status','Batal','Keluar'],actions=['Simpan','Ubah status','Batal'],data=['Data produk','Data produk',None],
      sources=['AdminController::products'],
      explanation='Admin menambah atau mengubah produk, membalik status aktif, atau membatalkan pengisian. Stok awal dicatat saat produk baru dibuat; penambahan stok berikutnya dilakukan melalui restok pada menu keuangan.',
      checks='Akses admin dan data produk harus valid. Ubah status mengganti Aktif menjadi Nonaktif atau sebaliknya.'),
 dict(title='Keranjang dan checkout',input='Input belanja\ndan alamat',choices=['Simpan jumlah','Hapus item','Checkout','Keluar'],actions=['Simpan\njumlah','Hapus item','Checkout'],data=['Sesi\nkeranjang','Sesi\nkeranjang','Data\npesanan'],
      sources=['ShopController::cart','ShopController::checkout','Shop::checkout'],
      explanation='Jumlah dan penghapusan item memperbarui keranjang dalam sesi. Checkout memerlukan login, alamat yang valid, dan stok mencukupi; pesanan serta rincian item disimpan dalam transaksi, lalu keranjang dikosongkan. X memuat kembali data belanja setelah aksi.',
      checks='Jumlah dibatasi 1–99 dan stok tersedia. Checkout yang sama tidak membuat pesanan ganda.'),
 dict(title='Pesanan pembeli',input='Pilih data\npesanan',choices=['Bayar','Batalkan','Cetak','Keluar'],actions=['Bayar','Batalkan','Cetak'],data=['Data\npesanan','Data\npesanan','Bukti\npesanan'],third_kind='document',
      sources=['ShopController::order','Shop::cancel'],
      explanation='Pembeli hanya mengakses pesanannya sendiri. Bayar merupakan simulasi yang mengubah Pending menjadi Paid. Pembatalan hanya sebelum pembayaran dan mengembalikan stok satu kali; cetak menampilkan bukti tanpa mengubah transaksi.',
      checks='Pembayaran dan pembatalan hanya dijalankan untuk pesanan Pending milik pembeli.'),
 dict(title='Validasi resep',input='Pilih resep\nPending',choices=['Setujui','Tolak','Lihat resep','Keluar'],actions=['Setujui','Tolak','Lihat resep'],data=['Status\nresep','Status\nresep','Detail\nresep'],third_kind='io',
      sources=['AdminController::recipes','AdminController::moderate','RecipeController::show'],
      explanation='Admin meninjau resep Pending. Setujui menerbitkan resep dan mencatat poin sekali; tolak menyimpan alasan penolakan. Hasil tinjauan dan notifikasi dicatat bersama. Lihat resep membuka detail tanpa mengubah status.',
      checks='Akses admin harus valid; penolakan memerlukan alasan dan resep tidak boleh sudah ditinjau.'),
]

def text(x,y,label,size=25,color=INK,anchor='middle',family='Times New Roman',weight='normal'):
    lines=label.split('\n');start=y-(len(lines)-1)*size*.56
    return '<text text-anchor="'+anchor+'" font-family="'+family+'" font-size="'+str(size)+'" font-weight="'+weight+'" fill="'+color+'">'+''.join(f'<tspan x="{x}" y="{start+i*size*1.12+size*.33}">{escape(line)}</tspan>' for i,line in enumerate(lines))+'</text>'

def begin(w,h):
    return [f'<svg xmlns="{NS}" width="{w}" height="{h}" viewBox="0 0 {w} {h}"><rect width="100%" height="100%" fill="white"/><defs><marker id="arrow" markerWidth="8" markerHeight="8" refX="7" refY="4" orient="auto" markerUnits="userSpaceOnUse"><path d="M0 0 L8 4 L0 8 Z" fill="{INK}"/></marker></defs>']

def wire(points,label='',at=None,size=24):
    assert all(abs(a[0]-b[0])<.01 or abs(a[1]-b[1])<.01 for a,b in zip(points,points[1:])),points
    points=' '.join(f'{x},{y}' for x,y in points)
    value=f'<polyline points="{points}" fill="none" stroke="white" stroke-width="5"/><polyline points="{points}" fill="none" stroke="{INK}" stroke-width="1.7" marker-end="url(#arrow)"/>'
    if label:value+=text(*at,label,size,family='Arial')
    return value

def rect(x,y,w,h,label,color=BLUE,size=25):
    return f'<rect x="{x}" y="{y}" width="{w}" height="{h}" fill="white" stroke="{color}" stroke-width="3"/>'+text(x+w/2,y+h/2,label,size)

def portal(x,y,label):
    return f'<path d="M{x-38} {y-31} L{x+38} {y-31} L{x+38} {y+7} L{x} {y+35} L{x-38} {y+7} Z" fill="white" stroke="{RED}" stroke-width="3"/>'+text(x,y-3,label,30)

def store(x,y,label,kind='data'):
    if kind=='document':
        shape=f'<path d="M{x} {y-40} H{x+175} V{y+42} Q{x+130} {y+57} {x+88} {y+42} Q{x+45} {y+27} {x} {y+42} Z"'
    elif kind=='io':shape=f'<polygon points="{x+25},{y-40} {x+175},{y-40} {x+150},{y+40} {x},{y+40}"'
    else:shape=f'<path d="M{x+25} {y-40} H{x+150} C{x+183} {y-22} {x+183} {y+22} {x+150} {y+40} H{x+25} C{x-8} {y+22} {x-8} {y-22} {x+25} {y-40} Z"'
    return shape+f' fill="white" stroke="{BLUE}" stroke-width="3"/>'+text(x+87.5,y,label,25)

def flowchart(m,stem):
    s=begin(1000,1185)
    s.extend([wire([(190,85),(190,120)]),wire([(190,200),(190,235)]),wire([(190,385),(190,420)]),wire([(452,160),(315,160)])])
    s.extend([portal(190,50,'B'),f'<polygon points="80,120 330,120 300,200 50,200" fill="white" stroke="{GOLD}" stroke-width="3"/>',text(190,160,m['input'],26)])
    s.append(f'<circle cx="480" cy="160" r="28" fill="white" stroke="{GOLD}" stroke-width="3"/>'+text(480,160,'X',29))
    s.append(f'<rect x="65" y="235" width="250" height="150" fill="white" stroke="{GOLD}" stroke-width="3"/>')
    for j,choice in enumerate(m['choices']):s.append(text(83,260+j*34,f'{j+1}. {choice}',25,anchor='start'))
    for j,y in enumerate([460,660,860]):
        color=['#8ea658','#748d6a','#53594e'][j]
        s.append(wire([(280,y),(410,y)],'Y',(335,y-21)))
        s.append(wire([(190,y+40),(190,y+160 if j<2 else 990)],'T',(215,y+87)))
        s.append(f'<polygon points="190,{y-40} 280,{y} 190,{y+40} 100,{y}" fill="white" stroke="{color}" stroke-width="3"/>'+text(190,y,str(j+1),29))
        s.append(rect(410,y-40,185,80,m['actions'][j],BLUE if j<2 else '#53594e'))
        if m['data'][j]:
            kind=m.get('third_kind','data') if j==2 else 'data'
            left,right=(697.5,847.5) if kind=='io' else (685,860)
            s.extend([wire([(595,y),(left,y)]),wire([(right,y),(922,y)]),store(685,y,m['data'][j],kind)])
        else:s.append(wire([(595,y),(922,y)]))
        s.append(f'<circle cx="950" cy="{y}" r="28" fill="white" stroke="{GOLD}" stroke-width="3"/>'+text(950,y,'X',29))
    s.extend([rect(90,990,200,80,m['choices'][3],PURPLE),wire([(190,1070),(190,1099)]),portal(190,1130,'A')])
    s.append('</svg>');(OUT/(stem+'_flowchart.svg')).write_text(''.join(s),encoding='utf-8')

def model_graph(m):
    nodes={};edges=[]
    def node(k,label,kind='process'):nodes[k]={'number':len(nodes)+1,'label':label,'kind':kind}
    def edge(a,b,label=''):edges.append({'a':a,'b':b,'label':label})
    node('start','B','terminal');node('input',m['input'].replace('\n',' '),'io');node('menu','Pilihan aksi')
    for j in range(3):
        node(f'd{j}',f'Pilihan {j+1}','decision');node(f'a{j}',m['actions'][j].replace('\n',' '))
        if m['data'][j]:node(f's{j}',m['data'][j].replace('\n',' '),'io' if j==2 and m.get('third_kind') else 'process')
    node('exit',m['choices'][3]);node('end','A','terminal')
    edge('start','input');edge('input','menu');edge('menu','d0')
    for j in range(3):
        edge(f'd{j}',f'a{j}','Ya')
        if m['data'][j]:edge(f'a{j}',f's{j}');edge(f's{j}','input')
        else:edge(f'a{j}','input')
        edge(f'd{j}',f'd{j+1}' if j<2 else 'exit','Tidak')
    edge('exit','end')
    return SimpleNamespace(title=m['title'],nodes=nodes,edges=edges)

def flowgraph(p,stem):
    s=begin(600,830);coords={'start':(115,35),'input':(115,105),'menu':(115,175),'exit':(115,705),'end':(115,785)}
    for j,y in enumerate([255,425,595]):coords.update({f'd{j}':(115,y),f'a{j}':(275,y),f's{j}':(415,y)})
    paths={('start','input'):([(115,54),(115,86)],(92,70)),('input','menu'):([(115,124),(115,156)],(92,140)),('menu','d0'):([(115,194),(115,236)],(92,214)),('exit','end'):([(115,724),(115,766)],(92,745))}
    for j,y in enumerate([255,425,595]):
        paths[(f'd{j}',f'a{j}')]=([(134,y),(256,y)],(195,y-19))
        paths[(f'd{j}',f'd{j+1}' if j<2 else 'exit')]=([(115,y+19),(115,coords[f'd{j+1}' if j<2 else 'exit'][1]-19)],(92,y+(85 if j<2 else 55)))
        last=f's{j}' if f's{j}' in p.nodes else f'a{j}'
        if last.startswith('s'):paths[(f'a{j}',last)]=([(294,y),(396,y)],(345,y-19))
        x=coords[last][0]+19;rx=480+j*40;ry=92+j*13;endx=115+math.sqrt(19**2-(ry-105)**2)
        paths[(last,'input')]=([(x,y),(rx,y),(rx,ry),(endx,ry)],(rx-15,(y+ry)/2))
    for e in p.edges:
        pts,at=paths[(e['a'],e['b'])];s.append(wire(pts,e['code'],at,20))
    for key,node in p.nodes.items():
        x,y=coords[key];fill='#f3dedb' if node['kind']=='decision' else 'white'
        s.append(f'<circle cx="{x}" cy="{y}" r="19" fill="{fill}" stroke="{INK}" stroke-width="1.6"/>'+text(x,y,str(node['number']),25,family='Arial'))
    s.append('</svg>');(OUT/(stem+'_flowgraph.svg')).write_text(''.join(s),encoding='utf-8')

def main():
    records=[]
    for i,m in enumerate(MODELS,1):
        stem=f'{i:02d}';p=model_graph(m);a=graph_analysis(p)
        flowchart(m,stem);flowgraph(p,stem);matrix_svg(a,stem+'_matrix');analysis_sheet(i,m['title'],OUT/(stem+'_flowgraph.svg'),OUT/(stem+'_matrix.svg'),stem+'_analysis')
        records.append(dict(number=i,**m,nodes=p.nodes,edges=p.edges,analysis=a))
        print(f'{i} {p.title}: N={a["N"]}, E={a["E"]}, V={a["V"]}')
    (OUT/'manifest.json').write_text(json.dumps(records,ensure_ascii=False,indent=2),encoding='utf-8')

if __name__=='__main__':main()
