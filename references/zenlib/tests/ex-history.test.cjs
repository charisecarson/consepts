const vm=require('node:vm'),fs=require('node:fs'),assert=require('node:assert/strict');
class El {
 constructor(){this.children=[];this.listeners={};this.hidden=false;this.disabled=false;this.checked=false;this.textContent='';}
 addEventListener(type,fn){this.listeners[type]=fn;}
 replaceChildren(){this.children=[];}
 appendChild(el){this.children.push(el);return el;}
 fire(type){return this.listeners[type]?.({target:this});}
}
function setup(linkedOpts={}){
 const nodes=Object.fromEntries(['status','list','more','selected','selection','refresh'].map(k=>[k,new El()]));
 const panel=new El();panel.querySelector=s=>nodes[s.match(/data-history-([^\]]+)/)[1]];
 const root=new El();root.querySelector=()=>panel;root.dispatchEvent=e=>{events.push(e);};
 const pending=new Map(),rows=new Map(),calls=[],events=[],listeners={};
 const fixture={user:42,offline:false,drop:false,quota:false,selected:false};
 let count=0;
 const indexedDB={open(){const request={result:{transaction(){const tx={objectStore(){return new Proxy({}, {get(_,method){return value=>{const result={};setTimeout(()=>{if(fixture.quota){tx.error=Error('quota');tx.onerror?.();return;}if(method==='put')pending.set(value.key,structuredClone(value));if(method==='delete')pending.delete(value);if(method==='getAll')result.result=Array.from(pending.values()).map(value=>structuredClone(value));tx.oncomplete?.();},0);return result;};}});}};return tx;}}};setTimeout(()=>request.onsuccess(),0);return request;}};
 const fetch=async(url,options)=>{
  const p=options.body,a=p.get('action');calls.push({action:a,user:fixture.user,sid:p.get('sid'),practice:p.get('practice'),id:p.get('id')});
  if(fixture.offline)throw Error('offline');
  let data;
  if(a==='exw_history_bootstrap')data={auth:!!fixture.user,user:fixture.user,nonce:'fresh',practice:214,selected:fixture.selected};
  else if(a==='exw_history_read'){if(linkedOpts.hold)await new Promise(resolve=>{fixture.release=resolve;});if(linkedOpts.fail)return {ok:false,json:async()=>({success:false,data:{code:'session'}})};data={id:+p.get('id'),sid:'linked',date:'Saved',data:payload};}
  else if(a==='exw_history_list')data={items:[],more:false,total:rows.size};
  else if(a==='exw_history_save'){
   const key=fixture.user+':'+p.get('sid');if(!rows.has(key))rows.set(key,++count);
   if(fixture.drop){fixture.drop=false;throw Error('lost response');}data={id:rows.get(key)};
  }else if(a==='exw_history_select'){fixture.selected=p.get('selected')==='1';data={selected:fixture.selected};}
  else throw Error(a);
  return {ok:true,json:async()=>({success:true,data})};
 };
 const context={EXW:{},URLSearchParams,Promise,Uint8Array,Object,String,Error,console,fetch,indexedDB,crypto:require('node:crypto').webcrypto,navigator:{onLine:true},CustomEvent:class{constructor(type,options){this.type=type;this.detail=options.detail;}}};
 context.window={location:{search:linkedOpts.link?'?ex_session='+linkedOpts.link:''},EXW_HISTORY:{ajax:'fixture',practice:214,login:'#login'},indexedDB,addEventListener:(type,fn)=>{listeners[type]=fn;}};
 context.document={createElement:()=>new El(),createTextNode:text=>({textContent:text})};
 const timers=new Set();context.setTimeout=(fn,delay)=>{const timer=setTimeout(fn,delay);timers.add(timer);return timer;};context.clearTimeout=t=>{timers.delete(t);clearTimeout(t);};
 vm.createContext(context);vm.runInContext(fs.readFileSync(require('node:path').join(__dirname, '../inc/ex-widgets/history.js'),'utf8'),context);
 const api=context.EXW.history(root);
 return {api,fixture,pending,rows,calls,events,listeners,nodes,context,close(){for(const t of timers)clearTimeout(t);}};
}
const wait=()=>new Promise(r=>setTimeout(r,35));
const payload={schema:1,widget:'body-map',mode:'free',started:1700000000,ended:1700000010,state:{head:'heavy'}};
(async()=>{
 let t=setup();await wait();const sid=t.context.EXW.sessionId();assert.match(sid,/^[a-f0-9-]{36}$/);
 await t.api.save(payload,sid);await wait();assert.equal(t.rows.size,1);assert.equal(t.pending.size,0);assert.equal(t.events.filter(e=>e.type==='exw:history-saved').length,1);console.log('PASS online save and queue cleanup');
 t.fixture.drop=true;const retryId=t.context.EXW.sessionId();await t.api.save(payload,retryId);await wait();assert.equal(t.pending.size,1);assert.equal(t.rows.size,2);t.listeners.online();await wait();assert.equal(t.pending.size,0);assert.equal(t.rows.size,2);assert.equal(t.calls.filter(c=>c.action==='exw_history_save'&&c.sid===retryId).length,2);console.log('PASS lost response retries the same session ID');
 t.fixture.offline=true;const offlineId=t.context.EXW.sessionId();const saved=await t.api.save(payload,offlineId);assert.equal(saved.durable,true);await wait();assert.equal(t.pending.size,1);t.fixture.offline=false;t.listeners.online();await wait();assert.equal(t.pending.size,0);assert.equal(t.rows.size,3);console.log('PASS offline queue and reconnection');
 t.nodes.selected.checked=true;t.nodes.selected.fire('change');await wait();assert.equal(t.fixture.selected,true);assert.equal(t.rows.size,3);t.nodes.selected.checked=false;t.nodes.selected.fire('change');await wait();assert.equal(t.fixture.selected,false);assert.equal(t.rows.size,3);console.log('PASS summary selection preserves history');
 t.fixture.offline=true;await t.api.save(payload,t.context.EXW.sessionId());await wait();const before=t.calls.filter(c=>c.action==='exw_history_save').length;t.fixture.offline=false;t.fixture.user=43;t.listeners.online();await wait();assert.equal(t.calls.filter(c=>c.action==='exw_history_save').length,before);assert.equal(t.pending.size,1);assert.equal(t.nodes.selection.hidden,true);console.log('PASS account switch never sends the previous account queue');t.close();
 t=setup();await wait();t.fixture.quota=true;const nonDurable=await t.api.save(payload,t.context.EXW.sessionId());assert.equal(nonDurable.durable,false);await wait();assert.equal(t.rows.size,1);console.log('PASS storage failure still sends the in-memory record');t.close();
 t=setup({link:87});await wait();assert.equal(t.calls.filter(c=>c.action==='exw_history_read').length,1);assert.equal(t.events.find(e=>e.type==='exw:history-open').detail.id,87);console.log('PASS specific result deep link opens after widget initialization');t.close();
 t=setup({link:87,fail:true});await wait();assert.equal(t.events.filter(e=>e.type==='exw:history-open').length,0);assert.match(t.nodes.status.textContent,/недоступно/);console.log('PASS unavailable specific result shows a message');t.close();
 t=setup({link:87,hold:true});await wait();t.fixture.user=43;t.listeners.online();await wait();t.fixture.release();await wait();assert.equal(t.events.filter(e=>e.type==='exw:history-open').length,0);console.log('PASS account switch blocks delayed specific result');t.close();
 t=setup();t.fixture.user=0;await wait();await assert.rejects(t.api.save(payload,t.context.EXW.sessionId()),/auth/);assert.equal(t.pending.size,0);assert.equal(t.rows.size,0);console.log('PASS guest history is not saved');t.close();
})().catch(error=>{console.error(error);process.exit(1);});

