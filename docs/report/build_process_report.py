"""A diagram-only report: one functional flowchart and one analysis page per process."""
from pathlib import Path
import json
from PIL import Image
from docx import Document
from docx.shared import Inches,Pt,RGBColor
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.enum.section import WD_SECTION,WD_ORIENT
from docx.oxml import OxmlElement
from docx.oxml.ns import qn

ROOT=Path(__file__).resolve().parents[2]
FIG=ROOT/'docs/report/processes'
MEDIA=ROOT/'storage/qa/process-docx-media';MEDIA.mkdir(parents=True,exist_ok=True)
data=json.loads((FIG/'manifest.json').read_text(encoding='utf-8'))
screens=json.loads((FIG/'screenshots/manifest.json').read_text(encoding='utf-8'))
assert len(data['models'])==33 and len(screens)==5
doc=Document()
for name,size in [('Normal',10.5),('Title',18),('Heading 1',17),('Caption',9.5)]:
    style=doc.styles[name];style.font.name='Arial';style.font.size=Pt(size);style.font.color.rgb=RGBColor(0,0,0)
    style.element.get_or_add_rPr().rFonts.set(qn('w:ascii'),'Arial');style.element.rPr.rFonts.set(qn('w:hAnsi'),'Arial')
    style.paragraph_format.line_spacing=1.1;style.paragraph_format.space_before=Pt(0);style.paragraph_format.space_after=Pt(6)
doc.styles['Caption'].font.italic=False
for name in ['Title','Heading 1']:doc.styles[name].font.bold=True
doc.core_properties.title='Flowchart Flowgraph dan Matriks Proses Resep Nusantara'
doc.core_properties.subject='33 proses fungsional dengan flowgraph matriks jalur independen dan lima tampilan aplikasi'
doc.core_properties.author='Resep Nusantara'
setting=OxmlElement('w:doNotAutoCompressPictures');doc.settings.element.append(setting)

def section(landscape):
    current=doc.sections[-1]
    if len(doc.paragraphs)>0 and (current.page_width>current.page_height)!=landscape:current=doc.add_section(WD_SECTION.NEW_PAGE)
    current.orientation=WD_ORIENT.LANDSCAPE if landscape else WD_ORIENT.PORTRAIT
    current.page_width=Inches(11 if landscape else 8.5);current.page_height=Inches(8.5 if landscape else 11)
    current.left_margin=current.right_margin=Inches(.6 if landscape else .7)
    current.top_margin=Inches(.48);current.bottom_margin=Inches(.5);current.footer_distance=Inches(.2)
    return current

first=True
def page(title,landscape=False):
    global first
    before=len(doc.sections);section(landscape)
    para=doc.add_paragraph(title,'Title' if first else 'Heading 1')
    if not first and len(doc.sections)==before:para.paragraph_format.page_break_before=True
    first=False
    return para

def image(path,width,height):
    with Image.open(path) as im:
        w=min(width,height*im.width/im.height);h=w*im.height/im.width
        target=(round(w*300),round(h*300))
        media=MEDIA/path.name
        if 'A' in im.getbands():
            white=Image.new('RGB',im.size,'white');white.paste(im,mask=im.getchannel('A'));im=white
        if im.width>target[0]:im=im.resize(target,Image.Resampling.LANCZOS)
        im.convert('RGB').save(media,format='PNG',compress_level=6)
    para=doc.add_paragraph();para.alignment=WD_ALIGN_PARAGRAPH.CENTER
    para.paragraph_format.line_spacing=1;para.paragraph_format.space_after=Pt(4)
    run=para.add_run();pic=run.add_picture(str(media),width=Inches(w));pic._inline.docPr.set('descr',path.stem.replace('_',' '))

def caption(value):
    para=doc.add_paragraph(value,'Caption');para.alignment=WD_ALIGN_PARAGRAPH.CENTER

for model in data['models']:
    i=model['number'];stem=f'{i:02d}';title=model['title']
    with Image.open(FIG/(stem+'_flowchart.png')) as im:
        portrait_scale=min(7.05/im.width,8.15/im.height)
        landscape_scale=min(9.6/im.width,5.8/im.height)
        landscape=landscape_scale>portrait_scale
    page(f'{i} Flowchart {title.lower()}',landscape)
    image(FIG/(stem+'_flowchart.png'),9.6 if landscape else 7.05,5.8 if landscape else 8.15)
    caption(f'Gambar {i}.1 Flowchart {title.lower()}')
    doc.add_paragraph(model['explanation'])
    page(f'{i} Flowgraph dan matriks {title.lower()}',True)
    image(FIG/(stem+'_analysis.png'),9.75,5.0)
    a=model['analysis']
    paragraph=doc.add_paragraph(f'N = {a["N"]}, E = {a["E"]}. V(G) = E − N + 2 = {a["E"]} − {a["N"]} + 2 = {a["V"]}. P = {a["P"]}; V(G) = P + 1 = {a["V"]}.')
    paragraph.paragraph_format.space_after=Pt(3)
    if i==1:
        para=doc.add_paragraph('Nomor simpul mengikuti flowchart. Huruf pada matriks adalah kode sisi; sel kosong berarti tidak ada sisi. P adalah jumlah cabang tambahan. Perhitungan memakai abstraksi proses fungsional, bukan setiap baris kode PHP.')
        para.paragraph_format.space_after=Pt(3)
        for run in para.runs:run.font.size=Pt(9)
    para=doc.add_paragraph();para.paragraph_format.space_after=Pt(2)
    run=para.add_run('Jalur independen');run.bold=True;run.font.size=Pt(9.5)
    para=doc.add_paragraph();para.paragraph_format.line_spacing=1;para.paragraph_format.space_after=Pt(0)
    for j,path in enumerate(a['paths'],1):
        if j>1:para.add_run().add_break()
        run=para.add_run(f'J{j}  '+'–'.join(map(str,path)));run.font.size=Pt(9)

descriptions=[
    'Halaman publik menyediakan pencarian, filter kategori, daerah, durasi, dan pengurutan resep terbit.',
    'Detail resep menampilkan informasi masakan, bahan, langkah, interaksi, dan produk terkait.',
    'Dashboard anggota memperlihatkan ringkasan aktivitas serta akses resep, favorit, belanja, dan penjualan.',
    'Toko menampilkan produk bumbu aktif, harga, stok, dan akses ke keranjang belanja.',
    'Halaman admin menyediakan daftar produk, formulir produk, dan kontrol status aktif produk.',
]
for number,(shot,description) in enumerate(zip(screens,descriptions),34):
    page(f'{number} Tampilan {shot["title"].lower()}',True)
    image(FIG/'screenshots'/(shot['name']+'.png'),9.6,6.0)
    caption(f'Gambar {number}.1 {shot["title"]}')
    doc.add_paragraph(description)

for current in doc.sections:
    footer=current.footer.paragraphs[0];footer.alignment=WD_ALIGN_PARAGRAPH.RIGHT
    if not footer.text and not footer._p.xpath('.//w:fldSimple'):
        field=OxmlElement('w:fldSimple');field.set(qn('w:instr'),'PAGE');footer._p.append(field)
    for run in footer.runs:run.font.size=Pt(9)
for root in [doc._element,doc.styles.element]:
    for border in list(root.iter(qn('w:pBdr'))):border.getparent().remove(border)
out=ROOT/'output/Laporan_Khusus_Diagram_Resep_Nusantara.docx'
doc.save(out);print(out)
