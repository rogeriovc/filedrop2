// ── 7. Documento ↔ PDF ───────────────────────────────
(function() {
  let file = null;
  let direction = 'doc-to-pdf';
  const input = document.getElementById('input-convert-document');
  const hint = document.getElementById('convert-document-hint');

  const updateDirection = nextDirection => {
    direction = nextDirection;
    document.querySelectorAll('.direction-btn').forEach(button => {
      button.classList.toggle('selected', button.dataset.direction === direction);
    });
    input.accept = direction === 'doc-to-pdf' ? '.doc,.docx' : '.pdf';
    hint.textContent = direction === 'doc-to-pdf' ? 'DOC · DOCX' : 'PDF';
    file = null;
    input.value = '';
    document.getElementById('list-convert-document').innerHTML = '';
    hideDownload('dl-convert-document');
    alertHide('alert-convert-document');
  };

  document.querySelectorAll('.direction-btn').forEach(button => {
    button.onclick = () => updateDirection(button.dataset.direction);
  });

  const setFile = selectedFile => {
    if (!selectedFile) return;
    const valid = direction === 'doc-to-pdf' ? /\.(docx?|DOCX?)$/i.test(selectedFile.name) : /\.pdf$/i.test(selectedFile.name);
    if (!valid) {
      return alert_('alert-convert-document', 'error', direction === 'doc-to-pdf' ? 'Envie um arquivo DOC ou DOCX.' : 'Envie um arquivo PDF.');
    }
    file = selectedFile;
    renderList('list-convert-document', [file], () => {
      file = null;
      document.getElementById('list-convert-document').innerHTML = '';
    });
  };

  input.onchange = event => setFile(event.target.files[0]);
  setupDrop('dz-convert-document', files => setFile(files[0]));

  document.getElementById('btn-convert-document').onclick = async () => {
    if (!file) return alert_('alert-convert-document', 'error', 'Selecione um documento.');
    alertHide('alert-convert-document');
    hideDownload('dl-convert-document');
    try {
      const data = await secureRequest(
        'api/convert_document.php',
        { file: await fileToBase64(file), direction, name: file.name },
        'alert-convert-document',
        'prog-convert-document'
      );
      setTimeout(() => progressHide('prog-convert-document'), 600);
      alert_('alert-convert-document', 'success', 'Documento convertido com sucesso!');
      showDownload('dl-convert-document', 'api/download.php?file=' + data.file, data.filename);
    } catch(e) {}
  };
})();
