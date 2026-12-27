
// ── Tab navigation ──────────────────────────────────
document.querySelectorAll('.nav-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    document.querySelectorAll('.nav-btn').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));
    btn.classList.add('active');
    document.getElementById(btn.dataset.tab).classList.add('active');
    window.scrollTo({ top: 0, behavior: 'smooth' });
  });
});

// ── Helpers ─────────────────────────────────────────
function formatBytes(bytes) {
  if (!bytes) return '0 B';
  const k = 1024, sizes = ['B','KB','MB','GB'];
  const i = Math.floor(Math.log(bytes) / Math.log(k));
  return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
}

function fileIcon(name) {
  const ext = name.split('.').pop().toLowerCase();
  return { pdf:'', doc:'', docx:'', jpg:'', jpeg:'', png:'', webp:'', bmp:'', gif:'' }[ext] || '📎';
}

function alert_(id, type, msg) {
  const el = document.getElementById(id);
  el.className = 'alert alert-' + type + ' show';
  el.querySelector('.alert-text').textContent = msg;
}

function alertHide(id) {
  document.getElementById(id).classList.remove('show');
}

function progress(id, pct) {
  const wrap = document.getElementById(id);
  wrap.classList.add('show'); 
  wrap.querySelector('.progress-bar').style.width = pct + '%';
}

function progressHide(id) {
  const wrap = document.getElementById(id);
  wrap.classList.remove('show');
  wrap.querySelector('.progress-bar').style.width = '0%';
}

function renderList(listId, files, onRemove) {
  const list = document.getElementById(listId);
  list.innerHTML = '';
  files.forEach((f, i) => {
    const div = document.createElement('div');
    div.className = 'file-item';
    div.innerHTML = `
      <span class="file-icon">${fileIcon(f.name)}</span>
      <span class="file-name">${f.name}</span>
      <span class="file-size">${formatBytes(f.size)}</span>
      <button class="file-remove">✕</button>
    `;
    div.querySelector('.file-remove').onclick = () => onRemove(i);
    list.appendChild(div);
  });
}

function setupDrop(zoneId, onFiles) {
  const zone = document.getElementById(zoneId);
  zone.addEventListener('dragover', e => { e.preventDefault(); zone.classList.add('drag-over'); });
  zone.addEventListener('dragleave', () => zone.classList.remove('drag-over'));
  zone.addEventListener('drop', e => {
    e.preventDefault();
    zone.classList.remove('drag-over');
    onFiles(Array.from(e.dataTransfer.files));
  });
}

function showDownload(btnId, url, filename) {
  const btn = document.getElementById(btnId);
  btn.classList.add('show');
  btn.href = url + '&filename=' + encodeURIComponent(filename);
  btn.download = filename;
}

function hideDownload(btnId) {
  document.getElementById(btnId).classList.remove('show');
}

/**
 * Converte arquivo para Base64 (mais estável para Wi-Fi/Celular)
 */
function fileToBase64(file) {
  return new Promise((resolve, reject) => {
    const reader = new FileReader();
    reader.readAsDataURL(file);
    reader.onload = () => resolve(reader.result);
    reader.onerror = error => reject(error);
  });
}

/**
 * Função global de envio via JSON (Base64) - A técnica mais estável para celular
 */
async function secureRequest(url, data, alertId, progressId) {
  try {
    progress(progressId, 10);
    const res = await fetch(url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(data)
    });
    
    progress(progressId, 90);
    const result = await res.json();
    if (!res.ok || result.error) throw new Error(result.error || `Erro ${res.status}`);
    
    progress(progressId, 100);
    return result;
  } catch (e) {
    console.error(e);
    let msg = e.message;
    if (msg === "Failed to fetch") msg = "Erro de conexão. Tente arquivos menores ou aproxime-se do roteador.";
    alert_(alertId, 'error', msg);
    progressHide(progressId);
    throw e;
  }
}

// ── 1. Imagens → PDF ────────────────────────────────
(function() {
  let files = [];
  const addFiles = newFiles => {
    const valid = newFiles.filter(f => /\.(jpe?g|png|webp|bmp|gif)$/i.test(f.name));
    files = [...files, ...valid];
    renderList('list-img-pdf', files, i => { files.splice(i, 1); renderList('list-img-pdf', files, arguments.callee); });
  };
  document.getElementById('input-img-pdf').onchange = e => addFiles(Array.from(e.target.files));
  setupDrop('dz-img-pdf', addFiles);

  document.getElementById('btn-img-pdf').onclick = async () => {
    if (!files.length) return alert_('alert-img-pdf', 'error', 'Selecione imagens.');
    alertHide('alert-img-pdf');
    hideDownload('dl-img-pdf');
    
    try {
      progress('prog-img-pdf', 20);
      const base64Images = await Promise.all(files.map(f => fileToBase64(f)));
      const data = await secureRequest('api/images_to_pdf.php', { images: base64Images }, 'alert-img-pdf', 'prog-img-pdf');
      setTimeout(() => progressHide('prog-img-pdf'), 600);
      alert_('alert-img-pdf', 'success', `PDF gerado com ${files.length} imagem(ns)!`);
      showDownload('dl-img-pdf', 'api/download.php?file=' + data.file, data.filename);
      files = []; document.getElementById('list-img-pdf').innerHTML = '';
    } catch(e) {}
  };
})();

// ── 2. Texto → PDF ──────────────────────────────────
(function() {
  document.getElementById('btn-text-pdf').onclick = async () => {
    const text = document.getElementById('pdf-text').value.trim();
    if (!text) return alert_('alert-text-pdf', 'error', 'Digite um texto.');
    alertHide('alert-text-pdf');
    hideDownload('dl-text-pdf');
    try {
      const data = await secureRequest('api/text_to_pdf.php', { text, title: document.getElementById('pdf-title').value }, 'alert-text-pdf', 'prog-text-pdf');
      setTimeout(() => progressHide('prog-text-pdf'), 600);
      alert_('alert-text-pdf', 'success', 'PDF gerado!');
      showDownload('dl-text-pdf', 'api/download.php?file=' + data.file, data.filename);
    } catch(e) {}
  };
})();

// ── 3. Juntar PDFs ──────────────────────────────────
(function() {
  let files = [];
  const addFiles = newFiles => {
    const valid = newFiles.filter(f => /\.pdf$/i.test(f.name));
    files = [...files, ...valid];
    renderList('list-merge', files, i => { files.splice(i, 1); renderList('list-merge', files, arguments.callee); });
  };
  document.getElementById('input-merge').onchange = e => addFiles(Array.from(e.target.files));
  setupDrop('dz-merge', addFiles);

  document.getElementById('btn-merge').onclick = async () => {
    if (files.length < 2) return alert_('alert-merge', 'error', 'Envie 2+ PDFs.');
    alertHide('alert-merge');
    hideDownload('dl-merge');
    try {
      progress('prog-merge', 20);
      const base64Pdfs = await Promise.all(files.map(f => fileToBase64(f)));
      const data = await secureRequest('api/merge_pdfs.php', { pdfs: base64Pdfs }, 'alert-merge', 'prog-merge');
      setTimeout(() => progressHide('prog-merge'), 600);
      alert_('alert-merge', 'success', 'PDFs mesclados!');
      showDownload('dl-merge', 'api/download.php?file=' + data.file, data.filename);
      files = []; document.getElementById('list-merge').innerHTML = '';
    } catch(e) {}
  };
})();

// ── 4. Converter imagem ─────────────────────────────
(function() {
  let file = null;
  let targetFormat = 'png';
  document.querySelectorAll('.format-btn').forEach(b => {
    b.onclick = () => {
      document.querySelectorAll('.format-btn').forEach(x => x.classList.remove('selected'));
      b.classList.add('selected');
      targetFormat = b.dataset.format;
    };
  });
  const setFile = f => {
    if (!f || !/\.(jpe?g|png|webp|bmp|gif)$/i.test(f.name)) return alert_('alert-convert', 'error', 'Formato inválido.');
    file = f;
    renderList('list-convert', [f], () => { file = null; document.getElementById('list-convert').innerHTML = ''; });
  };
  document.getElementById('input-convert').onchange = e => setFile(e.target.files[0]);
  setupDrop('dz-convert', fs => setFile(fs[0]));

  document.getElementById('btn-convert').onclick = async () => {
    if (!file) return alert_('alert-convert', 'error', 'Selecione uma imagem.');
    alertHide('alert-convert');
    hideDownload('dl-convert');
    try {
      const base64 = await fileToBase64(file);
      const data = await secureRequest('api/convert_image.php', { image: base64, format: targetFormat }, 'alert-convert', 'prog-convert');
      setTimeout(() => progressHide('prog-convert'), 600);
      alert_('alert-convert', 'success', 'Convertido!');
      showDownload('dl-convert', 'api/download.php?file=' + data.file, data.filename);
    } catch(e) {}
  };
})();

// ── 5. Comprimir imagem ─────────────────────────────
(function() {
  let file = null;
  let level = 'medium';
  document.querySelectorAll('.level-btn').forEach(b => {
    b.onclick = () => {
      document.querySelectorAll('.level-btn').forEach(x => x.classList.remove('selected'));
      b.classList.add('selected');
      level = b.dataset.level;
    };
  });
  const setFile = f => {
    if (!f || !/\.(jpe?g|png|webp|bmp|gif)$/i.test(f.name)) return alert_('alert-compress-img', 'error', 'Formato inválido.');
    file = f;
    renderList('list-compress-img', [f], () => { file = null; document.getElementById('list-compress-img').innerHTML = ''; });
  };
  document.getElementById('input-compress-img').onchange = e => setFile(e.target.files[0]);
  setupDrop('dz-compress-img', fs => setFile(fs[0]));

  document.getElementById('btn-compress-img').onclick = async () => {
    if (!file) return alert_('alert-compress-img', 'error', 'Selecione imagem.');
    alertHide('alert-compress-img');
    hideDownload('dl-compress-img');
    try {
      const base64 = await fileToBase64(file);
      const data = await secureRequest('api/compress_image.php', { image: base64, level }, 'alert-compress-img', 'prog-compress-img');
      setTimeout(() => progressHide('prog-compress-img'), 600);
      alert_('alert-compress-img', 'success', 'Comprimida!');
      showDownload('dl-compress-img', 'api/download.php?file=' + data.file, data.filename);
      document.getElementById('stats-compress-img').style.display = 'grid';
      document.getElementById('ci-orig').textContent = formatBytes(data.original_size);
      document.getElementById('ci-new').textContent = formatBytes(data.new_size);
      document.getElementById('ci-red').textContent = '-' + data.reduction + '%';
    } catch(e) {}
  };
})();

// ── 6. Comprimir PDF ────────────────────────────────
(function() {
  let file = null;
  const setFile = f => {
    if (!f || !/\.pdf$/i.test(f.name)) return alert_('alert-compress-pdf', 'error', 'Apenas PDFs.');
    file = f;
    renderList('list-compress-pdf', [f], () => { file = null; document.getElementById('list-compress-pdf').innerHTML = ''; });
  };
  document.getElementById('input-compress-pdf').onchange = e => setFile(e.target.files[0]);
  setupDrop('dz-compress-pdf', fs => setFile(fs[0]));

  document.getElementById('btn-compress-pdf').onclick = async () => {
    if (!file) return alert_('alert-compress-pdf', 'error', 'Selecione PDF.');
    alertHide('alert-compress-pdf');
    hideDownload('dl-compress-pdf');
    try {
      const base64 = await fileToBase64(file);
      const data = await secureRequest('api/compress_pdf.php', { pdf: base64 }, 'alert-compress-pdf', 'prog-compress-pdf');
      setTimeout(() => progressHide('prog-compress-pdf'), 600);
      alert_('alert-compress-pdf', 'success', 'PDF comprimido!');
      showDownload('dl-compress-pdf', 'api/download.php?file=' + data.file, data.filename);
      document.getElementById('stats-compress-pdf').style.display = 'grid';
      document.getElementById('cp-orig').textContent = formatBytes(data.original_size);
      document.getElementById('cp-new').textContent = formatBytes(data.new_size);
      document.getElementById('cp-red').textContent = '-' + data.reduction + '%';
    } catch(e) {}
  };
})();
