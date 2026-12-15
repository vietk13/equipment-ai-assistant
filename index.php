<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Trợ lý AI – Báo cáo thiết bị</title>
<style>
  :root{--bg:#f4f6f9;--card:#fff;--ink:#1d2433;--mut:#6b7385;--pri:#1f5fbf;--line:#e2e6ee}
  *{box-sizing:border-box} body{margin:0;font:15px/1.55 "Segoe UI",system-ui,sans-serif;background:var(--bg);color:var(--ink);display:flex;flex-direction:column;height:100vh}
  header{padding:14px 24px;background:var(--card);border-bottom:1px solid var(--line);display:flex;align-items:center;gap:12px}
  header h1{font-size:18px;margin:0} header small{color:var(--mut)}
  #chat{flex:1;overflow-y:auto;padding:20px 24px;max-width:960px;width:100%;margin:0 auto}
  .msg{margin:14px 0;display:flex}.msg.user{justify-content:flex-end}
  .bubble{max-width:92%;padding:11px 15px;border-radius:12px;background:var(--card);border:1px solid var(--line)}
  .user .bubble{background:var(--pri);color:#fff;border-color:var(--pri)}
  .bubble table{border-collapse:collapse;margin:8px 0;font-size:13.5px} .bubble th,.bubble td{border:1px solid var(--line);padding:4px 9px;text-align:left}
  .bubble th{background:#eef2f8} .bubble ul{margin:6px 0;padding-left:22px} .bubble p{margin:6px 0}
  details{margin-top:8px;font-size:12.5px;color:var(--mut)} pre{background:#0f1726;color:#d6e2ff;padding:9px;border-radius:8px;overflow:auto;margin:6px 0}
  .tbl{max-height:260px;overflow:auto}
  .chips{display:flex;flex-wrap:wrap;gap:8px;margin:10px 0}
  .chip{border:1px solid var(--line);background:var(--card);padding:6px 12px;border-radius:999px;cursor:pointer;font-size:13.5px;color:var(--pri)}
  .chip:hover{background:#eaf1fd}
  form{display:flex;gap:10px;padding:14px 24px;background:var(--card);border-top:1px solid var(--line);max-width:100%}
  form .in{max-width:960px;width:100%;margin:0 auto;display:flex;gap:10px}
  input{flex:1;padding:11px 14px;border:1px solid var(--line);border-radius:10px;font:inherit}
  button.send{padding:0 22px;border:0;border-radius:10px;background:var(--pri);color:#fff;font:inherit;cursor:pointer} button:disabled{opacity:.5}
  .dots span{animation:b 1s infinite;display:inline-block}.dots span:nth-child(2){animation-delay:.15s}.dots span:nth-child(3){animation-delay:.3s}
  @keyframes b{50%{transform:translateY(-4px)}}
</style>
</head>
<body>
<header><h1>🔧 Trợ lý AI – Báo cáo thiết bị</h1><small>Hỏi trực tiếp về downtime, máy lỗi, line, thợ máy…</small></header>
<div id="chat"></div>
<form id="f"><div class="in"><input id="q" placeholder="Ví dụ: Máy nào lỗi nhiều nhất tháng này?" autocomplete="off" autofocus><button class="send" id="b">Gửi</button></div></form>
<script>
const chat=document.getElementById('chat'),q=document.getElementById('q'),btn=document.getElementById('b');
let history=[];
const samples=['Máy nào bị lỗi nhiều nhất trong 30 ngày qua?','Line nào có nhiều máy lỗi nhất tháng này?','Thời gian downtime trung bình của từng thợ máy tháng này?','Top 5 loại lỗi phổ biến nhất?','Thời gian chờ thợ trung bình theo từng line?','Hiện còn bao nhiêu phiếu chưa xử lý xong?','Quy trình nhập kho vật tư gồm những bước nào?'];
const esc=s=>String(s).replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
function md(t){ // markdown tối giản: bảng, danh sách, **đậm**
  const lines=esc(t).split('\n'),o=[];let i=0;
  const inl=s=>s.replace(/\*\*(.+?)\*\*/g,'<b>$1</b>').replace(/`([^`]+)`/g,'<code>$1</code>');
  while(i<lines.length){
    const l=lines[i];
    if(/^\s*\|.*\|\s*$/.test(l)&&/^\s*\|[\s:|-]+\|\s*$/.test(lines[i+1]||'')){
      const cells=r=>r.trim().replace(/^\||\|$/g,'').split('|').map(c=>inl(c.trim()));
      let h='<table><tr>'+cells(l).map(c=>'<th>'+c+'</th>').join('')+'</tr>';i+=2;
      while(i<lines.length&&/^\s*\|/.test(lines[i]))h+='<tr>'+cells(lines[i++]).map(c=>'<td>'+c+'</td>').join('')+'</tr>';
      o.push(h+'</table>');
    }else if(/^\s*([-*]|\d+\.)\s+/.test(l)){
      let h='<ul>';while(i<lines.length&&/^\s*([-*]|\d+\.)\s+/.test(lines[i]))h+='<li>'+inl(lines[i++].replace(/^\s*([-*]|\d+\.)\s+/,''))+'</li>';
      o.push(h+'</ul>');
    }else{ if(l.trim())o.push('<p>'+inl(l.replace(/^#+\s*/,''))+'</p>'); i++; }
  }
  return o.join('');
}
function add(role,html){const d=document.createElement('div');d.className='msg '+role;d.innerHTML='<div class="bubble">'+html+'</div>';chat.appendChild(d);chat.scrollTop=chat.scrollHeight;return d}
function rowsTable(rows){if(!rows||!rows.length)return'';const k=Object.keys(rows[0]);
  return '<div class="tbl"><table><tr>'+k.map(x=>'<th>'+esc(x)+'</th>').join('')+'</tr>'+rows.map(r=>'<tr>'+k.map(x=>'<td>'+esc(r[x]??'')+'</td>').join('')+'</tr>').join('')+'</table></div>'}
function sources(ss){if(!ss||!ss.length)return'';const seen={};return '<div style="margin-top:8px;font-size:12.5px;color:var(--mut)">📄 Nguồn tài liệu: '+ss.filter(x=>!seen[x.source]&&(seen[x.source]=1)).map(x=>esc(x.source)).join(', ')+'</div>'}
function meta(j){return j.latency_ms?'<div style="margin-top:6px;font-size:12px;color:var(--mut)">⏱ '+(j.latency_ms/1000).toFixed(1)+'s · '+((j.usage&&(j.usage.prompt_tokens+j.usage.output_tokens))||0)+' token</div>':''}
function details(qs){if(!qs||!qs.length)return'';
  return '<details><summary>Xem truy vấn &amp; dữ liệu gốc ('+qs.length+')</summary>'+qs.map(x=>'<pre>'+esc(x.sql)+'</pre>'+(x.error?'<div style="color:#b3261e">'+esc(x.error)+'</div>':rowsTable(x.rows)+(x.truncated?'<div>… đã cắt bớt</div>':''))).join('')+'</details>'}
async function ask(text){
  add('user',esc(text));
  const w=add('bot','<span class="dots"><span>●</span><span>●</span><span>●</span></span>');
  btn.disabled=true;
  try{
    const r=await fetch('api/chat.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({question:text,history})});
    const j=await r.json();
    if(j.error){w.firstChild.innerHTML='<span style="color:#b3261e">'+esc(j.error)+'</span>'}
    else{w.firstChild.innerHTML=md(j.answer||'(không có câu trả lời)')+sources(j.sources)+details(j.queries)+meta(j);
      history.push({role:'user',content:text},{role:'assistant',content:j.answer||''});history=history.slice(-8)}
  }catch(e){w.firstChild.innerHTML='<span style="color:#b3261e">Lỗi kết nối: '+esc(e.message)+'</span>'}
  btn.disabled=false;chat.scrollTop=chat.scrollHeight;q.focus();
}
document.getElementById('f').onsubmit=e=>{e.preventDefault();const t=q.value.trim();if(!t||btn.disabled)return;q.value='';ask(t)};
add('bot','Xin chào! Mình có thể trả lời các câu hỏi về downtime, máy lỗi, line và thợ máy từ dữ liệu thực tế. Thử một câu:<div class="chips">'+samples.map(s=>'<span class="chip">'+esc(s)+'</span>').join('')+'</div>');
chat.addEventListener('click',e=>{if(e.target.classList.contains('chip'))ask(e.target.textContent)});
</script>
</body>
</html>
