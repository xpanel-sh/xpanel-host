<style>
  .xp-git-review[hidden] { display: none; }
  .xp-git-review { position: fixed; inset: 0; z-index: 1100; display: grid; place-items: center; padding: 16px; background: rgb(0 0 0 / .58); }
  .xp-git-dialog { width: min(1200px, 100%); height: min(850px, calc(100dvh - 32px)); display: flex; flex-direction: column; overflow: hidden; border: 1px solid var(--input, #d5d9e2); border-radius: 14px; background: var(--background, #fff); color: var(--foreground, #171923); box-shadow: 0 22px 65px rgb(0 0 0 / .24); }
  .xp-git-dialog header, .xp-git-dialog footer { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; padding: 16px 20px; border-bottom: 1px solid var(--input, #d5d9e2); }
  .xp-git-dialog footer { border-top: 1px solid var(--input, #d5d9e2); border-bottom: 0; }
  .xp-git-body { display: grid; grid-template-columns: minmax(240px, 30%) minmax(0, 1fr); flex: 1; min-height: 0; }
  .xp-git-list { min-height: 0; overflow: auto; border-right: 1px solid var(--input, #d5d9e2); }
  .xp-git-list button { text-align: left; }
  .xp-git-row { display: flex; align-items: center; gap: 8px; width: 100%; padding: 9px 12px; border-bottom: 1px solid var(--input, #d5d9e2); }
  .xp-git-row.active { background: color-mix(in srgb, var(--primary, #5179f5) 12%, transparent); }
  .xp-git-row-path { overflow-wrap: anywhere; font: 12px/1.4 monospace; }
  .xp-git-diff { display: flex; min-width: 0; min-height: 0; flex-direction: column; }
  .xp-git-diff-title { padding: 10px 14px; border-bottom: 1px solid var(--input, #d5d9e2); font-size: 13px; font-weight: 600; overflow-wrap: anywhere; }
  .xp-git-code { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); flex: 1; min-height: 0; }
  .xp-git-code section { display: flex; min-width: 0; min-height: 0; flex-direction: column; }
  .xp-git-code section + section { border-left: 1px solid var(--input, #d5d9e2); }
  .xp-git-code strong { padding: 8px 12px; font-size: 12px; }
  .xp-git-code pre { flex: 1; min-height: 0; overflow: auto; margin: 0; padding: 12px; background: color-mix(in srgb, var(--background, #fff) 90%, var(--foreground, #171923)); font: 12px/1.5 monospace; white-space: pre; tab-size: 4; }
  @media (max-width: 720px) { .xp-git-body { grid-template-columns: 1fr; grid-template-rows: minmax(130px, 32%) minmax(0, 1fr); } .xp-git-list { border-right: 0; border-bottom: 1px solid var(--input, #d5d9e2); } }
</style>
<div id="xp-git-review" class="xp-git-review" hidden>
  <div class="xp-git-dialog" role="dialog" aria-modal="true" aria-labelledby="xp-git-title">
    <header>
      <div><h2 id="xp-git-title" class="text-lg font-semibold">Revisar despliegue Git</h2><p id="xp-git-summary" class="text-xs text-secondary-foreground">Preparando vista previa…</p></div>
      <button id="xp-git-close" type="button" class="kt-btn kt-btn-outline kt-btn-sm" aria-label="Cerrar">Cerrar</button>
    </header>
    <div id="xp-git-error" role="alert" class="px-4 py-2 text-sm text-danger" hidden></div>
    <div class="xp-git-body">
      <div class="xp-git-list"><label class="xp-git-row text-sm font-semibold"><input id="xp-git-all" type="checkbox"> Seleccionar todos los cambios</label><div id="xp-git-files"></div></div>
      <div class="xp-git-diff"><div id="xp-git-path" class="xp-git-diff-title">Selecciona un archivo para comparar</div><div class="xp-git-code"><section><strong>En el servidor</strong><pre id="xp-git-local"></pre></section><section><strong>Desde Git</strong><pre id="xp-git-incoming"></pre></section></div></div>
    </div>
    <footer><p class="text-xs text-secondary-foreground">Se creará una copia antes de aplicar los archivos seleccionados. Los archivos que solo existen en el servidor se conservan.</p><button id="xp-git-submit" class="kt-btn kt-btn-primary" type="button" disabled>Aplicar seleccionados</button></footer>
  </div>
</div>
<script>
(() => {
  const modal = document.getElementById('xp-git-review');
  const open = document.getElementById('xp-git-open');
  if (!modal || !open) return;
  const token = @json(csrf_token());
  const previewUrl = @json(route('sites.git.preview', $site));
  const fileUrl = @json(route('sites.git.preview-file', $site));
  const deployUrl = @json(route('sites.git.deploy', $site));
  const list = document.getElementById('xp-git-files');
  const all = document.getElementById('xp-git-all');
  const summary = document.getElementById('xp-git-summary');
  const error = document.getElementById('xp-git-error');
  const submit = document.getElementById('xp-git-submit');
  const pathTitle = document.getElementById('xp-git-path');
  const local = document.getElementById('xp-git-local');
  const incoming = document.getElementById('xp-git-incoming');
  let files = [], commit = '', active = '', loading = false;
  const selected = new Set();
  async function post(url, payload) {
    const response = await fetch(url, {method: 'POST', credentials: 'same-origin', headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token}, body: JSON.stringify(payload)});
    const data = await response.json();
    if (!response.ok) throw new Error(data.message || 'No se pudo consultar Git.');
    return data;
  }
  function showError(message) { error.textContent = message; error.hidden = !message; }
  function update() {
    const count = selected.size;
    summary.textContent = commit ? `${files.length} cambios en ${commit.slice(0, 12)} · ${count} seleccionados` : 'Preparando vista previa…';
    all.checked = files.length > 0 && count === files.length;
    all.indeterminate = count > 0 && count < files.length;
    submit.disabled = loading || count === 0;
  }
  async function inspect(file) {
    active = file.path;
    pathTitle.textContent = file.path;
    local.textContent = 'Cargando…'; incoming.textContent = 'Cargando…';
    list.querySelectorAll('[data-path]').forEach(row => row.classList.toggle('active', row.dataset.path === active));
    try {
      const data = await post(fileUrl, {commit, path: file.path});
      if (active !== file.path) return;
      local.textContent = data.local === null ? (file.status === 'new' ? 'Archivo nuevo' : 'Vista no disponible (binario o más de 200 KB).') : data.local;
      incoming.textContent = data.incoming === null ? 'Vista no disponible (binario o más de 200 KB).' : data.incoming;
    } catch (cause) { showError(cause.message); local.textContent = ''; incoming.textContent = ''; }
  }
  function render() {
    list.replaceChildren();
    for (const file of files) {
      const row = document.createElement('div'); row.className = 'xp-git-row'; row.dataset.path = file.path;
      const check = document.createElement('input'); check.type = 'checkbox'; check.checked = selected.has(file.path); check.setAttribute('aria-label', 'Aplicar ' + file.path);
      check.addEventListener('change', () => { check.checked ? selected.add(file.path) : selected.delete(file.path); update(); });
      const button = document.createElement('button'); button.type = 'button'; button.className = 'xp-git-row-path'; button.textContent = `${file.status === 'new' ? 'Nuevo' : 'Modificado'} · ${file.path}`;
      button.addEventListener('click', () => inspect(file));
      row.append(check, button); list.append(row);
    }
    update();
    if (files.length) inspect(files[0]);
    else { pathTitle.textContent = 'No hay cambios pendientes'; local.textContent = ''; incoming.textContent = ''; }
  }
  open.addEventListener('click', async () => {
    modal.hidden = false; document.body.style.overflow = 'hidden'; document.getElementById('xp-git-close').focus();
    files = []; commit = ''; active = ''; selected.clear(); list.replaceChildren(); showError(''); loading = true; update();
    try {
      const data = await post(previewUrl, {});
      commit = data.commit; files = data.files;
      for (const file of files) if (file.status === 'new') selected.add(file.path);
      render();
    } catch (cause) { showError(cause.message); summary.textContent = 'No se pudo preparar la vista previa'; }
    finally { loading = false; update(); }
  });
  function close() { modal.hidden = true; document.body.style.overflow = ''; open.focus(); }
  document.getElementById('xp-git-close').addEventListener('click', close);
  modal.addEventListener('click', event => { if (event.target === modal) close(); });
  document.addEventListener('keydown', event => { if (event.key === 'Escape' && !modal.hidden) close(); });
  all.addEventListener('change', () => { selected.clear(); if (all.checked) for (const file of files) selected.add(file.path); list.querySelectorAll('input[type=checkbox]').forEach(check => check.checked = all.checked); update(); });
  submit.addEventListener('click', async () => {
    if (!commit || !selected.size) return;
    loading = true; update(); submit.textContent = 'Desplegando…'; showError('');
    try {
      const chosen = files.filter(file => selected.has(file.path)).map(file => ({path: file.path, local_hash: file.local_hash}));
      const response = await fetch(deployUrl, {method: 'POST', credentials: 'same-origin', headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': token}, body: JSON.stringify({commit, files: chosen})});
      if (!response.ok) throw new Error(`No se pudo desplegar (HTTP ${response.status}).`);
      window.location.assign(response.url);
    } catch (cause) { showError(cause.message); loading = false; update(); submit.textContent = 'Aplicar seleccionados'; }
  });
})();
</script>
