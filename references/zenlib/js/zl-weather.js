(function () {
'use strict';
const widget = document.querySelector('.zl-weather');
if (!widget) return;
const WX={
fog:{name:'Туман',desc:'Расфокус · спокойно',message:'Мысли и чувства<br>в дымке.<br>Можно не спешить.',sky:['#CFD9D3','#E4E9DF'],land:['#A4B8A6','#718C7E','#405F55','#24483F'],ink:'#263E34',caption:'#F4F5E8',kind:'forest'},
drizzle:{name:'Морось',desc:'Лёгкая апатия',message:'Немного пасмурно.<br>Сегодня можно<br>маленькими шагами.',sky:['#C0CDD2','#E0E4DF'],land:['#9AB0B0','#718C90','#536C71','#324E58'],ink:'#263E48',caption:'#EDF2EC',kind:'rain'},
storm:{name:'Шторм',desc:'Эмоциональная буря',message:'Внутри волнуется море.<br>Сейчас можно<br>найти свою опору.',sky:['#354D61','#7E959E'],land:['#4C6B7A','#304F62','#1E3C4F','#122F40'],ink:'#F3F0E5',caption:'#F3F0E5',kind:'sea'},
thunder:{name:'Гроза',desc:'Злость · раздражённость',message:'Воздух напряжён.<br>Нужны пространство<br>и немного времени.',sky:['#434158','#9796A5'],land:['#737A8C','#515A72','#333B53','#202F42'],ink:'#F9F1E7',caption:'#F9F1E7',kind:'rocks'},
calm:{name:'Штиль',desc:'Нормально · спокойно',message:'Ничего не болит?<br>Ты в ресурсе?<br>Цени это и используй время.',sky:['#CADBDD','#F4EBDD'],land:['#A2B4A8','#7D998E','#506E68','#294B4B'],ink:'#294340',caption:'#F9F3E7',kind:'lake'},
sun:{name:'Солнце',desc:'Спокойный позитив · энергия',message:'Светло и тепло.<br>Есть силы<br>для того, что нравится.',sky:['#EADBB7','#FAEED4'],land:['#BBC69A','#8BA580','#5E8265','#386352'],ink:'#374832',caption:'#FFF4DA',kind:'hills'},
heat:{name:'Зной',desc:'Перегрев · избыток энергии',message:'Слишком жарко.<br>Хочется прохлады<br>и немного тишины.',sky:['#F0D2A0','#F9E6BD'],land:['#CDA574','#B88753','#916542','#644D39'],ink:'#62462E',caption:'#FFF0D5',kind:'dunes'}
};

let selected = 'calm', previous = selected, blend = 1;
const hero = widget.querySelector('.note'), canvas = widget.querySelector('canvas'), ctx = canvas.getContext('2d');
const sceneA = document.createElement('canvas'), sceneB = document.createElement('canvas'), a = sceneA.getContext('2d'), b = sceneB.getContext('2d');
const buttons = Array.from(widget.querySelectorAll('[data-weather]'));
const order = ['fog', 'drizzle', 'storm', 'thunder', 'calm', 'sun', 'heat'];
const save = widget.querySelector('.note-save'), feedback = widget.querySelector('.weather-feedback'), history = widget.querySelector('.weather-history');
let W = 1, H = 1, dpr = 1, lastStamp = 0, clock = 0, visible = false, running = false, raf = 0;
let auth = false, nonce = '', saving = false, touched = false, pending = null;
const rand=(n)=>{const x=Math.sin(n*127.1+311.7)*43758.5453;return x-Math.floor(x)};
function poly(c,points,color){c.fillStyle=color;c.beginPath();points.forEach((p,i)=>i?c.lineTo(p[0]*W,p[1]*H):c.moveTo(p[0]*W,p[1]*H));c.closePath();c.fill()}
function hill(c,points,color){c.fillStyle=color;c.beginPath();c.moveTo(0,H);c.lineTo(points[0][0]*W,points[0][1]*H);for(let i=1;i<points.length;i+=3){const p=points[i],q=points[i+1],r=points[i+2];c.bezierCurveTo(p[0]*W,p[1]*H,q[0]*W,q[1]*H,r[0]*W,r[1]*H)}c.lineTo(W,H);c.closePath();c.fill()}
function clouds(c,t,dark){for(let i=0;i<4;i++){const x=((rand(i+2)+t*.006*(1+i*.3))%1.7-.35)*W,y=(.1+rand(i+12)*.3)*H;const g=c.createRadialGradient(x,y,0,x,y,W*.6);g.addColorStop(0,dark?'rgba(24,32,47,.15)':'rgba(255,255,250,.24)');g.addColorStop(1,'rgba(255,255,255,0)');c.fillStyle=g;c.fillRect(0,0,W,H)}}
function pine(c,x,y,h,color,seed){c.fillStyle=color;c.beginPath();c.moveTo(x,y-h);for(let j=1;j<=5;j++){const yy=y-h+j*h*.17,half=h*(.10+j*.025);c.lineTo(x+half,yy);c.lineTo(x+half*.40,yy-h*.03)}c.lineTo(x+h*.20,y-h*.07);c.lineTo(x+h*.025,y-h*.07);c.lineTo(x+h*.025,y);c.lineTo(x-h*.025,y);c.lineTo(x-h*.025,y-h*.07);c.lineTo(x-h*.20,y-h*.07);for(let j=5;j>=1;j--){const yy=y-h+j*h*.17,half=h*(.10+j*.025);c.lineTo(x-half*.40,yy-h*.03);c.lineTo(x-half,yy)}c.closePath();c.fill()}
function tree(c,x,y,h,color){c.strokeStyle=color;c.lineWidth=Math.max(1,h*.025);c.beginPath();c.moveTo(x,y);c.lineTo(x,y-h*.58);c.stroke();c.fillStyle=color;for(let j=0;j<4;j++){c.beginPath();c.ellipse(x+(rand(j+h)*.18-.09)*h,y-h*(.58+j*.075),h*(.15+rand(j+4)*.04),h*.16,0,0,Math.PI*2);c.fill()}}
function rain(c,t,strong){c.strokeStyle=strong?'rgba(223,235,240,.34)':'rgba(48,75,88,.54)';c.lineWidth=dpr*(strong?.8:1);c.lineCap='round';c.beginPath();for(let i=0;i<(strong?94:70);i++){const x=(rand(i+71)*1.2-.1)*W,y=((rand(i+19)+t*(strong?.38:.12))%1.15-.1)*H;const len=(strong?12:7)*dpr*(.6+rand(i+311));c.moveTo(x,y);c.lineTo(x+(strong?-len*.7:-len*.15),y+len)}c.stroke()}
function fog(c,t,intensity){for(let i=0;i<4;i++){const yy=(.48+i*.12+Math.sin(t*.2+i)*.018)*H;const g=c.createLinearGradient(0,yy-H*.075,0,yy+H*.075);g.addColorStop(0,'rgba(229,237,225,0)');g.addColorStop(.5,'rgba(229,237,225,'+(intensity*(.35+i*.08))+')');g.addColorStop(1,'rgba(229,237,225,0)');c.fillStyle=g;c.beginPath();c.moveTo(-W*.1,yy);c.bezierCurveTo(W*.25,yy-H*.04+Math.sin(t*.15+i)*H*.02,W*.6,yy+H*.04,W*1.1,yy);c.lineTo(W*1.1,yy+H*.09);c.lineTo(-W*.1,yy+H*.09);c.closePath();c.fill()}}
function bird(c,x,y,scale){c.strokeStyle='#536D69';c.lineWidth=dpr*.7;c.beginPath();c.moveTo(x-scale,y);c.quadraticCurveTo(x-scale*.4,y-scale*.2,x,y+scale*.18);c.quadraticCurveTo(x+scale*.4,y-scale*.2,x+scale,y);c.stroke()}
function draw(c,key,t){const s=WX[key];const g=c.createLinearGradient(0,0,0,H);g.addColorStop(0,s.sky[0]);g.addColorStop(1,s.sky[1]);c.fillStyle=g;c.fillRect(0,0,W,H);
if(['calm','sun','heat'].includes(key)){const sx=W*(key==='heat'?.78:.8),sy=H*.38;const glow=c.createRadialGradient(sx,sy,0,sx,sy,W*.46);glow.addColorStop(0,key==='heat'?'rgba(255,246,211,.72)':'rgba(255,250,225,.55)');glow.addColorStop(1,'rgba(255,250,225,0)');c.fillStyle=glow;c.fillRect(0,0,W,H);c.fillStyle=key==='heat'?'#FFF0CC':'#FFF7E2';c.beginPath();c.arc(sx,sy,W*(key==='heat'?.12:.095),0,Math.PI*2);c.fill()}
clouds(c,t,key==='storm'||key==='thunder');
if(s.kind==='forest'){
hill(c,[[0,.64],[.24,.52],[.50,.65],[.67,.59],[.83,.53],[.91,.61],[1,.55]],s.land[0]);
for(let level=0;level<3;level++){const base=.68+level*.12,color=s.land[level+1];hill(c,[[0,base],[.25,base-.025],[.48,base+.04],[.66,base],[.82,base-.03],[.92,base+.015],[1,base]],color);for(let i=0;i<22-level*4;i++){const x=(i/(21-level*4)+rand(i+level*20)*.04-.02)*W,h=(.055+rand(i+level*30+40)*(.06+level*.015))*H,y=(base+rand(i+31)*.035)*H;pine(c,x,y,h,color,i)}fog(c,t+level,.42-level*.04)}
pine(c,W*.05,H*.99,H*.42,s.land[3],1);pine(c,W*.95,H*.99,H*.50,s.land[3],2);fog(c,t,.18);
}else if(s.kind==='rain'){
hill(c,[[0,.63],[.2,.62],[.24,.50],[.44,.52],[.61,.54],[.85,.64],[1,.57]],s.land[0]);
hill(c,[[0,.71],[.23,.57],[.50,.65],[.69,.72],[.85,.73],[.97,.68],[1,.72]],s.land[1]);
hill(c,[[0,.79],[.23,.80],[.32,.68],[.55,.77],[.73,.83],[.86,.81],[1,.84]],s.land[2]);
tree(c,W*.77,H*.80,H*.09,s.land[2]);tree(c,W*.86,H*.80,H*.075,s.land[2]);
hill(c,[[0,.95],[.2,.89],[.50,.95],[.69,.92],[.85,.89],[.93,.92],[1,.88]],s.land[3]);rain(c,t,false);
}else if(s.kind==='sea'){
poly(c,[[0,.68],[.15,.61],[.25,.63],[.38,.55],[.48,.65],[.63,.64],[.74,.72],[1,.75],[1,1],[0,1]],s.land[0]);
for(let l=0;l<4;l++){const base=.74+l*.072;c.fillStyle=s.land[Math.min(l,3)];c.beginPath();c.moveTo(0,H);for(let i=0;i<=60;i++){const x=i/60,y=base+Math.sin(x*9+t*(.7+l*.13)+l)*(.027+l*.007)+Math.sin(x*17-t*.7)*.013;c.lineTo(x*W,y*H)}c.lineTo(W,H);c.fill();c.strokeStyle='rgba(199,219,219,'+(.14+l*.025)+')';c.lineWidth=dpr*.9;c.beginPath();for(let i=0;i<=60;i++){const x=i/60,y=base+.012+Math.sin(x*9+t*(.7+l*.13)+l)*(.027+l*.007)+Math.sin(x*17-t*.7)*.013;i?c.lineTo(x*W,y*H):c.moveTo(x*W,y*H)}c.stroke()}
rain(c,t,true);
}else if(s.kind==='rocks'){
poly(c,[[0,.72],[.18,.63],[.27,.67],[.42,.48],[.49,.54],[.55,.52],[.7,.67],[.85,.62],[1,.72],[1,1],[0,1]],s.land[0]);
poly(c,[[.42,.48],[.48,.61],[.39,.63],[.54,.76],[.7,.67],[.55,.52],[.49,.54]],s.land[1]);
poly(c,[[0,.86],[.13,.68],[.24,.74],[.31,.65],[.47,.86],[.7,.91],[1,.78],[1,1],[0,1]],s.land[2]);
poly(c,[[.13,.68],[.19,.81],[.16,.82],[.34,1],[0,1],[0,.86]],s.land[3]);
poly(c,[[.61,1],[.75,.88],[.88,.7],[.94,.76],[1,.72],[1,1]],s.land[3]);rain(c,t,false);
const phase=t%5.5;if(phase>2.3&&phase<3.4){const glow=Math.sin((phase-2.3)/1.1*Math.PI);c.fillStyle='rgba(246,239,255,'+(glow*.13)+')';c.fillRect(0,0,W,H);c.strokeStyle='rgba(242,237,255,'+(glow*.85)+')';c.lineWidth=dpr*1.6;c.lineJoin='round';c.beginPath();c.moveTo(W*.77,H*.16);c.lineTo(W*.71,H*.29);c.lineTo(W*.76,H*.28);c.lineTo(W*.68,H*.42);c.lineTo(W*.72,H*.40);c.lineTo(W*.64,H*.54);c.moveTo(W*.71,H*.29);c.lineTo(W*.65,H*.32);c.lineTo(W*.62,H*.40);c.stroke()}
}else if(s.kind==='lake'){
hill(c,[[0,.65],[.18,.59],[.31,.56],[.54,.63],[.75,.69],[.86,.58],[1,.60]],s.land[0]);
hill(c,[[0,.74],[.24,.67],[.45,.69],[.58,.72],[.77,.75],[.89,.65],[1,.67]],s.land[1]);
poly(c,[[0,.77],[1,.75],[1,1],[0,1]],s.land[2]);
for(let i=0;i<19;i++){const y=(.77+i*.013)*H,x=(rand(i+5)*1.3-.15)*W;const len=(.07+rand(i+15)*.23)*W;c.strokeStyle='rgba(221,228,206,'+(.07+rand(i+27)*.13)+')';c.lineWidth=dpr;c.beginPath();c.moveTo(x+Math.sin(t*.32+i)*W*.01,y);c.lineTo(x+len+Math.sin(t*.32+i)*W*.01,y);c.stroke()}
hill(c,[[0,.98],[.18,.83],[.34,.88],[.46,.98],[.66,1.02],[.88,.92],[1,.90]],s.land[3]);
tree(c,W*.17,H*.69,H*.075,s.land[1]);tree(c,W*.23,H*.70,H*.10,s.land[1]);bird(c,((t*.004+.35)%1.2)*W,H*.48+Math.sin(t*.18)*H*.009,W*.012);
}else if(s.kind==='hills'){
hill(c,[[0,.68],[.22,.55],[.40,.60],[.54,.66],[.73,.74],[.92,.54],[1,.61]],s.land[0]);
hill(c,[[0,.76],[.17,.77],[.36,.65],[.52,.73],[.74,.85],[.88,.70],[1,.75]],s.land[1]);
tree(c,W*.69,H*.77,H*.085,s.land[2]);tree(c,W*.77,H*.77,H*.11,s.land[2]);
hill(c,[[0,.93],[.17,.80],[.42,.81],[.57,.88],[.75,.95],[.89,.83],[1,.87]],s.land[2]);
hill(c,[[0,1],[.27,.95],[.47,.92],[.66,.98],[.81,1.03],[.92,.93],[1,.94]],s.land[3]);
for(let i=0;i<20;i++){const x=rand(i+20)*W,y=(.93+rand(i+32)*.07)*H;c.strokeStyle='rgba(206,218,170,.13)';c.lineWidth=dpr;c.beginPath();c.moveTo(x,y);c.quadraticCurveTo(x+Math.sin(t*.6+i)*W*.004,y-H*.025,x+Math.sin(t*.6+i)*W*.005,y-H*.04);c.stroke()}
bird(c,((t*.006+.27)%1.2)*W,H*.51,W*.01);
}else{
hill(c,[[0,.65],[.22,.61],[.42,.65],[.58,.63],[.75,.61],[.89,.66],[1,.64]],s.land[0]);
hill(c,[[0,.75],[.25,.78],[.43,.67],[.63,.72],[.78,.76],[.91,.73],[1,.72]],s.land[1]);
hill(c,[[0,.84],[.23,.77],[.44,.86],[.63,.84],[.80,.80],[.94,.85],[1,.85]],s.land[2]);
hill(c,[[0,.97],[.23,.92],[.42,.93],[.61,.95],[.78,.98],[.91,.94],[1,.95]],s.land[3]);
for(let i=0;i<4;i++){const y=(.50+i*.04)*H;c.strokeStyle='rgba(255,235,190,.15)';c.lineWidth=dpr*1.5;c.beginPath();for(let j=0;j<=40;j++){const x=j/40*W,yy=y+Math.sin(j*.4+t*.8+i)*H*.003;j?c.lineTo(x,yy):c.moveTo(x,yy)}c.stroke()}
}
c.globalAlpha=.027;c.fillStyle='#14222C';for(let i=0;i<750;i++)c.fillRect(rand(i+3000)*W,rand(i+4000)*H,dpr*.6,dpr*.6);c.globalAlpha=1;
const ground=c.createLinearGradient(0,H*.95,0,H);ground.addColorStop(0,s.land[3]+'00');ground.addColorStop(1,s.land[3]);c.fillStyle=ground;c.fillRect(0,H*.95,W,H*.05);
}
function resize(){if(!ctx||!a||!b)return;const r=canvas.getBoundingClientRect();if(!r.width||!r.height)return;dpr=Math.min(devicePixelRatio||1,1.75);W=Math.round(r.width*dpr);H=Math.round(r.height*dpr);[canvas,sceneA,sceneB].forEach(c=>{c.width=W;c.height=H});paint()}
function paint(){if(!ctx)return;if(blend<1){draw(a,previous,clock);draw(b,selected,clock);ctx.globalAlpha=1;ctx.drawImage(sceneA,0,0);ctx.globalAlpha=blend*blend*(3-2*blend);ctx.drawImage(sceneB,0,0);ctx.globalAlpha=1}else draw(ctx,selected,clock)}
function loop(stamp){const dt=lastStamp?Math.min((stamp-lastStamp)/1000,.05):.016;lastStamp=stamp;clock+=dt;blend=Math.min(1,blend+dt/1.05);paint();raf=requestAnimationFrame(loop)}
function runningState(){const should=visible&&!document.hidden;if(should&&!running){running=true;lastStamp=0;raf=requestAnimationFrame(loop)}else if(!should&&running){running=false;cancelAnimationFrame(raf)}}

function update(key) {
  const s = WX[key];
  widget.style.setProperty('--weather-ground', s.land[3]);
  widget.style.setProperty('--weather-ink', s.ink);
  widget.style.setProperty('--weather-caption-ink', s.caption);
  widget.querySelector('.weather-message').innerHTML = s.message;
  widget.querySelector('.weather-caption strong').textContent = s.name;
  widget.querySelector('.weather-caption small').textContent = s.desc;
  buttons.forEach(button => {
    const on = button.dataset.weather === key;
    button.setAttribute('aria-checked', String(on));
    button.tabIndex = on ? 0 : -1;
  });
  paint();
}
function select(key, fromUser) {
  if (!Object.prototype.hasOwnProperty.call(WX, key)) return;
  if (fromUser) { touched = true; feedback.textContent = ''; }
  if (selected === key) return;
  previous = selected; selected = key; blend = 0;
  update(key);
}
function renderHistory(entries) {
  history.replaceChildren();
  if (!entries.length) {
    const item = document.createElement('li');
    item.textContent = auth ? 'Сохранённых отметок пока нет.' : 'Войди, чтобы видеть историю погоды.';
    history.append(item);
    return;
  }
  entries.forEach(entry => {
    if (!Object.prototype.hasOwnProperty.call(WX, entry.weather)) return;
    const item = document.createElement('li'), label = document.createElement('span'), time = document.createElement('time');
    item.style.setProperty('--weather-entry', WX[entry.weather].land[2]);
    label.textContent = WX[entry.weather].name;
    time.textContent = entry.time;
    time.dateTime = entry.date;
    item.append(label, time);
    history.append(item);
  });
}
async function request(action, data) {
  const form = new FormData();
  form.append('action', action);
  Object.entries(data || {}).forEach(([key, value]) => form.append(key, value));
  const response = await fetch(ZL_WEATHER.ajax, { method: 'POST', body: form, credentials: 'same-origin', cache: 'no-store' });
  const result = await response.json();
  if (!response.ok || !result.success) throw new Error(result.data && result.data.code || 'request');
  return result.data;
}
buttons.forEach(button => {
  button.addEventListener('click', () => select(button.dataset.weather, true));
  button.addEventListener('keydown', e => {
    const i = order.indexOf(button.dataset.weather);
    let next;
    if (e.key === 'Home') next = 0;
    else if (e.key === 'End') next = order.length - 1;
    else if (['ArrowRight', 'ArrowDown'].includes(e.key)) next = (i + 1) % order.length;
    else if (['ArrowLeft', 'ArrowUp'].includes(e.key)) next = (i + order.length - 1) % order.length;
    else return;
    e.preventDefault();
    select(order[next], true);
    widget.querySelector('[data-weather="' + order[next] + '"]').focus();
  });
});
save.addEventListener('click', async () => {
  if (!auth || saving) return;
  const key = selected;
  if (!pending || pending.weather !== key) {
    const bytes = crypto.getRandomValues(new Uint8Array(16));
    bytes[6] = bytes[6] & 15 | 64;
    bytes[8] = bytes[8] & 63 | 128;
    const hex = Array.from(bytes, byte => byte.toString(16).padStart(2, '0')).join('');
    pending = { weather: key, sid: hex.slice(0, 8) + '-' + hex.slice(8, 12) + '-' + hex.slice(12, 16) + '-' + hex.slice(16, 20) + '-' + hex.slice(20) };
  }
  saving = true; save.disabled = true;
  feedback.textContent = 'Сохраняю…';
  try {
    const result = await request('zl_weather_save', { nonce: nonce, weather: key, sid: pending.sid });
    pending = null;
    renderHistory(result.history);
    feedback.textContent = 'Сохранено: ' + WX[key].name;
  } catch (e) {
    feedback.textContent = 'Не сохранилось. Проверь соединение и повтори сохранение.';
  } finally {
    saving = false; save.disabled = !auth;
  }
});
widget.querySelectorAll('.note-next').forEach(button => button.addEventListener('click', () => {
  const flipped = hero.classList.toggle('flipped'), front = widget.querySelector('.note-front'), back = widget.querySelector('.note-back');
  front.inert = flipped; back.inert = !flipped;
  front.setAttribute('aria-hidden', String(flipped)); back.setAttribute('aria-hidden', String(!flipped));
  (flipped ? back : front).querySelector('.note-next').focus({ preventScroll: true });
}));
if (ctx && a && b) {
  if (window.ResizeObserver) new ResizeObserver(resize).observe(hero);
  if (window.IntersectionObserver) new IntersectionObserver(([entry]) => { visible = entry.isIntersecting; runningState(); }).observe(hero);
  else { visible = true; runningState(); }
  window.addEventListener('resize', resize);
  document.addEventListener('visibilitychange', runningState);
}
request('zl_weather_bootstrap').then(result => {
  auth = result.auth; nonce = result.nonce;
  renderHistory(result.history || []);
  save.disabled = !auth;
  if (!touched && result.history.length) select(result.history[0].weather, false);
  if (!auth) feedback.textContent = 'Войди, чтобы сохранять погоду.';
}).catch(() => {
  feedback.textContent = 'История не загрузилась. Обнови страницу после восстановления соединения.';
});
update(selected); resize();
})();
