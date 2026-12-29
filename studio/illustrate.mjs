// Fixed rendering program. Scene data is JSON, never executable input.
import {createCanvas,loadImage,GlobalFonts} from '@napi-rs/canvas'
import {springPop,kf,seg,drawB2Stickman,createWarmPaperGrain,drawCheckmark,drawStar} from './vendor/motion.mjs'
import {readFileSync} from 'node:fs'
import {once} from 'node:events'
const {width:w,height:h,fps,frames,style,shot,label,image}=JSON.parse(readFileSync(0,'utf8'))
const paper=style==='B2', tall=h>w, S=Math.min(w/1000,h/660)
const ink=paper?'#322927':'#222326', accent=paper?'#a34e31':'#d14b37', blue='#1876ad'
const canvas=createCanvas(w,h), c=canvas.getContext('2d')
const plate=image?await loadImage(image):null, grain=paper?createWarmPaperGrain(w,h):null
const ease=springPop(.18,.5,0,-.065,.74)
function line(pts,color=ink,width=4){
 c.beginPath();for(const [x,y] of pts)c.lineTo(x,y)
 c.lineWidth=width;c.strokeStyle=color;c.stroke()
}
function oval(x,y,a,b,fill,stroke=null,lw=4){
 c.beginPath();c.ellipse(x,y,a,b,0,0,2*Math.PI);c.fillStyle=fill;c.fill()
 if(stroke){c.strokeStyle=stroke;c.lineWidth=lw;c.stroke()}
}
function box(x,y,a,b,r,fill,stroke=ink,lw=4){
 c.beginPath();c.roundRect(x,y,a,b,r);c.fillStyle=fill;c.fill()
 if(stroke){c.strokeStyle=stroke;c.lineWidth=lw;c.stroke()}
}
function words(s,x,y,size,color=ink,width=410){
 c.font='bold '+size+'px "Caveat","DejaVu Sans"';c.fillStyle=color;c.textAlign='center';c.textBaseline='middle';c.fillText(s,x,y,width)
}
function cup(x,y){
 oval(x+32,y-6,15,12,'#fff',ink); box(x-32,y-23,64,42,[4,4,22,22],'#fff')
 line([[x-44,y+23],[x+45,y+23]])
 for(let i=-1;i<=1;i++)line([[x+i*13,y-33],[x+i*13+4,y-42],[x+i*13,y-50]],accent,3)
}
function room(t){
 // Flat washes, a window with drifting clouds, tabletop and plant
 c.fillStyle='#fcf0d9';c.fillRect(-1700,-1900,3400,3800)
 oval(10,-25,545,303,'#f7e3bd')
 box(-462,-243,251,292,12,'#bdd7d5','#885e46',5)
 for(const [x,y] of [[-397,-129],[-300,-55]]){
   oval(x+4*t,y,43,12,'#fff6df');oval(x+4*t,y-9,18,16,'#fff6df')
 }
 oval(-271,-188,28,28,'#f7b649');line([[-337,-242],[-337,50]],'#885e46')
 box(-479,42,285,17,6,'#bd7a50')
 box(-520,179,1020,20,7,'#dfa468','#885e46',3)
 for(let i=-2;i<=2;i++){
   const x=405+i*21;line([[405,118],[x,25+Math.abs(i)*20]],'#4d724c',3)
   c.save();c.translate(x,25+Math.abs(i)*20);c.rotate(i*.52);oval(0,-9,12,30,'#7d9a62','#455338',2);c.restore()
 }
 box(367,112,76,66,[2,2,20,20],'#d47749',ink,3)
}
function actor(t,u){
 const happy=shot==='reply'||shot==='coffee', worried=['rewind','doubt'].includes(shot)
 const blink=(t+.4)%2.2<.12
 const shake=shot==='reply'&&t<1.15?Math.sin(40*t)*3:0
 c.save();c.translate(-220,175)
 if(paper)drawB2Stickman(c,{x:0,footY:0,scale:1.55,smile:happy,blink,frown:worried,
  tiltHead:worried?-.18:.07*Math.sin(t*2),rightElbow:[36,-121],rightHand:[62,-150],leftElbow:[-28,-115],leftHand:[-20,-90]})
 else {
  oval(0,2,89,8,'#eeeeeb')
  line([[-56,0],[-36,0],[0,-128],[34,0],[55,0]],ink,6)
  line([[0,-128],[0,-242],[56,-191],[98,-232+shake]],ink,6)
  line([[0,-242],[-45,-191],[-22,-144]],ink,6)
  c.save();c.translate(0,-300);c.rotate(worried?-.15:.07)
  oval(0,0,67,65,'white',ink,5)
  line([[-18,-65],[-27,-80],[-8,-68],[-4,-83]],ink,4)
  for(let x of [5,37])oval(x,-3,4,blink?1:7,ink)
  if(worried){line([[-5,-20],[12,-25]]);line([[30,-25],[47,-20]])}
  c.beginPath();c.moveTo(13,22);c.quadraticCurveTo(24,happy?39:worried?9:23,36,21);c.stroke()
  c.restore()
 }
 c.translate(104,-253+shake);c.rotate(.22)
 box(-17,-31,35,64,6,paper?'#2a6366':ink,ink,3);oval(-8,-22,3,3,'white')
 if(shot==='reply'&&t<1.3)for(let i=1;i<=3;i++)line([[21,-21+i*9],[37,-28+i*12]],accent,3)
 c.restore()
}
function prop(t,u){
 const p=key=>kf(t,ease.map(e=>[e.t,e[key]]))
 c.save();c.translate(137, -33);c.rotate(p('angle'));c.scale(p('scaleX'),p('scaleY'));c.globalAlpha=p('alpha')
 const bg=paper?'#fff6dd':'#fff'
 switch(shot){
 case 'coffee':case 'reply':{
   box(-177,-89,354,146,35,bg);line([[-117,57],[-152,89],[-146,57]])
   if(shot==='coffee')cup(0,-3)
   else{
    box(-91,-58,182,74,14,paper?'#8bbeba':'#f2f2ef')
    for(let i=-1;i<2;i++)box(i*50-17,-46,34,29,4,'#fff',ink,3)
    for(let i of [-55,55])oval(i,19,10,10,ink)
    for(let i=0;i<3;i++)line([[-105-i*14,-28+i*13],[-135-i*14,-28+i*13]],accent,3)
    if(u>.56){c.save();c.translate(140,69);c.scale(.75,.75);cup(0,0);c.restore()}
   }break}
 case 'read':case 'fact':{
   box(-147,-122,294,87,27,bg)
   line([[-114,-80],[7,-80]],'#a1a29d',7)
   for(let i of [0,1])drawCheckmark(c,41+i*28,-79,39,seg(t,.23+i*.25,.65+i*.25),blue)
   if(shot==='read'){
    oval(0,66,68,68,bg,ink);line([[0,25],[0,66],[37*Math.sin(6.28*u),66-37*Math.cos(6.28*u)]],ink,5)
    oval(0,66,5,5,accent)
   }else{
    words('?',10,66,118,'#888',140)
    line([[-52,121],[-52+116*seg(u,.48,.72),121-116*seg(u,.48,.72)]],accent,7)
   }break}
 case 'rewind':{
   oval(0,-13,142,122,bg,ink)
   for(let j=0;j<2;j++)oval(-160-j*28,80+j*18,11-j*4,11-j*4,bg,ink,3)
   c.save();c.translate(0,-23);c.rotate(-u*6.28);line([[0,-67],[0,0],[34,23]],ink,6);c.restore()
   for(let x of [-19,24]){c.beginPath();c.moveTo(x+18,48);c.lineTo(x-12,68);c.lineTo(x+18,88);c.fillStyle=accent;c.fill()}break}
 case 'doubt':{
   for(let i of [-1,1])oval(-143+i*16,92-i*16,8+i*3,8+i*3,bg,ink,3)
   oval(14,-18,153,126,bg,ink)
   words('?',14,-15+6*Math.sin(t*3),151,accent)
   for(let i=0;i<4;i++){let a=i*.38-.85;line([[14+170*Math.cos(a),-18+144*Math.sin(a)],[14+193*Math.cos(a),-18+164*Math.sin(a)]],ink,3)}break}
 }
 c.restore()
}
for(let f=0;f<frames;f++){
 const t=f/fps,u=f/frames;c.save();c.fillStyle=paper?'#fcf0d9':'#fff';c.fillRect(0,0,w,h)
 c.translate(w/2,h*(tall?.45:.435));c.scale(S,S);c.lineCap=c.lineJoin='round'
 if(plate){
   const s=Math.min(915/plate.width,(tall?905:430)/plate.height)*(1+.04*u)
   c.drawImage(plate,-s*plate.width/2,-s*plate.height/2,s*plate.width,s*plate.height)
 }else{
   if(paper)room(t)
   if(tall)c.scale(1.16,1.16)
   actor(t,u);prop(t,u)
 }
 if(label){
  const y=tall?-420:-244
  if(paper)box(-205,y-35,410,66,14,'#fff4d8',null)
  words(label,0,y,47,ink,500)
  line([[-78,y+28],[-78+156*seg(t,.25,.7),y+26]],accent,3)
 }
 c.restore()
 if(paper)c.drawImage(grain,0,0)
 if(!process.stdout.write(Buffer.from(canvas.data())))await once(process.stdout,'drain')
}
