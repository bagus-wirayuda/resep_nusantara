"""Generate matching flowcharts, flowgraphs, adjacency matrices and path bases."""
from pathlib import Path
from collections import deque, Counter
from html import escape
from xml.etree import ElementTree as ET
import json, re, subprocess, string, math, hashlib, textwrap, copy
from PIL import ImageFont
from process_models import build_models

ROOT=Path(__file__).resolve().parents[2]
OUT=ROOT/'docs/report/processes';OUT.mkdir(parents=True,exist_ok=True)
DOT=Path('C:/Program Files (x86)/Graphviz/bin/dot.exe')
NS='http://www.w3.org/2000/svg'; ET.register_namespace('',NS)
INK='#253126';LINE='#57674f';GREEN='#dce8c7'
FONT=ImageFont.truetype('C:/Windows/Fonts/arial.ttf',80)

def letter(index):
    result=''
    while True:
        result=string.ascii_lowercase[index%26]+result
        index=index//26-1
        if index<0:return result

def graph_analysis(p):
    keys=list(p.nodes); outgoing={key:[] for key in keys}; incoming={key:[] for key in keys}
    for i,e in enumerate(p.edges):
        assert e['a'] in p.nodes and e['b'] in p.nodes
        e['code']=letter(i); outgoing[e['a']].append((e['b'],i));incoming[e['b']].append(e['a'])
    def reach(start,links):
        found={start}; pending=[start]
        while pending:
            for nextkey in links[pending.pop()]:
                if nextkey not in found:found.add(nextkey);pending.append(nextkey)
        return found
    assert reach('start',{k:[b for b,_ in edges] for k,edges in outgoing.items()})==set(keys), 'Unreachable node: '+p.title
    assert reach('end',incoming)==set(keys), 'Node cannot exit: '+p.title
    assert not incoming['start'] and not outgoing['end']
    for key,node in p.nodes.items():
        degree=len(outgoing[key])
        if node['kind']=='decision':
            assert degree==2, (p.title,key,degree)
            assert {e['label'] for e in p.edges if e['a']==key}=={'Ya','Tidak'}, (p.title,key,'decision labels')
        else:assert degree<2, (p.title,key,'unmodelled branch')
    n=len(keys);e=len(p.edges);v=e-n+2;predicates=sum(max(0,len(edges)-1) for edges in outgoing.values())
    assert v==predicates+1
    # A GF(2) edge-vector basis of entry-to-exit walks, including loop paths.
    basis={};paths=[];queue=deque([(['start'],0,Counter())]);visited=0
    while queue and len(paths)<v:
        nodes,vector,counts=queue.popleft();current=nodes[-1];visited+=1
        if visited>300000:raise AssertionError('Path search too large: '+p.title)
        if current=='end':
            reduced=vector
            while reduced:
                pivot=reduced.bit_length()-1
                if pivot in basis:reduced^=basis[pivot]
                else:
                    basis[pivot]=reduced
                    paths.append([p.nodes[key]['number'] for key in nodes]);break
            continue
        if len(nodes)>n*3:continue
        for target,index in outgoing[current]:
            if counts[index]>=2:continue
            nextcounts=counts.copy();nextcounts[index]+=1
            queue.append((nodes+[target],vector^(1<<index),nextcounts))
    assert len(paths)==v, (p.title,'basis paths',len(paths),v)
    matrix=[['' for _ in keys] for _ in keys]
    for edge in p.edges:matrix[p.nodes[edge['a']]['number']-1][p.nodes[edge['b']]['number']-1]=edge['code']
    assert sum(bool(cell) for row in matrix for cell in row)==e
    return {'N':n,'E':e,'P':predicates,'V':v,'paths':paths,'matrix':matrix,'outdegree':[len(outgoing[k]) for k in keys]}

def source(p,flowgraph=False):
    opts='rankdir=TB,splines=ortho,outputorder=edgesfirst,bgcolor="white",pad="0.16",nodesep="0.28",ranksep="'+('0.28' if flowgraph else '0.19')+'",forcelabels=true'
    lines=['digraph G { graph ['+opts+'];', 'node [fontname="Arial",fontsize=12,color="'+LINE+'",fontcolor="'+INK+'",penwidth=1.15,style=filled,fillcolor="#f0f5e9",margin="0.14,0.10"];', 'edge [fontname="Arial",fontsize=10,color="'+LINE+'",fontcolor="'+INK+'",arrowsize=0.65,penwidth=1.05];']
    for key,node in p.nodes.items():
        if flowgraph:
            label=str(node['number']);shape='circle';extra='fixedsize=true,width=0.45,height=0.45,fontsize=18';fill=GREEN if node['kind']=='decision' else '#ffffff'
        else:
            wrapped=[]
            for line in node['label'].split('\n'):wrapped.extend(textwrap.wrap(line,width=25,break_long_words=False,break_on_hyphens=False))
            wrapped[0]=str(node['number'])+'. '+wrapped[0];label='\n'.join(wrapped)
            longest=max(FONT.getlength(line)/80*12 for line in wrapped);lines_count=len(wrapped)
            shape={'terminal':'oval','decision':'diamond','io':'polygon','database':'cylinder'}.get(node['kind'],'box')
            if node['kind']=='decision':
                height=max(48,lines_count*14.4+40)
                extremity=(lines_count-1)*7.2+5.8
                width=longest/(1-extremity/(height/2))+16
            elif node['kind']=='io':width=(longest+24)/.90;height=max(30,lines_count*14.4+10)
            elif node['kind']=='terminal':width=longest+40;height=28
            else:width=longest+22;height=max(30,lines_count*14.4+10)
            extra=f'fixedsize=true,width={width/72:.4f},height={height/72:.4f}'
            if node['kind']=='io':extra+=',sides=4,skew=0.20'
            fill=GREEN if node['kind'] in ('decision','terminal') else '#f0f5e9'
        lines.append(f'{key} [label={json.dumps(label,ensure_ascii=False)},shape={shape},fillcolor="{fill}"'+(','+extra if extra else '')+'];')
    lines.append('{rank=sink;end;}')
    for e in p.edges:
        label=e['code'] if flowgraph else e['label']
        lines.append(f'{e["a"]}->{e["b"]} [id="e{e["code"]}",xlabel={json.dumps(label)},fontsize={12 if flowgraph else 10},weight=2];')
    lines.append('}');return '\n'.join(lines)

def bbox_intersection(a,b,pad=0):
    return min(a[2],b[2])-max(a[0],b[0])>pad and min(a[3],b[3])-max(a[1],b[1])>pad

def label_hits_node(bounds,node):
    # Test the actual convex outline, including diamond/parallelogram corners.
    rectangle=[(bounds[0],bounds[1]),(bounds[2],bounds[1]),(bounds[2],bounds[3]),(bounds[0],bounds[3])]
    shapes=[]
    for draw in node.get('_draw_',[]):
        if draw['op'].lower()=='p':shapes.append(draw['points'])
        elif draw['op'].lower()=='e':
            cx,cy,rx,ry=draw['rect'];shapes.append([(cx+rx*math.cos(i*math.pi/16),cy+ry*math.sin(i*math.pi/16)) for i in range(32)])
    for polygon in shapes:
        separated=False
        for points in [rectangle,polygon]:
            for a,b in zip(points,points[1:]+points[:1]):
                axis=(b[1]-a[1],a[0]-b[0]);r=[x*axis[0]+y*axis[1] for x,y in rectangle];p=[x*axis[0]+y*axis[1] for x,y in polygon]
                if min(max(r),max(p))-max(min(r),min(p))<=0:separated=True;break
            if separated:break
        if not separated:return True
    return False

def orthogonal_svg(path,layout):
    """Graphviz draws orthogonal paths as cubic segments; make straight L segments explicit."""
    tree=ET.parse(path);root=tree.getroot();straight_segments=0
    for group in root.iter('{'+NS+'}g'):
        if group.attrib.get('class')!='edge':continue
        for element in group.findall('{'+NS+'}path'):
            raw=element.attrib['d'];commands=re.findall(r'([A-Za-z])([^A-Za-z]*)',raw)
            vertices=[];current=None
            for command,data in commands:
                values=[float(n) for n in re.findall(r'-?\d+(?:\.\d+)?',data)]
                assert len(values)%2==0
                pts=list(zip(values[::2],values[1::2]))
                if command=='M':vertices.append(pts[0]);current=pts[0]
                elif command=='C':
                    assert len(pts)%3==0
                    for i in range(0,len(pts),3):
                        controls=[current]+pts[i:i+3]
                        assert max(x for x,y in controls)-min(x for x,y in controls)<.05 or max(y for x,y in controls)-min(y for x,y in controls)<.05, ('Curved connector',path)
                        vertices.append(pts[i+2]);current=pts[i+2]
                elif command=='L':vertices.extend(pts);current=pts[-1]
                else:raise AssertionError(('Unexpected edge path',command))
            element.attrib['d']='M'+(' L'.join(f'{x:g},{y:g}' for x,y in vertices))
            element.attrib['stroke-linejoin']='miter';straight_segments+=len(vertices)-1
            # A narrow white underlay distinguishes line crossings from joins.
            underlay=copy.deepcopy(element);underlay.set('stroke','white');underlay.set('stroke-width','4')
            group.insert(list(group).index(element),underlay)
    # An opaque white backing keeps edge labels legible without changing geometry.
    for group in root.iter('{'+NS+'}g'):
        if group.attrib.get('class')!='edge':continue
        for label in group.findall('{'+NS+'}text'):
            label.attrib.update({'paint-order':'stroke','stroke':'white','stroke-width':'3','stroke-linejoin':'round'})
    tree.write(path,encoding='utf-8',xml_declaration=True)
    return straight_segments

def layout_audit(data,flowgraph):
    nodes={n['_gvid']:n for n in data['objects'] if 'pos' in n}
    boxes={}
    for key,n in nodes.items():
        x,y=map(float,n['pos'].split(','));w=float(n['width'])*72;h=float(n['height'])*72
        boxes[key]=(x-w/2,y-h/2,x+w/2,y+h/2)
    issues=[]
    for i,a in enumerate(boxes):
        for b in list(boxes)[i+1:]:
            if bbox_intersection(boxes[a],boxes[b],.25):issues.append('nodes overlap')
    labels=[]
    for edge in data.get('edges',[]):
        for draw in edge.get('_draw_',[]):
            if draw['op']!='b':continue
            points=draw['points']
            for a,b in zip(points,points[1:]):
                if abs(a[0]-b[0])>.05 and abs(a[1]-b[1])>.05:issues.append('nonorthogonal connector')
                for node,box in boxes.items():
                    if node in (edge['tail'],edge['head']):continue
                    l,t,r,bot=box
                    if abs(a[0]-b[0])<.05:hit=l+.4<a[0]<r-.4 and min(max(a[1],b[1]),bot)-max(min(a[1],b[1]),t)>.4
                    else:hit=t+.4<a[1]<bot-.4 and min(max(a[0],b[0]),r)-max(min(a[0],b[0]),l)>.4
                    if hit:issues.append('connector through unrelated node')
        if edge.get('xlabel'):
            if not edge.get('xlp'):issues.append('missing edge label');continue
            x,y=map(float,edge['xlp'].split(','));size=float(edge.get('fontsize',10))
            width=FONT.getlength(edge['xlabel'])/80*size
            bounds=(x-width/2,y-size*.62,x+width/2,y+size*.62)
            if any(label_hits_node(bounds,n) for n in nodes.values()):issues.append('edge label overlaps node')
            if any(bbox_intersection(bounds,b,.4) for b in labels):issues.append('edge labels overlap')
            labels.append(bounds)
    return sorted(set(issues))

def repair_label_positions(path,data):
    """Keep Graphviz's routing, placing short edge labels in nearby free space."""
    boxes=[]
    for node in data['objects']:
        if 'pos' not in node:continue
        x,y=map(float,node['pos'].split(','));w=float(node['width'])*72;h=float(node['height'])*72
        boxes.append((x-w/2-1,y-h/2-1,x+w/2+1,y+h/2+1))
    tree=ET.parse(path);root=tree.getroot();groups={g.attrib.get('id'):g for g in root.iter('{'+NS+'}g')}
    segments=[];edge_segments={}
    for edge in data.get('edges',[]):
        own=[]
        for draw in edge.get('_draw_',[]):
            if draw['op']=='b':own.extend((a,b) for a,b in zip(draw['points'],draw['points'][1:]) if a!=b)
        segments.extend(own);edge_segments[edge['id']]=own
    def distance(point,lines):
        x,y=point
        return min((math.hypot(x-max(min(a[0],z[0]),min(x,max(a[0],z[0]))),y-max(min(a[1],z[1]),min(y,max(a[1],z[1])))) for a,z in lines),default=10000)
    def crosses_line(bounds):
        l,t,r,b=bounds
        for a,z in segments:
            if abs(a[0]-z[0])<.05:
                if l-.5<a[0]<r+.5 and min(max(a[1],z[1]),b)-max(min(a[1],z[1]),t)>0:return True
            elif t-.5<a[1]<b+.5 and min(max(a[0],z[0]),r)-max(min(a[0],z[0]),l)>0:return True
        return False
    bb=list(map(float,data['bb'].split(',')));placed=[]
    margin=20 if bb[2]-bb[0]<100 else 5
    if margin==20 and root.get('data-label-gutter')!='20':
        vx,vy,vw,vh=map(float,root.attrib['viewBox'].split())
        root.set('viewBox',f'{vx-20:g} {vy:g} {vw+40:g} {vh:g}')
        root.set('width',f'{vw+40:g}pt');root.set('data-label-gutter','20')
    shifts=sorted([(dx,dy) for dx in [0,-5,5,-10,10,-16,16,-24,24,-32,32,-48,48,-64,64,-80,80] for dy in [0,-5,5,-10,10,-16,16,-24,24,-32,32,-48,48,-64,64]],key=lambda p:p[0]**2+p[1]**2)
    for edge in data.get('edges',[]):
        if not edge.get('xlabel'):continue
        x,y=map(float,edge.setdefault('original_xlp',edge['xlp']).split(','));size=float(edge.get('fontsize',10));width=FONT.getlength(edge['xlabel'])/80*size
        own=edge_segments[edge['id']];others=[segment for other in data.get('edges',[]) if other['id']!=edge['id'] for segment in edge_segments[other['id']]]
        candidates=[(x+dx,y+dy) for dx,dy in shifts]
        for a,z in own:
            for fraction in [.5,.25,.75,.125,.875]:
                ax=a[0]+(z[0]-a[0])*fraction;ay=a[1]+(z[1]-a[1])*fraction
                for gap in [0,3,6]:
                    offset=(width/2+4+gap) if abs(a[0]-z[0])<.05 else (size*.8+3+gap)
                    for side in [-1,1]:candidates.append((ax+side*offset,ay) if abs(a[0]-z[0])<.05 else (ax,ay+side*offset))
        ranked=[]
        for cx,cy in candidates:
            near=distance((cx,cy),own);other=distance((cx,cy),others)
            score=max(0,near-other+.75)*1000+near*5+math.hypot(cx-x,cy-y)*.1
            ranked.append((score,cx,cy,near,other))
        selected=None
        for score,cx,cy,near,other in sorted(ranked):
            b=(cx-width/2-3,cy-size*.8-2,cx+width/2+3,cy+size*.8+2)
            if b[0]<bb[0]-margin or b[1]<bb[1]-5 or b[2]>bb[2]+margin or b[3]>bb[3]+5:continue
            if any(label_hits_node(b,node) for node in data['objects'] if 'pos' in node):continue
            if any(bbox_intersection(b,other,.1) for other in placed):continue
            if crosses_line(b):continue
            # A branch letter must be closer to its own connector than another branch.
            selected=(cx,cy,b,near,other);break
        if selected is None:raise AssertionError(('No clear label position',path,edge['xlabel']))
        cx,cy,b,near,other=selected;placed.append(b);edge['xlp']=f'{cx},{cy}'
        edge['label_distance']=round(near,3);edge['other_distance']=round(other,3)
        group=groups[edge['id']]
        for label in group.findall('{'+NS+'}text'):
            label.set('x',f'{cx:g}');label.set('y',f'{-cy+size*.3:g}')
    tree.write(path,encoding='utf-8',xml_declaration=True)

def render_dot(p,stem,flowgraph=False):
    text=source(p,flowgraph);dot=OUT/(stem+'.dot');dot.write_text(text,encoding='utf-8')
    cache=OUT/(stem+'.layout.json');signature=hashlib.sha256(('labels-v3'+text).encode()).hexdigest();svg=OUT/(stem+'.svg')
    saved=json.loads(cache.read_text(encoding='utf-8')) if cache.exists() else {}
    if saved.get('signature')==signature and svg.exists():
        data=saved['data'];segments=saved['segments'];repair_label_positions(svg,data)
        cache.write_text(json.dumps({'signature':signature,'data':data,'segments':segments}),encoding='utf-8')
    else:
        configs=[[],['-Gnodesep=0.35','-Granksep=0.25','-Gnewrank=true'],['-Gnodesep=0.45','-Granksep=0.30','-Gnewrank=true'],['-Gnodesep=0.6','-Granksep=0.4','-Gordering=out']]
        raw=OUT/(stem+'.raw.json')
        for flags in configs:
            result=subprocess.run([str(DOT),*flags,'-Tjson','-o',str(raw),'-Tsvg','-o',str(svg),str(dot)],capture_output=True,timeout=30)
            if result.returncode==0:break
        else:raise RuntimeError('Graphviz could not route '+stem)
        data=json.loads(raw.read_text(encoding='utf-8'))
        segments=orthogonal_svg(svg,data);repair_label_positions(svg,data)
        cache.write_text(json.dumps({'signature':signature,'data':data,'segments':segments}),encoding='utf-8')
    if flowgraph:
        for spacing in [.42,.55,.75,1.0]:
            if not any(e.get('label_distance',0)>e.get('other_distance',10000)+.01 for e in data.get('edges',[])):break
            raw=OUT/(stem+'.raw.json')
            subprocess.run([str(DOT),f'-Gnodesep={spacing}',f'-Granksep={spacing}','-Tjson','-o',str(raw),'-Tsvg','-o',str(svg),str(dot)],capture_output=True,check=True,timeout=30)
            data=json.loads(raw.read_text(encoding='utf-8'))
            segments=orthogonal_svg(svg,data);repair_label_positions(svg,data)
        cache.write_text(json.dumps({'signature':signature,'data':data,'segments':segments}),encoding='utf-8')
    issues=layout_audit(data,flowgraph)
    if flowgraph and any(e.get('label_distance',0)>e.get('other_distance',10000)+.01 for e in data.get('edges',[])):issues.append('ambiguous branch letter')
    return {'file':stem,'segments':segments,'issues':issues,'viewBox':ET.parse(svg).getroot().attrib['viewBox']}

def text(x,y,value,size=23,bold=False,anchor='middle'):
    return f'<text x="{x}" y="{y}" font-family="Arial, sans-serif" font-size="{size}" font-weight="{700 if bold else 400}" fill="{INK}" text-anchor="{anchor}">{escape(str(value))}</text>'

def matrix_svg(a,stem):
    n=a['N'];cell=44;left=66;top=44;width=left+(n+1)*cell+2;height=(n+1)*cell+2
    svg=[f'<svg xmlns="{NS}" width="{width}" height="{height}" viewBox="0 0 {width} {height}"><rect width="100%" height="100%" fill="white"/>']
    for row in range(n+1):
        for col in range(n+2):
            x=0 if col==0 else left+(col-1)*cell;y=row*cell;w=left if col==0 else cell
            fill=GREEN if row==0 or col==0 or col==n+1 else ('#f7f9f4' if row%2==0 else '#ffffff')
            svg.append(f'<rect x="{x}" y="{y}" width="{w}" height="{cell}" fill="{fill}" stroke="#b9c2b3" stroke-width="0.8"/>')
            value=('' if col==0 else ('P' if col==n+1 else col)) if row==0 else (row if col==0 else (max(0,a['outdegree'][row-1]-1) if col==n+1 else a['matrix'][row-1][col-1]))
            svg.append(text(x+w/2,y+cell/2+7,value,21 if n>16 else 23,row==0 or col==0))
    svg.append('</svg>');path=OUT/(stem+'.svg');path.write_text(''.join(svg),encoding='utf-8')
    return path

def embedded(path,x,y,w,h):
    root=ET.parse(path).getroot();root.attrib.update({'x':str(x),'y':str(y),'width':str(w),'height':str(h),'preserveAspectRatio':'xMidYMid meet'})
    return ET.tostring(root,encoding='unicode')

def analysis_sheet(index,title,graph,matrix,stem):
    width=1800;height=950
    svg=[f'<svg xmlns="{NS}" width="{width}" height="{height}" viewBox="0 0 {width} {height}"><rect width="100%" height="100%" fill="white"/>']
    svg.append(embedded(graph,10,10,800,850));svg.append(embedded(matrix,870,35,920,810))
    # Caption text is deliberately short enough to remain readable at print size.
    svg.append(text(410,912,f'Gambar {index}.2 Flowgraph {title.lower()}',22))
    svg.append(text(1330,912,f'Gambar {index}.3 Matriks flowgraph',22))
    svg.append('</svg>');(OUT/(stem+'.svg')).write_text(''.join(svg),encoding='utf-8')

def main():
    models=build_models();records=[]
    php='C:/laragon/bin/php/php-8.5.8-Win32-vs17-x64/php.exe'
    route_data=json.loads(subprocess.run([php,'-r','$r=require "app/routes.php"; echo json_encode($r);'],cwd=ROOT,capture_output=True,check=True).stdout)
    covered={r for p in models for r in p.routes}
    assert covered==set(route_data),('Unmapped routes',set(route_data)-covered,covered-set(route_data))
    for i,p in enumerate(models,1):
        analysis=graph_analysis(p);stem=f'{i:02d}';chart=render_dot(p,stem+'_flowchart');graph=render_dot(p,stem+'_flowgraph',True)
        matrix=matrix_svg(analysis,stem+'_matrix')
        analysis_sheet(i,p.title,OUT/(stem+'_flowgraph.svg'),matrix,stem+'_analysis')
        for source_name in p.sources:
            cls,method=source_name.split('::');folder='Models' if cls=='Shop' else 'Controllers'
            source_file=ROOT/f'app/{folder}/{cls}.php'
            assert re.search(r'function\s+'+re.escape(method)+r'\s*\(',source_file.read_text(encoding='utf-8')),source_name
        record={'number':i,'title':p.title,'routes':p.routes,'sources':p.sources,'explanation':p.explanation,'nodes':p.nodes,'edges':p.edges,'analysis':analysis,'chart':chart,'graph':graph,'analysis_file':stem+'_analysis'}
        records.append(record)
        print(f'{i:02d} {p.title}: N={analysis["N"]} E={analysis["E"]} V={analysis["V"]} '+('OK' if not chart['issues']+graph['issues'] else str(chart['issues']+graph['issues'])))
    manifest={'process_count':len(models),'route_count':len(route_data),'handler_count':len({r[1]+'::'+r[2] for r in route_data.values()}),'models':records,'scope':'Functional abstractions; shared framework guards and SQL exceptions are not expanded line by line.'}
    (OUT/'manifest.json').write_text(json.dumps(manifest,indent=2,ensure_ascii=False),encoding='utf-8')
    assert not any(r['chart']['issues']+r['graph']['issues'] for r in records),'Layout audit failed'

if __name__=='__main__':main()
