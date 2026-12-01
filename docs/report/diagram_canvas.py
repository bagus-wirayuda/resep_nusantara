"""Deterministic SVG diagrams with measured text and orthogonal routing checks."""
from pathlib import Path
from html import escape
import json, math
from PIL import ImageFont

ROOT=Path(__file__).resolve().parents[2]
FIG=ROOT/'docs/report/diagrams'
FIG.mkdir(exist_ok=True,parents=True)
INK='#25313d';LINE='#606c78'
COLORS={'entity':'#46515d','relation':'#75669b','attribute':'#1d567e',
        'process':'#174e7d','io':'#174e7d','decision':'#efab53','terminal':'#aa3744','external':'#f2f5f8','store':'#edf3f8','circle':'#edf3f8'}

def measure(s,size,bold=False):
    font=ImageFont.truetype('C:/Windows/Fonts/arial'+('bd' if bold else '')+'.ttf',round(size*4))
    return font.getlength(s)/4

class Diagram:
    def __init__(self,name,w,h):
        self.name=name;self.w=w;self.h=h;self.nodes={};self.edges=[];self.labels=[]
    def node(self,key,x,y,w,h,label,kind='entity',size=24,primary=False):
        self.nodes[key]={'id':key,'x':x,'y':y,'w':w,'h':h,'label':label,'kind':kind,'size':size,'primary':primary}
        return key
    def at(self,key,side,offset=0):
        n=self.nodes[key];x,y=n['x'],n['y'];w,h=n['w'],n['h']
        return {'l':(x-w/2,y+offset),'r':(x+w/2,y+offset),'t':(x+offset,y-h/2),'b':(x+offset,y+h/2)}[side]
    def edge(self,a,b,points=None,arrow=False,dashed=False):
        if points is None:
            p=self.nodes[a];q=self.nodes[b]
            if p['y']==q['y']:points=[self.at(a,'r' if p['x']<q['x'] else 'l'),self.at(b,'l' if p['x']<q['x'] else 'r')]
            elif p['x']==q['x']:points=[self.at(a,'b' if p['y']<q['y'] else 't'),self.at(b,'t' if p['y']<q['y'] else 'b')]
            else:raise ValueError('Explicit path required: '+a+' '+b)
        for p,q in zip(points,points[1:]):
            if p[0]!=q[0] and p[1]!=q[1]:raise ValueError('Nonorthogonal edge '+a+' '+b)
        self.edges.append({'a':a,'b':b,'points':points,'arrow':arrow,'dashed':dashed})
    def text(self,x,y,label,size=22,bold=False,color=INK,avoid=False):
        if avoid:
            width=max(measure(t,size,bold) for t in label.split('\n'))+12
            height=len(label.split('\n'))*size*1.2+4
            blocks=[self.bbox(n) for n in self.nodes.values()]
            for old in self.labels:blocks.append(self.textbox(old))
            for shift in [0,-24,24,-48,48,-72,72,-96,96,-120,120]:
                candidate=(x-width/2,y+shift-height/2,x+width/2,y+shift+height/2)
                if not any(self.overlap(candidate,b,4) for b in blocks):y+=shift;break
        self.labels.append({'x':x,'y':y,'label':label,'size':size,'bold':bold,'color':color})
    @staticmethod
    def overlap(a,b,pad=0):
        return min(a[2],b[2])-max(a[0],b[0])>-pad and min(a[3],b[3])-max(a[1],b[1])>-pad
    @staticmethod
    def textbox(label):
        width=max(measure(s,label['size'],label['bold']) for s in label['label'].split('\n'))
        height=len(label['label'].split('\n'))*label['size']*1.2
        return label['x']-width/2,label['y']-height/2,label['x']+width/2,label['y']+height/2
    def attr(self,entity,key,x,y,label,points=None,primary=False,w=190,h=58):
        self.node(key,x,y,w,h,label,'attribute',22,primary)
        self.edge(entity,key,points)
    def top_attrs(self,entity,items,y):
        n=self.nodes[entity];count=len(items)
        for i,(key,label,primary) in enumerate(items):
            x=n['x']+(i-(count-1)/2)*200
            self.node(key,x,y,184,58,label,'attribute',22,primary)
            port=n['x']+(i-(count-1)/2)*90
            top=n['y']-n['h']/2
            self.edge(entity,key,[(port,top),(port,top-28),(x,top-28),(x,y+29)])
    def bottom_attrs(self,entity,items,y):
        n=self.nodes[entity];count=len(items)
        for i,(key,label,primary) in enumerate(items):
            x=n['x']+(i-(count-1)/2)*200
            self.node(key,x,y,184,58,label,'attribute',22,primary)
            port=n['x']+(i-(count-1)/2)*90
            bottom=n['y']+n['h']/2
            self.edge(entity,key,[(port,bottom),(port,bottom+28),(x,bottom+28),(x,y-29)])
    def relation(self,key,x,y,label,a,b,path_a=None,path_b=None,card_a='1',card_b='0..N',cards=None,dashed=False):
        self.node(key,x,y,200,86,label,'relation',21)
        self.edge(a,key,path_a,dashed=dashed);self.edge(key,b,path_b,dashed=dashed)
        if cards:
            self.text(*cards[0],card_a,20,avoid=True);self.text(*cards[1],card_b,20,avoid=True)
    @staticmethod
    def bbox(n):return (n['x']-n['w']/2,n['y']-n['h']/2,n['x']+n['w']/2,n['y']+n['h']/2)
    def audit(self):
        problems=[];nodes=list(self.nodes.values())
        for i,n in enumerate(nodes):
            b=self.bbox(n)
            if b[0]<0 or b[1]<0 or b[2]>self.w or b[3]>self.h:problems.append('outside canvas '+n['id'])
            for m in nodes[i+1:]:
                c=self.bbox(m)
                if min(b[2],c[2])-max(b[0],c[0])>1 and min(b[3],c[3])-max(b[1],c[1])>1:problems.append('nodes overlap '+n['id']+' / '+m['id'])
        for edge in self.edges:
            for p,q in zip(edge['points'],edge['points'][1:]):
                for n in nodes:
                    if n['id'] in (edge['a'],edge['b']):continue
                    l,t,r,b=self.bbox(n)
                    if p[0]==q[0]:hit=l+1<p[0]<r-1 and min(max(p[1],q[1]),b)-max(min(p[1],q[1]),t)>1
                    else:hit=t+1<p[1]<b-1 and min(max(p[0],q[0]),r)-max(min(p[0],q[0]),l)>1
                    if hit:problems.append('edge through node '+edge['a']+' > '+edge['b']+' / '+n['id'])
        for n in nodes:
            longest=max(measure(line,n['size'],n['kind']=='entity') for line in n['label'].split('\n'))
            if longest>n['w']-14:problems.append('text too wide '+n['id'])
            lines=len(n['label'].split('\n'))
            if lines*n['size']*1.17>n['h']-8:problems.append('text too tall '+n['id'])
        for i,label in enumerate(self.labels):
            b=self.textbox(label)
            for n in nodes:
                if self.overlap(b,self.bbox(n),0):problems.append('label overlaps node '+label['label'].replace('\n',' ')+' / '+n['id'])
            for other in self.labels[i+1:]:
                if self.overlap(b,self.textbox(other),-1):problems.append('labels overlap '+label['label'].replace('\n',' ')+' / '+other['label'].replace('\n',' '))
        return sorted(set(problems))
    def save(self):
        problems=self.audit()
        svg=[f'<svg xmlns="http://www.w3.org/2000/svg" width="{self.w}" height="{self.h}" viewBox="0 0 {self.w} {self.h}"><rect width="100%" height="100%" fill="white"/><defs><marker id="arrow" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="9" markerHeight="9" orient="auto-start-reverse"><path d="M0 0L10 5L0 10Z" fill="{LINE}"/></marker></defs>']
        for edge in self.edges:
            coords=' '.join(f'{x:g},{y:g}' for x,y in edge['points'])
            opt=(' marker-end="url(#arrow)"' if edge['arrow'] else '')+(' stroke-dasharray="8 6"' if edge['dashed'] else '')
            svg.append(f'<polyline points="{coords}" fill="none" stroke="{LINE}" stroke-width="2.4" stroke-linejoin="miter"{opt}/>')
        for n in self.nodes.values():
            x,y,w,h=n['x'],n['y'],n['w'],n['h'];kind=n['kind'];fill=COLORS[kind];l,t,r,b=self.bbox(n)
            if kind in ('circle','attribute'):shape=f'<ellipse cx="{x}" cy="{y}" rx="{w/2}" ry="{h/2}"'
            elif kind in ('relation','decision'):shape=f'<polygon points="{l},{y} {x},{t} {r},{y} {x},{b}"'
            elif kind=='io':shape=f'<polygon points="{l+20},{t} {r},{t} {r-20},{b} {l},{b}"'
            else:shape=f'<rect x="{l}" y="{t}" width="{w}" height="{h}" rx="{h/2 if kind=="terminal" else 0}"'
            stroke=fill if kind in ('entity','relation','attribute','process','terminal') else LINE
            svg.append(shape+f' fill="{fill}" stroke="{stroke}" stroke-width="2"/>')
            if kind=='store':svg.append(f'<path d="M{l+22} {t}V{b}" stroke="{LINE}" stroke-width="2"/>')
            color='white' if kind in ('entity','relation','attribute','process','terminal','io') else INK
            svg.append(self.svg_text(x,y,n['label'],n['size'],kind=='entity',color,n['primary']))
        for label in self.labels:svg.append(self.svg_text(label['x'],label['y'],label['label'],label['size'],label['bold'],label['color']))
        svg.append('</svg>')
        (FIG/(self.name+'.svg')).write_text('\n'.join(svg),encoding='utf-8')
        return {'name':self.name,'width':self.w,'height':self.h,'nodes':len(self.nodes),'edges':len(self.edges),'orthogonal':True,'issues':problems}
    @staticmethod
    def svg_text(x,y,label,size,bold=False,color=INK,underline=False):
        out=[];lines=label.split('\n');height=size*1.2
        for i,line in enumerate(lines):
            baseline=y+(i-(len(lines)-1)/2)*height+size*.35
            opt=(' font-weight="700"' if bold else '')+(' text-decoration="underline"' if underline else '')
            out.append(f'<text x="{x}" y="{baseline:g}" text-anchor="middle" font-family="Arial, sans-serif" font-size="{size}" fill="{color}"{opt}>{escape(line)}</text>')
        return ''.join(out)
