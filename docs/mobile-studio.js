let targets,logs,strength,favorites
const units=['km','sesi','gerakan'], names=['Jarak lari','Sesi lari','Strength & mobilitas']
const colors=['#d5ff58','#ff8767','#a7c7e7']
const motionOff=()=>matchMedia('(prefers-reduced-motion: reduce)').matches
function newWeek(){
 deposits=[];runTimes={0:1560}
 targets=[10,2,3];logs={0:4};strength=new Set([1,2]);favorites=new Set([0])
 states.forEach(s=>Object.assign(s,{drill:0,group:'Semua',query:'',phase:.36,speed:1,paused:motionOff(),sets:0}))
 states[1].page='library';states[1].tab=2;states[1].history=[{page:'tab',i:0,dist:'10K',y:0}]
 states[2].page='move';states[2].tab=2;states[2].history=[{page:'tab',i:0,dist:'10K',y:0},{page:'library',i:0,dist:'10K',y:0}]
}
function values(){return [+Object.values(logs).reduce((a,b)=>a+b,0).toFixed(2),done.size,strength.size]}
function ratio(k){return Math.min(1,values()[k]/targets[k])}
const percent=k=>Math.floor(ratio(k)*100)
const fmt=x=>x.toLocaleString('id-ID')
function rings(){
 return '<svg class="rings" viewBox="0 0 150 150" aria-hidden="true">'+colors.map((c,k)=>{
 const base='<circle cx="75" cy="75" r="'+(67-k*17)+'" pathLength="100" fill="none" stroke="'+c+'" stroke-width="13"'
 return base+' opacity=".16"/>'+base+' stroke-linecap="round" transform="rotate(-90 75 75)" stroke-dasharray="'+ratio(k)*100+' 100"/>'
 }).join('')+'<path d="M58 76H67L73 61L79 89L85 73H93" stroke="white" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" fill="none"/></svg>'
}
function goals(detail=false){
 const data=values()
 return '<div class="goals">'+row('<h2>Target mingguan</h2>',circle(detail?'edit':'goals','arrow',detail?'Ubah target':'Lihat target'))+
 btn(detail?'edit':'goals',rings()+'<span class="legend">'+data.map((v,k)=>'<span><small><i style="background:'+colors[k]+'"></i>'+names[k]+'</small><b>'+fmt(v)+' <em>/ '+targets[k]+' '+units[k]+'</em> '+(ratio(k)===1?'✓':'')+'</b></span>').join('')+'</span>','ringRow')+'</div>'
}
function coverToday(){
 return '<div class="coverToday">'+row('<div class="brand"><i>'+icon('arrow')+'</i>ruanglari</div>','<div class="line"><small>Demo</small>'+circle('inbox','bell','Notifikasi',read?'':'dot')+'</div>','top')+
 '<div class="welcome">Pagi, Dimas!<br><small>RAB · 06 JAN 2027</small></div><div class="todayCaption"><small>'+ (done.has(2)?'✓ Sesi selesai':'● Hari ini · 06.00')+'</small>'+
 row('<h1>Tempo Run</h1>',circle('session:2',done.has(2)?'check':'arrow','Lihat sesi Tempo Run'))+
 '<div class="metrics"><b>6 <span>km</span></b><b>36 <span>menit</span></b><b>6:00 <span>/km</span></b></div></div></div>'
}
function studioLink(){
 return btn('library','<div><small>Strength & mobilitas</small><h2>Workout Library</h2></div>'+icon('arrow'),'portal')
}
function home(){
 return coverToday()+goals()+studioLink()+head('Jadwal minggu ini',btn('tab:2','Lihat semua ↗','link'))+week({session:2})+
 head('Race berikutnya',btn('tab:3','Tiket saya ↗','link'))+compact(races[[...tickets].sort((a,b)=>a.i-b.i)[0].i],'tab:3')+
 head('Pilihan untukmu',btn('tab:1','Semua ↗','link'))+race(races[0])
}
function cards(s){
 const list=drills.map(([name,type,area],i)=>{
 if(!(s.group==='Semua'||s.group===type||s.group==='Favorit'&&favorites.has(i))||!(name+' '+type+' '+area).toLowerCase().includes(s.query.trim().toLowerCase()))return ''
 return btn('move:'+i,'<div class="preview" style="--stage:'+drills[i][3]+'"><canvas width="480" height="375" data-still="'+i+'"></canvas><span class="play">▶</span>'+(strength.has(i)?'<small>✓ Selesai</small>':'')+'</div><h3>'+name+'</h3><p>'+area+'</p>','exercise')
 }).join('')
 return list||'<p>Tidak ada gerakan yang cocok. Coba kata lain atau pilih Semua.</p>'
}
function library(s){
 return '<h1 class="libraryTitle">Workout<br>Library<span>.</span></h1><p>11 gerakan untuk pelari · Tanpa alat</p><div class="search">'+icon('search')+'<input type="search" aria-label="Cari gerakan" placeholder="Cari gerakan atau otot" data-drill-search></div>'+
 '<div class="scroll types">'+['Semua','Lari','Strength','Mobilitas','Favorit'].map(n=>btn('group:'+n,n,'chip '+(s.group===n?'active':''))).join('')+'</div><div class="tiles">'+cards(s)+'</div>'
}
function movePage(s){
 const id=s.drill,[name,type,area,bg,cue]=drills[id]
 return '<div class="stage" style="background:'+bg+'"><canvas width="640" height="500" data-move="'+id+'" data-panel="'+states.indexOf(s)+'" aria-label="Animasi '+name+'"></canvas>'+
 row(btn('play',s.paused?'▶ Putar':'Ⅱ Jeda','chip'),btn('speed',s.speed===1?'1×':'0,5×','chip','Ubah kecepatan'),'controls')+'</div>'+
 row('<small>'+type+' · '+area+'</small>',btn('gif','Buat GIF ↓','link'),'heading')+'<h1>'+name+'</h1><p>'+cue+'</p>'+
 (id>=6?phaseLinks():'<div class="setbox">'+row('<b>Contoh · 2 set × 8 repetisi</b>','<small>'+s.sets+'/2 set</small>')+'<div class="progress"><div style="width:'+s.sets*50+'%"></div></div></div>')+'<p class="hint">Animasi ilustratif, belum ditinjau pelatih. Satu gerakan hanya dihitung sekali per minggu.</p>'
}
function overview(){
 return '<small class="label">4–10 Januari 2027</small>'+goals(true)+names.map((n,k)=>{
 const left=+(targets[k]-values()[k]).toFixed(2)
 return btn(k===2?'library':'tab:2',row('<h3>'+n+'</h3>','<b>'+percent(k)+'%</b>')+'<div class="progress"><div style="background:'+colors[k]+';width:'+percent(k)+'%"></div></div><p>'+(left>0?'Kurang '+fmt(left)+' '+units[k]+' ↗':'✓ Target tercapai')+'</p>','full split')
 }).join('')+head('Aktivitas tercatat')+[...done].map(d=>row(sessions[d],fmt(logs[d])+' km','split')).join('')+[...strength].map(d=>row(drills[d][0],icon('check'),'split')).join('')
}
function goalEditor(){
 return '<h1>Target pilihanmu</h1><p>4–10 Januari · Pilih target yang bisa kamu capai dengan jadwal demo ini.</p><div class="stack">'+names.map((label,k)=>'<label>'+label+' ('+units[k]+')<input name="goal'+k+'" type="number" value="'+targets[k]+'" required min="1" max="'+[100,4,6][k]+'" step="1"><p>1–'+[100,4,6][k]+' '+units[k]+'</p></label>').join('')+'</div><p>Jarak berasal dari catatan sesi selesai. Tiap sesi atau gerakan unik dihitung satu kali.</p>'
}
function celebrate(s){
 return '<div class="win"><small>RUANGLARI &nbsp; / &nbsp; 04–10 JAN</small>'+rings()+'<h1>'+(s.wins.length?'Target tercapai!':'Latihan selesai!')+'</h1><p>'+s.message+'</p>'+s.wins.map(k=>'<div class="badge" style="background:'+colors[k]+'">✓ '+names[k]+' · 100%</div>').join('')+'</div>'+goals()
}
function completed(s,before,message){
 s.wins=[0,1,2].filter(k=>before[k]<1&&ratio(k)===1)
 s.message=message
 s.page='win';s.history=[]
}
function paintCards(p){
 p.querySelectorAll('[data-still]').forEach(cv=>drawAthlete(cv,+cv.dataset.still,[.43,.5,.5,.25,.48,.47][+cv.dataset.still]??.21))
}
function paintStudio(p,s){
 paintCards(p)
 const cv=p.querySelector('[data-move]')
 if(cv)drawAthlete(cv,s.drill,s.phase)
 const search=p.querySelector('[data-drill-search]')
 if(search)search.value=s.query
}
let deposits,runTimes
function phaseLinks(){
 return '<div class="chips">'+runStyles.map(([label],i)=>btn('phase:'+(6+i),'▶ '+label,'chip')).join('')+'</div>'
}
function shortcuts(){
 return '<div class="row" style="margin:12px 0">'+btn('activity',icon('run')+' Activity','cta secondary')+btn('wallet',icon('ticket')+' Wallet','cta secondary')+'</div>'
}
function wallet(){
 const rupiah=n=>'Rp'+n.toLocaleString('id-ID')
 return '<div class="goals"><small>Saldo demo</small><h1 style="margin:18px 0">'+rupiah(75000+deposits.reduce((a,b)=>a+b,0))+'</h1>'+cta('deposit','Simulasi isi saldo')+'</div><p>Saldo contoh, terpisah dari poin dan checkout. Tidak ada transaksi nyata.</p>'+head('Mutasi saldo')+[...deposits,-25000,100000].map(x=>row(x>0?'Isi saldo':'Pembelian program','<b>'+(x>0?'+':'−')+rupiah(Math.abs(x))+'</b>','split')).join('')
}
function timeLabel(n){return Math.floor(n/60)+':'+String(n%60).padStart(2,'0')}
function activity(s){
 const d=s.log??0
 const map='<div style="position:relative;height:235px;overflow:hidden;border-radius:20px;background:#e1e7e2"><iframe title="Peta Malang" style="width:100%;height:100%;border:0;filter:grayscale(1);opacity:.68;pointer-events:none" tabindex="-1" src="https://www.openstreetmap.org/export/embed.html?bbox=112.610%2C-7.988%2C112.641%2C-7.965&amp;layer=mapnik"></iframe><svg style="position:absolute;inset:0;width:100%;height:90%" viewBox="0 0 330 210"><path d="M87 165L60 104L96 88L85 61L160 28L194 79L236 65L260 113L210 134L183 104L138 122L154 151L96 174" stroke="#ff5826" stroke-width="5" fill="none" stroke-linejoin="round"/><circle cx="87" cy="165" r="7" fill="#294d3b" stroke="white" stroke-width="3"/><circle cx="96" cy="174" r="6" fill="#101713" stroke="white" stroke-width="2"/></svg><a style="position:absolute;bottom:0;right:0;background:white;color:black;font-size:11px;padding:3px" href="https://www.openstreetmap.org/copyright" target="_blank">© OpenStreetMap contributors</a></div>'
 return '<small>0'+(d+4)+' Jan 2027 · Demo</small><h1>'+sessions[d]+'</h1><br>'+(d===0?map+'<p class="hint">Malang · Rute ilustrasi, tidak mengikuti GPS. Peta memerlukan internet.</p>':'<p>Catatan manual tanpa data GPS.</p>')+
 row(['Jarak','Pace /km','Durasi'].map((l,i)=>'<div><small>'+l+'</small><h2>'+[fmt(logs[d])+' km',timeLabel(Math.round(runTimes[d]/logs[d])),timeLabel(runTimes[d])][i]+'</h2></div>').join(''),'','split')+
 (d===0?head('Split per km')+[405,382,379,394].map((v,i)=>row(i+1,'<div style="width:65%"><div style="background:var(--orange);border-radius:6px;height:14px;width:'+((430-v)*1.8)+'%"></div></div>'+timeLabel(v),'split')).join(''):'')+
 head('Riwayat lari')+[...done].sort((a,b)=>b-a).map(j=>btn('log:'+j,row((4+j)+' Jan · '+sessions[j],fmt(logs[j])+' km ↗'),'full split')).join('')
}

