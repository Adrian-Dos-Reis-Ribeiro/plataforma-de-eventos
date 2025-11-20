<?php
// admin-create-event.php
// Página do painel (front-end) onde o admin cria eventos.
// Essa página assume que a API de upload está em /api/upload.php
// e a API de criação de eventos em /api/events.php (requere role/admin).
?>

<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Admin — Criar Evento</title>
  <style>
    :root{ --bg:#0f172a; --accent:#14b8a6; --card:#fff; --muted:#64748b; --radius:12px }
    body{font-family:Inter,Arial,sans-serif;margin:0;background:#f3f6f8;color:#0f172a}
    header{background:var(--bg);color:#fff;padding:12px 20px;display:flex;align-items:center;justify-content:space-between}
    .wrap{max-width:980px;margin:28px auto;padding:18px}
    .card{background:var(--card);border-radius:12px;padding:18px;box-shadow:0 8px 22px rgba(2,6,23,0.06)}
    label{display:block;margin-bottom:6px;font-weight:600}
    input[type=text], input[type=datetime-local], textarea, input[type=number]{width:100%;padding:10px;border-radius:8px;border:1px solid #e6eef0;margin-bottom:12px}
    .row{display:flex;gap:8px}
    .btn{background:var(--accent);color:#fff;padding:10px 14px;border-radius:10px;border:none;cursor:pointer}
    .muted{background:#eef2f6;color:#0f172a}
    .preview{max-width:100%;border-radius:8px;margin-top:10px}
    .hint{font-size:0.85rem;color:var(--muted)}
    .progress{height:8px;background:#e6eef0;border-radius:8px;overflow:hidden;margin-top:8px;display:none}
    .progress > i{display:block;height:100%;background:linear-gradient(90deg,#14b8a6,#0f172a);width:0%}
    .note{font-size:0.9rem;color:#334155;margin-top:8px}
  </style>
</head>
<body>
  <header>
    <div>Admin • Criar evento</div>
    <div><a href="/admin-eventos.html" style="color:#fff;text-decoration:none">Voltar ao painel</a></div>
  </header>

  <main class="wrap">
    <div class="card">
      <h2>Criar novo evento</h2>
      <form id="form" novalidate>
        <div>
          <label for="title">Título *</label>
          <input id="title" name="title" type="text" required aria-required="true" />
        </div>

        <div>
          <label for="description">Descrição</label>
          <textarea id="description" name="description" rows="4"></textarea>
        </div>

        <div>
          <label for="start_at">Data e hora (início) *</label>
          <input id="start_at" name="start_at" type="datetime-local" required />
        </div>

        <div>
          <label for="capacity">Capacidade (0 = ilimitado)</label>
          <input id="capacity" name="capacity" type="number" min="0" value="0" />
        </div>

        <div>
          <label for="image">Imagem / Banner (jpg, png, webp)</label>
          <input id="image" name="image" type="file" accept="image/*" aria-describedby="imageHelp" />
          <div id="imageHelp" class="hint">Máx. 5MB. Recomendado 1200×600px.</div>
          <img id="preview" class="preview" alt="Preview" style="display:none" />
          <div class="progress" id="uploadProgress"><i id="uploadBar"></i></div>
        </div>

        <div class="row" style="margin-top:14px">
          <button type="submit" class="btn" id="saveBtn">Criar evento</button>
          <button type="button" class="muted" id="clearBtn">Limpar</button>
        </div>

        <div id="msg" class="note" role="status" aria-live="polite"></div>
      </form>
    </div>
  </main>

<script>
// Admin-create-event.js embutido
const API_UPLOAD = '/api/upload.php';   // endpoint que você já tem (server-side)
const API_EVENTS = '/api/events.php';   // endpoint para criar evento (POST)

const token = localStorage.getItem('token') || ''; // token salvo no login
function headersAuth() { return token ? { 'Authorization': 'Bearer ' + token } : {}; }

const form = document.getElementById('form');
const imageInput = document.getElementById('image');
const preview = document.getElementById('preview');
const msg = document.getElementById('msg');
const uploadProgress = document.getElementById('uploadProgress');
const uploadBar = document.getElementById('uploadBar');

imageInput.addEventListener('change', () => {
  const f = imageInput.files[0];
  if (!f) { preview.style.display='none'; return; }
  if (!f.type.startsWith('image/')) { alert('Arquivo não é imagem'); imageInput.value=''; return; }
  if (f.size > 5 * 1024 * 1024) { alert('Arquivo maior que 5MB'); imageInput.value=''; return; }
  preview.src = URL.createObjectURL(f);
  preview.style.display = 'block';
});

function setMsg(s, ok=true){ msg.textContent = s; msg.style.color = ok ? '#0b6623' : '#b91c1c'; }

async function uploadFile(file){
  // upload via fetch + progress usando xhr (fetch não fornece progresso facilmente)
  return new Promise((resolve,reject)=>{
    const xhr = new XMLHttpRequest();
    const fd = new FormData();
    fd.append('file', file);

    xhr.open('POST', API_UPLOAD, true);
    // adicionar header de auth se tiver
    if (token) xhr.setRequestHeader('Authorization', 'Bearer ' + token);

    xhr.upload.addEventListener('progress', (e)=>{
      if (e.lengthComputable){
        const pct = Math.round((e.loaded / e.total) * 100);
        uploadProgress.style.display = 'block';
        uploadBar.style.width = pct + '%';
      }
    });

    xhr.onreadystatechange = () => {
      if (xhr.readyState !== 4) return;
      uploadProgress.style.display = 'none';
      if (xhr.status >= 200 && xhr.status < 300){
        try { const j = JSON.parse(xhr.responseText); if (j.ok && j.path) resolve(j.path); else reject(j); }
        catch(err){ reject(err); }
      } else {
        reject({error:'upload_failed', status:xhr.status, text:xhr.responseText});
      }
    };

    xhr.send(fd);
  });
}

form.addEventListener('submit', async (ev)=>{
  ev.preventDefault();
  setMsg('');
  const title = document.getElementById('title').value.trim();
  const description = document.getElementById('description').value.trim();
  const start_at = document.getElementById('start_at').value;
  const capacity = Number(document.getElementById('capacity').value) || 0;
  const file = imageInput.files[0];

  if (!title || !start_at){ setMsg('Preencha título e data/hora', false); return; }

  try {
    let image_path = null;
    if (file){
      setMsg('Enviando imagem...');
      image_path = await uploadFile(file);
      setMsg('Imagem enviada', true);
    }

    setMsg('Criando evento...');

    const payload = { title, description, start_at, capacity };
    if (image_path) payload.image_path = image_path;

    const res = await fetch(API_EVENTS, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        ...headersAuth()
      },
      body: JSON.stringify(payload),
      credentials: 'include'
    });

    const j = await res.json();
    if (!res.ok) throw j;

    setMsg('Evento criado com sucesso ✔', true);
    form.reset(); preview.style.display='none';
  } catch (err){
    console.error(err);
    setMsg('Erro: ' + (err.error || err.message || JSON.stringify(err)), false);
  } finally {
    uploadBar.style.width = '0%';
    uploadProgress.style.display = 'none';
  }
});

document.getElementById('clearBtn').addEventListener('click', ()=>{ form.reset(); preview.style.display='none'; setMsg('Formulário limpo'); uploadBar.style.width='0%'; uploadProgress.style.display='none'; });

// quick guard: if no token, show note
if (!token) setMsg('Aviso: token admin não encontrado no localStorage. Faça login pelo painel antes de criar eventos.', false);
</script>
</body>
</html>
