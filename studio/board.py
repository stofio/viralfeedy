"""Original, single-pen scene paths on the upstream whiteboard runtime."""
import json, sys, math
from PIL import Image, ImageDraw, ImageFont
from vendor.b9_sketch_kit import SerialPen, draw_stroke, CANVAS_BG, INK, RED
from vendor.b9_check_stroke_schedule import check_schedule

def paths(shot):
    parts=[]
    def line(*pts,c=INK,w=4):
        parts.append((pts,c,w))
    def oval(x,y,a,b,c=INK):
        line(*[(x+a*math.cos(i*math.pi/25),y+b*math.sin(i*math.pi/25)) for i in range(51)],c=c)
    oval(-222,-90,63,61)
    line((-241,-149),(-255,-165),(-235,-154),(-233,-166))
    for x in [-218,-190]:
        line((x,-95),(x,-88),w=6)
    line((-216,-69),(-204,-63 if shot in ['coffee','reply'] else -75),(-191,-69))
    line((-222,-29),(-222,80),(-255,176),(-270,176))
    line((-222,80),(-189,176),(-172,176))
    line((-222,-21),(-259,27),(-234,54))
    line((-222,-19),(-173,26),(-133,-12))
    line((-145,-8),(-133,-65),(-105,-60),(-117,-2),(-145,-8))
    x=124
    if shot in ['coffee','reply']:
        line((-12,46),(-12,-105),(286,-105),(286,46),(62,46),(7,79),(22,46),(-12,46))
        if shot=='coffee':
            line((83,-58),(165,-58),(155,-3),(92,-3),(83,-58))
            line((165,-49),(185,-48),(188,-30),(160,-25))
            line((68,8),(181,8),c=RED)
            for k in [111,138]:line((k,-69),(k-3,-77),(k,-89),w=3)
        else:
            line((46,-70),(198,-70),(198,-8),(46,-8),(46,-70))
            for k in range(3):
                b=62+43*k
                line((b,-31),(b,-57),(b+26,-57),(b+26,-31),(b,-31))
            for d in [79,164]:oval(d,2,10,10)
            line((28,18),(220,18),c=RED)
    elif shot in ['read','fact']:
        line((-9,-154),(261,-154),(261,-63),(-9,-63),(-9,-154))
        line((15,-105),(104,-106))
        for i in [0,28]:line((138+i,-104),(156+i,-88),(191+i,-130),c='#1976ad',w=6)
        if shot=='read':
            oval(x,48,72,72)
            line((x,0),(x,48),(x+39,69),c=RED,w=5)
        else:
            line((85,119),(187,2),c=RED,w=6)
            line((88,4),(180,120),c=RED,w=6)
    else:
        for i in range(2):oval(-55+29*i,77-i*24,7+i*4,7+i*4)
        oval(x,-32,135,111)
        if shot=='rewind':
            for k in [72,140]:line((k+47,-71),(k,-32),(k+47,7),(k+47,-71),c=RED)
        else:
            line((92,-65),(96,-85),(110,-94),(137,-95),(154,-81),(154,-58),(126,-31),(126,-14),c=RED,w=6)
            line((126,5),(126,8),c=RED,w=8)
    return parts

def draw(job):
    w,h,fps,n=[job[k] for k in ('width','height','fps','frames')]
    tall=h>w
    s=min(w/880,h/590)
    strokes=[]
    pen=SerialPen(strokes,1,-.32)
    parts=paths(job['shot'])
    lengths=[sum(math.dist(a,b) for a,b in zip(p,p[1:]))+65 for p,_,_ in parts]
    duration=min(5,n/fps*.87)
    for i,((pts,c,width),length) in enumerate(zip(parts,lengths)):
        pen.add_path(str(i),pts,length*duration/sum(lengths),lift=.006,color=c,width=width,wobble=.44)
    if check_schedule(strokes)['status']!='pass':
        raise ValueError('Overlapping strokes')
    font=ImageFont.truetype('DejaVuSans-Bold.ttf',round(30*s))
    for frame in range(n):
        im=Image.new('RGB',(w,h),CANVAS_BG)
        d=ImageDraw.Draw(im)
        if job['label']:
            d.text((w/2,h*(.23 if tall else .105)),job['label'],anchor='mm',font=font,fill=INK)
        for stroke in strokes:
            tip=draw_stroke(d,stroke,frame/fps,offset=(w*.5,h*.435),ss=1,scale=s)
            if tip:
                a,b=tip
                d.line([(a,b),(a+18*s,b-26*s)],INK,width=max(2,round(6*s)))
                d.line([(a+18*s,b-26*s),(a+33*s,b-47*s)],RED,width=max(3,round(8*s)))
        sys.stdout.buffer.write(im.tobytes())

if __name__=='__main__':
    draw(json.load(sys.stdin))
