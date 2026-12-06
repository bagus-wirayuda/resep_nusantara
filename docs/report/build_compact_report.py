"""A 15-page report: five flowcharts, five graph/matrix pages, five screenshots."""
from pathlib import Path
import json
from PIL import Image
from docx import Document
from docx.shared import Inches,Pt,RGBColor
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.enum.section import WD_SECTION,WD_ORIENT
from docx.oxml import OxmlElement
from docx.oxml.ns import qn

ROOT=Path(__file__).resolve().parents[2];FIG=ROOT/'docs/report/compact'
MEDIA=ROOT/'storage/qa/compact-docx-media';MEDIA.mkdir(parents=True,exist_ok=True)
models=json.loads((FIG/'manifest.json').read_text(encoding='utf-8'))
screens_dir=ROOT/'docs/report/processes/screenshots'
screens=json.loads((screens_dir/'manifest.json').read_text(encoding='utf-8'))
assert len(models)==len(screens)==5
doc=Document();first=True
for name,size in [('Normal',10.5),('Title',18),('Heading 1',17),('Caption',9.5)]:
    s=doc.styles[name];s.font.name='Arial';s.font.size=Pt(size);s.font.color.rgb=RGBColor(0,0,0)
    s.element.get_or_add_rPr().rFonts.set(qn('w:ascii'),'Arial');s.element.rPr.rFonts.set(qn('w:hAnsi'),'Arial')
    s.paragraph_format.line_spacing=1.05;s.paragraph_format.space_before=Pt(0);s.paragraph_format.space_after=Pt(5)
doc.styles['Title'].font.bold=True;doc.styles['Heading 1'].font.bold=True;doc.styles['Caption'].font.italic=False
doc.core_properties.title='Diagram Utama Resep Nusantara'
doc.core_properties.subject='Lima flowchart pilihan aksi dengan flowgraph matriks dan lima screenshot aplikasi'
doc.core_properties.author='Resep Nusantara'
doc.settings.element.append(OxmlElement('w:doNotAutoCompressPictures'))

def page(title,landscape=False):
    global first
    current=doc.sections[-1];different=(current.page_width>current.page_height)!=landscape
    if not first and different:current=doc.add_section(WD_SECTION.NEW_PAGE)
    current.orientation=WD_ORIENT.LANDSCAPE if landscape else WD_ORIENT.PORTRAIT
    current.page_width=Inches(11 if landscape else 8.5);current.page_height=Inches(8.5 if landscape else 11)
    current.left_margin=current.right_margin=Inches(.6 if landscape else .7)
    current.top_margin=Inches(.46);current.bottom_margin=Inches(.46);current.footer_distance=Inches(.18)
    p=doc.add_paragraph(title,'Title' if first else 'Heading 1')
    if not first and not different:p.paragraph_format.page_break_before=True
    first=False

def image(path,width,height):
    with Image.open(path) as source:
        w=min(width,height*source.width/source.height)
        target=(round(w*300),round(w*source.height/source.width*300))
        im=source.convert('RGBA');white=Image.new('RGBA',im.size,'white');white.alpha_composite(im);im=white.convert('RGB')
        if im.width>target[0]:im=im.resize(target,Image.Resampling.LANCZOS)
        media=MEDIA/path.name;im.save(media,format='PNG',compress_level=6)
    p=doc.add_paragraph();p.alignment=WD_ALIGN_PARAGRAPH.CENTER
    p.paragraph_format.line_spacing=1;p.paragraph_format.space_after=Pt(3)
    pic=p.add_run().add_picture(str(media),width=Inches(w));pic._inline.docPr.set('descr',path.stem.replace('_',' '))

def caption(value):
    p=doc.add_paragraph(value,'Caption');p.alignment=WD_ALIGN_PARAGRAPH.CENTER

def small(value,size=9):
    p=doc.add_paragraph(value);p.paragraph_format.space_after=Pt(4)
    for run in p.runs:run.font.size=Pt(size)
    return p

for m in models:
    i=m['number'];stem=f'{i:02d}';title=m['title'].lower()
    page(f'{i} Flowchart {title}')
    image(FIG/(stem+'_flowchart.png'),7.05,8.12)
    caption(f'Gambar {i}.1 Flowchart {title}')
    doc.add_paragraph(m['explanation'])
    page(f'{i} Flowgraph dan matriks {title}',True)
    image(FIG/(stem+'_analysis.png'),9.75,5.0)
    a=m['analysis']
    small(f'N = {a["N"]}, E = {a["E"]}. V(G) = E − N + 2 = {a["E"]} − {a["N"]} + 2 = {a["V"]}. P = {a["P"]}; V(G) = P + 1 = {a["V"]}.',10)
    if i==1:small('Graf merangkum pilihan aksi pada form; validasi internal berada di dalam proses. Y berarti Ya, T berarti Tidak. Konektor X kembali ke simpul 2. Huruf pada matriks menunjukkan sisi; P adalah cabang tambahan.',9)
    legend='; '.join(f'{n["number"]} {n["label"]}' for n in m['nodes'].values())+'.'
    small('Simpul: '+legend,8.5)
    p=small('Jalur independen',9);p.runs[0].bold=True;p.paragraph_format.space_after=Pt(2)
    p=doc.add_paragraph();p.paragraph_format.line_spacing=1;p.paragraph_format.space_after=Pt(0)
    for j,path in enumerate(a['paths'],1):
        if j>1:p.add_run().add_break()
        p.add_run(f'J{j}  '+'–'.join(map(str,path))).font.size=Pt(9)

descriptions=[
    'Katalog resep menyediakan pencarian dan filter untuk menelusuri masakan yang telah terbit.',
    'Detail resep menampilkan informasi masakan, bahan, langkah memasak, serta akses simpan dan cetak.',
    'Dashboard anggota menyediakan ringkasan aktivitas serta akses resep, favorit, belanja, dan penjualan.',
    'Toko bumbu menampilkan katalog produk yang dapat dipilih untuk dimasukkan ke keranjang.',
    'Admin mengelola produk, harga, status aktif, dan keterkaitan produk dengan resep.',
]
for i,(s,description) in enumerate(zip(screens,descriptions),6):
    page(f'{i} Tampilan {s["title"].lower()}',True)
    image(screens_dir/(s['name']+'.png'),9.6,6.0)
    caption(f'Gambar {i}.1 {s["title"]}');doc.add_paragraph(description)

for current in doc.sections:
    footer=current.footer.paragraphs[0];footer.alignment=WD_ALIGN_PARAGRAPH.RIGHT
    if not footer._p.xpath('.//w:fldSimple'):
        field=OxmlElement('w:fldSimple');field.set(qn('w:instr'),'PAGE');footer._p.append(field)
for root in [doc._element,doc.styles.element]:
    for border in list(root.iter(qn('w:pBdr'))):border.getparent().remove(border)
out=ROOT/'output/Diagram_Utama_Resep_Nusantara_15_Halaman.docx';doc.save(out);print(out)
