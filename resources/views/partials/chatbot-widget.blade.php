<style>
#sos-bot-launch{position:fixed;right:22px;bottom:22px;z-index:9998;border:0;border-radius:999px;background:#2e58a4;color:#fff;padding:14px 19px;font-weight:700;box-shadow:0 8px 28px #142b5033;cursor:pointer}
#sos-bot-panel{display:none;position:fixed;right:18px;bottom:82px;width:min(680px,calc(100vw - 24px));height:min(570px,calc(100vh - 112px));max-height:calc(100vh - 112px);z-index:9999;background:#fff;border:1px solid #dce4f2;border-radius:18px;box-shadow:0 14px 45px #142b5033;overflow:hidden;font-family:inherit;color:#24334d}
#sos-bot-panel.open{display:flex;flex-direction:column}#sos-bot-head{background:#2e58a4;color:#fff;padding:13px 16px;font-weight:700;display:flex;align-items:center;justify-content:space-between;gap:12px}
#sos-bot-head-actions{display:flex;gap:8px;align-items:center}#sos-bot-head button{background:transparent;border:1px solid #ffffff66;color:#fff;border-radius:9px;padding:6px 10px;cursor:pointer}
#sos-bot-layout{display:flex;min-height:0;flex:1}#sos-bot-history{width:190px;flex:0 0 190px;background:#f3f6fc;border-right:1px solid #e1e7f1;padding:10px;overflow:auto}
#sos-bot-history-title{font-size:12px;font-weight:800;color:#71809b;text-transform:uppercase;letter-spacing:.05em;padding:5px 7px 9px}
.sos-bot-history-item{display:flex;align-items:center;gap:4px;margin-bottom:5px}.sos-bot-history-select{flex:1;min-width:0;text-align:left;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;background:transparent;border:0;border-radius:9px;padding:9px 8px;color:#34445f;cursor:pointer;font-size:12px}.sos-bot-history-select.active{background:#dfe9fb;color:#244d91;font-weight:700}.sos-bot-history-delete{border:0;background:transparent;color:#8290a7;border-radius:7px;padding:5px;cursor:pointer}.sos-bot-history-delete:hover{background:#e6ebf4;color:#a33}
#sos-bot-chat{display:flex;flex-direction:column;flex:1;min-width:0}#sos-bot-log{flex:1;overflow:auto;padding:16px;background:#f8faff}
#sos-bot-log p{padding:10px 12px;border-radius:13px;max-width:88%;white-space:pre-wrap;overflow-wrap:anywhere;line-height:1.45;margin:0 0 10px;font-size:14px}.sos-bot-user{background:#2e58a4;color:white;margin-left:auto}.sos-bot-answer{background:white;color:#24334d;margin-right:auto;border:1px solid #e7ecf4}
#sos-bot-form{display:flex;gap:8px;padding:11px;border-top:1px solid #e5eaf2;background:white}#sos-bot-input{min-width:0;flex:1;border:1px solid #d8dfeb;border-radius:20px;padding:10px 13px;font:inherit}#sos-bot-form button{border:0;border-radius:20px;background:#2e58a4;color:white;padding:0 17px;cursor:pointer}#sos-bot-form button:disabled{opacity:.6;cursor:wait}
@media(max-width:520px){#sos-bot-panel{right:8px;bottom:76px;width:calc(100vw - 16px);height:min(620px,calc(100vh - 92px));max-height:calc(100vh - 92px)}#sos-bot-history{width:112px;flex-basis:112px;padding:6px}.sos-bot-history-select{font-size:11px;padding:8px 5px}#sos-bot-head{padding:11px 12px}#sos-bot-log{padding:11px}}
</style>
<button id="sos-bot-launch" type="button" aria-label="Abrir assistente virtual">💬 Assistente</button>
<section id="sos-bot-panel" aria-label="Assistente SOS Trabalho" aria-hidden="true">
  <header id="sos-bot-head"><span>Assistente SOS Trabalho</span><div id="sos-bot-head-actions"><button type="button" id="sos-bot-new">+ Novo chat</button><button type="button" id="sos-bot-close" aria-label="Fechar assistente">×</button></div></header>
  <div id="sos-bot-layout">
    <aside id="sos-bot-history" aria-label="Histórico de conversas"><div id="sos-bot-history-title">Histórico</div><div id="sos-bot-history-list"></div><p style="font-size:10px;color:#8290a7;padding:8px 6px">Salvo neste navegador.</p></aside>
    <div id="sos-bot-chat">
      <div id="sos-bot-log" aria-live="polite"></div>
      <form id="sos-bot-form"><input id="sos-bot-input" maxlength="1000" placeholder="Digite sua dúvida..." autocomplete="off" required><button type="submit">Enviar</button></form>
    </div>
  </div>
</section>
<script>
(()=>{
  const launch=document.getElementById('sos-bot-launch'),panel=document.getElementById('sos-bot-panel'),close=document.getElementById('sos-bot-close'),newButton=document.getElementById('sos-bot-new'),form=document.getElementById('sos-bot-form'),input=document.getElementById('sos-bot-input'),log=document.getElementById('sos-bot-log'),historyList=document.getElementById('sos-bot-history-list');
  if(!launch||!panel||panel.dataset.ready==='1')return;panel.dataset.ready='1';
  const OWNER=@json(auth()->id() ?? 'guest');
  const STORAGE='sos_trabalho_assistant_history_v1_'+OWNER,ACTIVE='sos_trabalho_assistant_active_v1_'+OWNER;
  const makeId=()=>window.crypto?.randomUUID?crypto.randomUUID().replaceAll('-',''):'sos'+Date.now().toString(36)+Math.random().toString(36).slice(2,12);
  const welcome='Olá! Sou o assistente virtual do SOS Trabalho. Como posso ajudar?';
  let conversations=[];let activeId=null;let sending=false;
  try{conversations=JSON.parse(localStorage.getItem(STORAGE)||'[]');if(!Array.isArray(conversations))conversations=[];}catch(_){conversations=[];}
  const save=()=>{try{conversations.sort((a,b)=>(b.updatedAt||0)-(a.updatedAt||0));conversations=conversations.slice(0,25);localStorage.setItem(STORAGE,JSON.stringify(conversations));if(activeId)localStorage.setItem(ACTIVE,activeId);}catch(_){}};
  const active=()=>conversations.find(c=>c.id===activeId);
  function createConversation(){const c={id:makeId(),title:'Nova conversa',updatedAt:Date.now(),messages:[{text:welcome,user:false}]};conversations.unshift(c);activeId=c.id;save();render();input.focus();}
  function bubble(message){const p=document.createElement('p');p.className=message.user?'sos-bot-user':'sos-bot-answer';p.textContent=message.text;log.appendChild(p);}
  function render(){
    if(!active())createConversation();
    historyList.replaceChildren();
    conversations.sort((a,b)=>(b.updatedAt||0)-(a.updatedAt||0));
    conversations.forEach(c=>{const wrap=document.createElement('div');wrap.className='sos-bot-history-item';const select=document.createElement('button');select.type='button';select.className='sos-bot-history-select'+(c.id===activeId?' active':'');select.textContent=c.title||'Nova conversa';select.title=select.textContent;select.onclick=()=>{activeId=c.id;save();render();};const del=document.createElement('button');del.type='button';del.className='sos-bot-history-delete';del.textContent='×';del.title='Excluir conversa';del.setAttribute('aria-label','Excluir conversa');del.onclick=()=>{conversations=conversations.filter(x=>x.id!==c.id);if(activeId===c.id)activeId=conversations[0]?.id||null;if(!activeId)createConversation();else{save();render();}};wrap.append(select,del);historyList.append(wrap);});
    log.replaceChildren();(active()?.messages||[]).forEach(bubble);log.scrollTop=log.scrollHeight;
  }
  launch.onclick=()=>{panel.classList.add('open');panel.setAttribute('aria-hidden','false');input.focus();};
  close.onclick=()=>{panel.classList.remove('open');panel.setAttribute('aria-hidden','true');};
  newButton.onclick=createConversation;
  const storedActive=(()=>{try{return localStorage.getItem(ACTIVE);}catch(_){return null;}})();
  if(storedActive&&conversations.some(c=>c.id===storedActive))activeId=storedActive;
  if(!conversations.length)createConversation();else render();
  form.addEventListener('submit',async e=>{
    e.preventDefault();const message=input.value.trim();if(!message||sending)return;const conversation=active();if(!conversation)return;
    input.value='';conversation.messages.push({text:message,user:true});if(conversation.title==='Nova conversa')conversation.title=message.slice(0,34)+(message.length>34?'…':'');conversation.updatedAt=Date.now();save();render();sending=true;const sendButton=form.querySelector('button');sendButton.disabled=true;
    try{const response=await fetch('/api/v1/chatbot/message',{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json'},body:JSON.stringify({message,session_id:conversation.id})});const data=await response.json();if(!response.ok)throw new Error(data.message||'Não consegui responder agora.');conversation.messages.push({text:data.reply||'Não consegui responder agora.',user:false});}
    catch(_){conversation.messages.push({text:'Não consegui conectar ao assistente. Tente novamente ou escreva para ajuda@sostrabalho.com.',user:false});}
    finally{conversation.updatedAt=Date.now();save();render();sending=false;sendButton.disabled=false;input.focus();}
  });
})();
</script>
@include('partials.firebase-logout')
