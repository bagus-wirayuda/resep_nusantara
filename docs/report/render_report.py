"""Use Word for Windows PDF conversion, then the skill's canonical PNG renderer.

The bundled renderer has no available LibreOffice executable on this host.
Only its conversion function is replaced; pagination comes from Microsoft Word.
"""
from pathlib import Path
import importlib.util, subprocess, sys
ROOT=Path(__file__).resolve().parents[2]
DOC=ROOT/'output'/(sys.argv[1] if len(sys.argv)>1 else 'Laporan_Alur_Resep_Nusantara.docx')
qa_folder='storage/qa/report-compact' if DOC.name=='Diagram_Utama_Resep_Nusantara_15_Halaman.docx' else ('storage/qa/report-processes' if DOC.name=='Laporan_Khusus_Diagram_Resep_Nusantara.docx' else ('storage/qa/report-refined' if len(sys.argv)>1 else 'storage/qa/report'))
OUT=ROOT/qa_folder;OUT.mkdir(parents=True,exist_ok=True)
PDF=OUT/(DOC.stem+'.pdf')
subprocess.run(['powershell.exe','-NoProfile','-ExecutionPolicy','Bypass','-File',str(Path(__file__).with_name('export_pdf.ps1')),str(DOC),str(PDF)],check=True)
skill=Path.home()/'.codex/plugins/cache/openai-primary-runtime/documents/26.1123.11515/skills/documents/render_docx.py'
spec=importlib.util.spec_from_file_location('render_docx',skill)
renderer=importlib.util.module_from_spec(spec);spec.loader.exec_module(renderer)
renderer.convert_to_pdf=lambda *args,**kwargs:(str(PDF),'Rendered using Microsoft Word on Windows')
for stale_page in OUT.glob('page-*.png'):
    stale_page.unlink()
pages=renderer.rasterize(str(DOC),str(OUT),160,False,False)
print(f'{len(pages)} pages rendered')
