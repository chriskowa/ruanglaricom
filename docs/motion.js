// Canvas athlete in side view. Coordinates use a 320 × 250 stage.
// Angles are relative to the downward axis. The feet remain anchored.
const drills = [
 ['Air Squat','Strength','Paha & pinggul','#d5ff58','Tekuk lutut dan pinggul. Turunkan tubuh dengan telapak kaki tetap menapak, lalu berdiri kembali.'],
 ['Glute Bridge','Strength','Gluteus','#b2cef3','Dari posisi telentang dengan lutut ditekuk, angkat pinggul sejajar dengan bahu dan lutut. Turunkan dengan terkendali.'],
 ['Calf Raise','Strength','Betis','#ffc49c','Angkat kedua tumit, lalu turunkan perlahan. Gunakan penyangga bila diperlukan.'],
 ['Knee March','Mobilitas','Pinggul','#c9decc','Berdiri tegak dan angkat lutut secara bergantian. Jaga tubuh tetap stabil.'],
 ['Hip Hinge','Mobilitas','Pinggul & paha','#ebc5dc','Lunakkan lutut dan dorong pinggul ke belakang. Tubuh condong dari panggul, lalu kembali tegak.'],
 ['Push-up','Strength','Dada & lengan','#f9dc84','Pertahankan tubuh dalam satu garis. Tekuk siku untuk menurunkan tubuh, lalu dorong lantai.']
]
const runStyles=[
 ['Pemanasan',.49,.10,'#ffe19d'],['High Knees',1.42,.06,'#b3d8ff'],
 ['Easy Run',.64,.15,'#d5ff58'],['Lari cepat',1.18,.34,'#ff996e'],['Recovery',.32,.04,'#c9decc']
]
for(const [name,,,color] of runStyles) drills.push([name,'Lari','Demo fase',color,'Ilustrasi ritme '+name.toLowerCase()+'. Kecepatan animasi tidak menunjukkan pace aktual.'])
function drawAthlete(canvas,id,phase){
 const ctx=canvas.getContext('2d'), pi=Math.PI
 const sin=Math.sin,cos=Math.cos,t=(1-cos(phase*2*pi))/2
 const step=([x,y],a,r)=>[x+sin(a)*r,y+cos(a)*r]
 const offset=([x,y],dx,dy)=>[x+dx,y+dy]
 const mix=(a,b,f)=>a.map((v,i)=>v+(b[i]-v)*f)
 function joint(a,b,r,l,side=1){
   const dx=b[0]-a[0],dy=b[1]-a[1],d=Math.hypot(dx,dy)
   const h=(r*r-l*l+d*d)/(2*d),w=Math.sqrt(Math.max(0,r*r-h*h))*side
   return [a[0]+(h*dx-w*dy)/d,a[1]+(h*dy+w*dx)/d]
 }
 ctx.setTransform(canvas.width/320,0,0,canvas.height/250,0,0)
 ctx.fillStyle=drills[id][3];ctx.fillRect(0,0,320,250)
 function oval(p,w,h,c,a=0){
   ctx.fillStyle=c;ctx.beginPath();ctx.ellipse(...p,w,h,a,0,pi*2);ctx.fill()
 }
 function shape(c,pts){
   ctx.fillStyle=c;ctx.beginPath();pts.forEach(p=>ctx.lineTo(...p));ctx.closePath();ctx.fill()
 }
 function limb(a,b,r,s,color){
   const ang=Math.atan2(b[1]-a[1],b[0]-a[0])
   const edge=(p,n)=>offset(p,-sin(ang)*n,cos(ang)*n)
   shape(color,[edge(a,r),edge(a,-r),edge(b,-s),edge(b,s)])
   oval(a,r,r,color);oval(b,s,s,color)
 }
 const ink='#152222',black='#0d1719',skin='#b76944',shade='#82432e',sand='#d88c5e',shoe='#fffff4'
 let ankle=[159,219],knee,hip,shoulder,elbow,wrist,heel=0,lean=0
 if(id===2){heel=.65*t;ankle=[180-21*cos(heel)+10*sin(heel),229-21*sin(heel)-10*cos(heel)]}
 knee=step(ankle,pi-(id===0?.46*t:id===4?.16*t:0),53)
 hip=step(knee,pi+(id===0?1.43*t:id===4?.66*t:0),55)
 lean=id===0?.60*t:id===4?1.05*t:0
 shoulder=step(hip,pi-lean,65)
 elbow=step(shoulder,id===0?1.46:id===3?.33:.10,34)
 wrist=step(elbow,id===0?1.65:id===3?1.75:.32,33)
 if(id===1){
   ankle=[91,219]; shoulder=[224,215]
   hip=step(shoulder,pi*1.5-.04-.55*t,65)
   knee=joint(hip,ankle,55,53,1)
   elbow=offset(shoulder,-32,7);wrist=offset(elbow,-32,0)
 }else if(id===5){
   heel=1.25;ankle=[66,206]
   shoulder=step(ankle,1.86-.27*t,173)
   hip=mix(ankle,shoulder,108/173);knee=mix(ankle,hip,53/108)
   wrist=[235,223];elbow=joint(shoulder,wrist,35,34,1)
 }
 const run=runStyles[id-6]
 if(run){
   hip=[153,121-7*sin(2*pi*phase)**2]
   shoulder=step(hip,pi-run[2],65)
 }
 const dir=Math.atan2(shoulder[1]-hip[1],shoulder[0]-hip[0])+pi/2
 const rot=(p,a,fn)=>{ctx.save();ctx.translate(...p);ctx.rotate(a);fn();ctx.restore()}
 oval([158,231],id===1||id===5?132:83,6,'#1622191c')
 function leg(back){
   const shift=back?-6:3
   let a=offset(ankle,shift,0),k=offset(knee,shift,0),h=offset(hip,shift,0)
   if(run){
     const angle=phase*2*pi+(back?pi:0),lift=sin(angle),pull=Math.max(0,cos(angle))
     k=step(h,.18+lift*run[1]*.84,55)
     a=step(k,-.24+lift*.51-pull*run[1],53)
     if(a[1]>219){a[1]=219;k=joint(h,a,55,53,-1)}
     heel=Math.max(0,pull*.95-lift*.35)
   }
   if(id===3){
     const lift=Math.max(0,(back?-1:1)*sin(phase*2*pi))
     k=step(h,lift*1.47,55);a=step(k,-.15*lift,53)
   }
   const c=back?shade:skin
   limb(h,k,13,7,c);limb(k,a,7,4,c)
   limb(mix(k,a,.25),mix(k,a,.53),8,5,c)
   limb(h,mix(h,k,.54),15,12,back?black:ink)
   limb(mix(k,a,.67),a,5,4,back?'#c4c8bf':shoe)
   rot(a,id===1?0:heel,()=>{
     if(id===1)ctx.scale(-1,1)
     shape(ink,[[-6,-2],[3,0],[10,4],[21,6],[23,10],[-7,10]])
     limb([-6,10],[21,10],1.7,1.7,shoe)
     limb([2,5],[9,3],1,1,'#d5ff58')
   })
 }
 function arm(back){
   let e=elbow,w=wrist
   if(run){
     const swing=(back?1:-1)*sin(phase*2*pi)*(.34+run[1]*.48)
     e=step(shoulder,swing-.32,34);w=step(e,swing+1.42,33)
   }
   if(id===3&&back){e=step(shoulder,-.63,34);w=step(e,.58,33)}
   let c=back?shade:skin
   limb(shoulder,e,7,5,c);limb(e,w,5,3.4,c)
   if(id===5)limb(offset(w,-2,3),offset(w,14,5),4,2.5,c)
   else limb(w,step(w,Math.atan2(w[0]-e[0],w[1]-e[1]),9),4.4,3.5,c)
 }
 leg(true);arm(true);leg(false)
 rot(hip,dir,()=>{
   limb([0,-4],[1,-31],15,12,ink)
   limb([1,-31],[1,-59],12,16,ink)
   limb([1,-60],[0,-81],7,6,shade)
   shape(black,[[-15,-63],[-9,-29],[-13,1],[-4,-9],[-2,-58]])
   shape('#d5ff58',[[-12,-46],[12,-59],[15,-53],[-11,-40]])
   limb([-11,-10],[12,-10],1,1,'#475650')
   rot([1,-87],id===1?.52:id===5?.1:0,()=>{
     oval([0,0],11,14,skin);shape(skin,[[5,-7],[14,3],[11,4],[9,12],[1,12]])
     oval([-2,-6],12,10,black);oval([-8,0],5,8,black)
     oval([-1,2],2.6,3,sand);oval([9,0],1,1,ink)
     limb([-12,-6],[11,-8],1.7,1.7,'#d5ff58')
   })
 })
 arm(false)
}
let clock=0
function animate(){
 let last=0
 function frame(now){
   if(now-last>=42){
     const delta=Math.min(80,now-last);last=now
     for(const cv of document.querySelectorAll('canvas[data-move]')){
       const s=states[+cv.dataset.panel]
       if(!cv.getClientRects().length||s.paused)continue
       s.phase=(s.phase+delta*s.speed/([1350,850,1070,720,1650][+cv.dataset.move-6]||3000))%1
       drawAthlete(cv,+cv.dataset.move,s.phase)
     }
   }
   clock=requestAnimationFrame(frame)
 }
 if(!clock)clock=requestAnimationFrame(frame)
}
function downloadLoop(button,id){
 if(!window.gifshot){button.textContent='GIF tidak tersedia';return}
 const c=document.createElement('canvas');c.width=448;c.height=350
 const images=[]
 for(let frame=0;frame<36;frame++){drawAthlete(c,id,frame/36);images.push(c.toDataURL())}
 button.disabled=true;button.textContent='Menyiapkan GIF…'
 gifshot.createGIF({images,gifWidth:c.width,gifHeight:c.height,interval:[.04,.025,.03,.02,.05][id-6]||.08,numWorkers:1,sampleInterval:12},result=>{
   button.disabled=false;button.textContent=result.error?'Coba lagi':'Buat GIF ↓'
   if(!result.error){
     const popup=document.createElement('dialog')
     const name=drills[id][0]
     popup.innerHTML='<div class="row"><h2>'+name+'</h2><form method="dialog"><button class="chip">Tutup</button></form></div><img alt="GIF '+name+'"><a class="cta">Simpan GIF</a>'
     popup.querySelector('img').src=result.image
     const link=popup.querySelector('a')
     link.download=name.replaceAll(' ','-')+'.gif';link.href=result.image
     popup.onclose=()=>popup.remove()
     document.body.append(popup);popup.showModal()
   }
 })
}
