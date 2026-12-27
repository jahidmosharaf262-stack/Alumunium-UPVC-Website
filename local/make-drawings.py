"""Makes the neutral placeholder drawings in app/views/drawings. Colours come from CSS classes, so they follow the site colours."""
import os
OUT = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'app', 'views', 'drawings')
def r(c, x, y, w, h, rx=0): return f'<rect class="{c}" x="{x}" y="{y}" width="{w}" height="{h}"' + (f' rx="{rx}"' if rx else '') + '/>'
def p(c, pts): return f'<path class="{c}" d="{pts}"/>'
def ci(c, x, y, rad): return f'<circle class="{c}" cx="{x}" cy="{y}" r="{rad}"/>'
def room(fy=236): return r('dw',0,0,400,300)+r('df',0,fy,400,300-fy)+r('dk',0,fy-6,400,6)
def glare(x,y,w,h): return p('dl', f'M{x+w*.18} {y}h{w*.2}L{x+w*.1} {y+h*.75}v-{h*.38}z')+p('dl', f'M{x+w*.62} {y}h{w*.1}L{x+w*.2} {y+h}h-{w*.1}z')
def view(x,y,w,h):
    """What is seen through glass: sky, a far skyline and water."""
    s=r('ds',x,y,w,h); b=y+h*.72
    for i,(a,hh,ww) in enumerate([(.06,.2,.09),(.17,.34,.07),(.27,.16,.1),(.42,.42,.06),(.5,.24,.1),(.64,.3,.07),(.74,.14,.12),(.88,.26,.07)]):
        s+=r('dc',round(x+a*w,1),round(b-hh*h,1),round(ww*w,1),round(hh*h,1))
    return s+r('dt',x,round(b,1),w,round(y+h-b,1))
def pane(x,y,w,h,t=6,c='dm',v=True):
    return r(c,x,y,w,h)+(view(x+t,y+t,w-2*t,h-2*t) if v else '')+r('dg',x+t,y+t,w-2*t,h-2*t)+glare(x+t,y+t,w-2*t,h-2*t)
def plant(x,y): return p('dp',f'M{x} {y-26}c-22 -8 -24 -34 -20 -44c14 6 22 22 20 44zM{x} {y-26}c-2 -26 8 -46 20 -54c8 18 0 44 -20 54zM{x} {y-26}c10 -16 26 -18 34 -16c-4 14 -18 20 -34 16z')+p('dd',f'M{x-14} {y-28}h28l-4 28h-20z')
D={}
D['door']=room()+r('dd',84,30,232,206)+pane(92,38,112,198)+pane(196,38,112,198)+r('da',199,120,4,40,2)+r('dd',84,230,232,6)+plant(350,248)+p('dh','M92 236h216l40 64H52z')
D['window']=room(256)+r('dd',66,38,268,158)+pane(72,44,88,146)+pane(156,44,88,146)+pane(240,44,88,146)+r('da',234,108,4,26,2)+r('dk',56,196,288,10)+r('dp',96,226,208,44,8)+r('dd',84,214,28,60,8)+r('dd',288,214,28,60,8)+r('da',216,212,44,30,6)
D['upvc']=room(256)+r('dd',86,30,228,186)+r('dn',90,34,220,178)+pane(102,46,96,154,9,'dn')+view(204,46,94,154)+p('dn','M204 46L276 26v190L204 200z')+p('dg','M213 58L267 43v156L213 189z')+p('dl','M226 54l16 -4L218 150v-60z')+r('dd',197,112,5,28,2)+r('dk',76,214,248,10)+p('da','M22 92q18 26 0 52M36 80q28 38 0 76M52 68q36 50 0 100')
D['kitchen']=room(262)+''.join(r('dd',24+i*62,24,58,82)+r('dm',27+i*62,27,52,76)+r('dn',70+i*62,78,4,18,2) for i in (0,1,4,5))+p('dk','M168 62h64l16 44h-96z')+r('dk',180,24,40,40)+r('dt',24,112,368-14,52)+''.join(r('dl',24+i*59,112,1.5,52) for i in range(1,6))+r('dn',16,164,370,9)+r('dd',22,173,358,84)+''.join(r('dm',26+i*59.5,178,54,74)+r('dn',42+i*59.5,186,22,4,2) for i in range(6))+r('dd',150,158,100,6,2)+''.join(ci('da',164+i*24,182,0) for i in range(4))+p('dq','M306 164v-26q0 -12 12 -12t12 12v4')+r('da',58,140,20,24,3)+r('dp',84,132,14,32,3)
D['glass-partition']=room(240)+r('dp',60,176,120,8)+r('dd',70,184,6,54)+r('dd',164,184,6,54)+r('dd',98,148,46,28,3)+plant(330,238)+r('dk',150,60,100,2)+p('da','M186 62h28l10 18h-48z')+''.join(r('dg',20+i*122,24,116,220)+glare(20+i*122,24,116,220) for i in range(3))+r('dd',14,16,372,9)+r('dd',14,242,372,8)+''.join(r('dd',16+i*122,20,4,226) for i in range(4))+r('da',256,120,4,48,2)+p('dh','M20 250h366l14 50H0z')
D['aluminium-partition']=room(246)+''.join((pane(18+i*92,20,88,120,6)+r('dm',18+i*92,136,88,112)+r('dp',26+i*92,146,72,94)) for i in (0,1,3))+r('dd',198,16,96,234)+pane(204,22,84,132,7)+r('dm',204,150,84,96)+r('dp',212,158,68,80)+r('da',210,140,16,5,2)+r('dd',10,14,380,7)+p('dh','M10 250h380l10 50H0z')
D['gypsum']=room(250)+r('dw',0,0,400,250)+''.join(r('dm',190+i*46,18,9,232) for i in range(5))+r('dm',180,14,220,9)+r('dm',180,241,220,9)+r('dm',190,128,196,7)+r('dn',16,18,92,232)+r('dn',110,18,92,232)+''.join(ci('dk',x,y,1.8) for x in (24,100,118,194) for y in (32,76,120,164,208,240))+p('dp','M16 18h92v92q-40 26 -92 6z')+p('da','M112 92l34 -20 10 16 -34 20z')+r('dd',134,96,7,40,3)+r('dn',262,170,86,80)+r('dk',262,168,86,3)+r('da',330,214,34,36,3)+r('dd',326,210,42,6,2)
D['office']=room(240)+view(40,30,320,130)+''.join(r('dm',38+i*80,28,4,134) for i in range(5))+r('dk',119,0,2,48)+r('dk',279,0,2,48)+p('da','M104 48h32l8 14h-48zM264 48h32l8 14h-48z')+r('dd',92,186,216,9,3)+r('dd',192,195,16,42)+''.join(r('dp',x,172,30,44,6)+r('dk',x+13,216,4,22) for x in (56,132,238,314))+''.join(r('dg',14+i*94,16,90,232) for i in range(4))+''.join(r('dz',14+i*94,122,90,54) for i in range(4))+''.join(glare(14+i*94,16,90,232) for i in range(4))+''.join(r('dd',10+i*94,12,5,240) for i in range(5))+r('dd',10,10,381,7)+r('dd',10,246,381,6)+r('da',204,130,4,40,2)
D['shower']=r('dt',0,0,400,300)+''.join(r('dl',0,i*36,400,1.5) for i in range(1,8))+''.join(r('dl',i*44,0,1.5,252) for i in range(1,10))+r('df',0,250,400,50)+p('dq','M92 200V54q0 -14 14 -14h22')+r('dd',114,40,36,7,3)+''.join(p('dv',f'M{120+i*8} 54l-3 70') for i in range(4))+r('da',84,142,16,9,3)+r('dn',28,244,164,12,2)+r('dg',28,18,160,228)+glare(28,18,160,228)+r('dd',24,14,168,6)+r('dd',186,14,6,236)+r('dd',24,14,5,236)+r('da',176,122,4,46,2)+ci('dd',296,94,58)+ci('ds',296,94,53)+p('dl','M262 66l22 -20 44 86 -18 10zM306 42l10 4 26 52 -4 14z')+r('dn',232,180,130,12,3)+r('dm',240,192,114,58)+r('dk',296,196,2,50)+p('dq','M296 180v-14h14')+r('dp',246,164,12,16,3)
D['maintenance']=r('dw',0,0,400,300)+r('dn',26,22,348,196,4)+''.join(ci('df',46+i*22,42+j*22,2) for i in range(15) for j in range(8))+p('dm','M74 56a22 22 0 1 1 26 34v84a12 12 0 0 1 -24 0V90a22 22 0 0 1 -14 -24l14 10 12 -8z')+r('da',146,54,48,22,3)+r('dd',164,76,11,110,5)+r('dm',222,54,16,58,2)+r('da',222,112,16,66,7)+r('dd',266,54,80,30,6)+p('dq','M346 68h12v34h-52v18')+r('da',299,120,14,64,6)+r('dk',0,242,400,58)+r('dd',62,212,276,30,3)+r('dm',68,217,264,20,2)+r('ds',178,220,44,14,6)+r('dg',194,220,12,14)
for k,v in D.items():
    open(os.path.join(OUT,k+'.svg'),'w',encoding='utf8',newline='\n').write(f'<svg viewBox="0 0 400 300" preserveAspectRatio="xMidYMid slice" aria-hidden="true">{v}</svg>')

# Hero scenes, 1600 x 760
def hero(inner): return f'<svg viewBox="0 0 1600 760" preserveAspectRatio="xMidYMid slice" aria-hidden="true">{inner}</svg>'
sky='<defs><linearGradient id="hs" x1="0" y1="0" x2="0" y2="1"><stop offset="0" class="g1"/><stop offset=".62" class="g2"/><stop offset="1" class="g3"/></linearGradient><linearGradient id="hw" x1="0" y1="0" x2="0" y2="1"><stop offset="0" class="g3"/><stop offset="1" class="g1"/></linearGradient></defs>'
def tower(x,w,h,kind=0,c='h2',base=500):
    t=base-h
    if kind==1: return p(c,f'M{x} {base}C{x+w*.2} {base-h*.4} {x} {base-h*.7} {x+w*.5} {t}C{x+w} {base-h*.7} {x+w*.8} {base-h*.4} {x+w} {base}z')
    if kind==2: return p(c,f'M{x} {base}V{t+w*.5}a{w*.5} {w*.5} 0 0 1 {w} 0V{base}z')+r(c,x+w*.5-1.5,t-26,3,40)
    if kind==3: return p(c,f'M{x} {base}V{t+40}L{x+w} {t}V{base}z')
    return r(c,x,t,w,h)
far=''.join(tower(x,w,h,k,'h1') for x,w,h,k in [(560,46,150,0),(618,38,210,3),(668,54,120,0),(735,34,240,2),(780,60,160,0),(850,42,200,3),(905,50,130,0),(968,38,230,0),(1020,60,150,2),(1095,44,190,0),(1150,54,120,3),(1220,40,210,0),(1275,60,140,0),(1350,44,180,2),(1410,60,120,0),(1490,60,170,3)])
near=''.join(tower(x,w,h,k) for x,w,h,k in [(600,58,190,3),(690,64,270,1),(782,50,150,0),(846,60,310,2),(925,48,200,0),(990,72,240,3),(1082,54,340,1),(1160,60,180,0),(1236,66,280,2),(1322,52,170,3),(1392,70,250,0),(1490,60,200,1)])
lights=''.join(r('hl',x,y,4,6) for x,y in [(612,360),(630,392),(640,440),(716,300),(722,352),(712,420),(866,250),(880,290),(868,340),(884,402),(938,340),(950,380),(1006,330),(1030,300),(1040,380),(1104,240),(1110,300),(1102,366),(1112,430),(1178,360),(1196,410),(1256,280),(1276,330),(1262,390),(1336,380),(1410,290),(1430,330),(1444,400),(1418,440),(1516,350),(1520,410)])
frames=''.join(r('hf',x,40,16,640) for x in (330,640,950,1260,1570))+r('hf',330,26,1270,18)+r('hf',330,660,1270,24)+''.join(r('hb',x+16,44,3,616) for x in (330,640,950,1260))+r('hf',640,150,310,8)+r('hf',1260,150,310,8)
gl=''.join(p('hg',f'M{x} 44h{w}L{x-190+w} 660h-{w}z') for x,w in [(560,60),(660,16),(900,40),(1190,80),(1300,18),(1520,44)])
h1=sky+r('h0',0,0,1600,760)+f'<rect x="346" y="44" width="1254" height="456" fill="url(#hs)"/><rect x="346" y="500" width="1254" height="160" fill="url(#hw)"/>'+ci('hs',1210,430,46)+far+near+lights+''.join(r('hl',x,y,w,2) for x,y,w in [(690,524,60),(860,540,40),(1080,530,70),(1190,552,90),(1240,570,50),(1400,530,40),(980,566,50)])+gl+frames+r('ha',962,330,6,74)+p('hr','M330 684h1270v76H230z')+''.join(p('hg',f'M{x} 684h{120}l-{60} 76h-{150}z') for x in (460,800,1120,1440))
open(os.path.join(OUT,'hero-glass.svg'),'w',encoding='utf8',newline='\n').write(hero(h1))
up=''.join(r('hf',x,70,150,170)+r('hc',x+5,75,140,160)+r('hb',x+118,200,5,26) for x in (420,574,1010,1164,1318,1472))
base=''.join(r('hf',x,460,170,220)+r('hc',x+5,466,160,58)+r('hc',x+5,529,160,146)+r('hb',x+50,484,70,5)+r('hb',x+50,546,70,5) for x in range(400,1600,174))
h2=sky+r('h0',0,0,1600,760)+r('hr',340,0,1260,700)+r('hc',400,252,1200,192)+''.join(r('hb',400+i*100,252,1,192) for i in range(12))+r('hb',400,348,1200,1)+up+p('hf','M752 150h220l40 90H712z')+r('hf',812,40,100,112)+r('ha',712,238,300,4)+r('hb',384,442,1216,20)+base+p('ht','M1240 442v-70q0 -34 34 -34t34 34v12')+r('hf',760,434,200,8)+''.join(r('ha',x,240,120,3) for x in (435,589,1025,1179,1333,1487))+r('ha',470,392,34,50)+r('h2',514,372,22,70)+r('hl',544,404,26,38)+''.join(p('hg',f'M{x} 242h110l60 200h-230z') for x in (440,595,1030,1184,1338,1492))+r('h0',0,680,1600,80)+p('hg','M400 684h1200v76H340z')
open(os.path.join(OUT,'hero-kitchen.svg'),'w',encoding='utf8',newline='\n').write(hero(h2))
print(len(D)+2,'drawings')
