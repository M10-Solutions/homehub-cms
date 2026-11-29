/* Copyright (C) 2026 M10-Solutions
 * SPDX-License-Identifier: GPL-3.0-or-later */
(() => {
  const copyFallback = value => {
    const previous = document.activeElement;
    const field = document.createElement('textarea');
    field.value = value; field.readOnly = true;
    field.style.cssText = 'position:fixed;left:-9999px;top:0';
    document.body.append(field); field.select();
    try { return document.execCommand('copy'); }
    finally { field.remove(); previous?.focus(); }
  };
  document.querySelectorAll('.copy-markdown').forEach(b => {
    let timer;
    b.addEventListener('click', async () => {
      let copied = false;
      try { copied = copyFallback(b.dataset.markdown); } catch {}
      if (!copied) {
        try { await navigator.clipboard.writeText(b.dataset.markdown); copied = true; } catch {}
      }
      clearTimeout(timer);
      b.querySelector('span').textContent = copied ? 'Kopiert' : 'Kopieren fehlgeschlagen';
      b.querySelector('i').className = copied ? 'fa-solid fa-check' : 'fa-solid fa-circle-exclamation';
      timer = setTimeout(() => {
        b.querySelector('span').textContent = 'Markdown kopieren';
        b.querySelector('i').className = 'fa-solid fa-copy';
      }, 2500);
    });
  });
  const zone = document.getElementById('drop-zone');
  if (zone) {
    const input = document.getElementById('media-upload-files');
    const uploadForm = document.getElementById('upload-form');
    const selection = document.getElementById('upload-selection');
    const empty = document.getElementById('upload-empty');
    const list = document.getElementById('upload-file-list');
    const count = document.getElementById('upload-count');
    const errorView = document.getElementById('upload-error');
    const actions = document.getElementById('upload-actions');
    const send = document.getElementById('upload-submit');
    const clear = document.getElementById('upload-clear');
    const syncUpload = () => {
      const files = [...input.files];
      const size = files.reduce((sum, file) => sum + file.size, 0);
      const error = files.length > 20 || size > 10 * 1024 * 1024 ? 'Maximal 20 Dateien und 10 MB insgesamt.' : '';
      input.setCustomValidity(error);
      empty.hidden = files.length > 0;
      selection.hidden = actions.hidden = !files.length;
      count.textContent = `${files.length} Datei(en) ausgewählt`;
      list.replaceChildren(...files.map((file, index) => {
        const item = document.createElement('li');
        const icon = document.createElement('i');
        const ext = file.name.split('.').pop().toLowerCase();
        icon.className = 'fa-solid ' + (ext === 'pdf' ? 'fa-file-pdf' : ext === 'txt' ? 'fa-file-lines' : 'fa-file-image');
        icon.setAttribute('aria-hidden', 'true');
        const name = document.createElement('span');
        name.textContent = file.name;
        const removeFile = document.createElement('button');
        removeFile.type = 'button'; removeFile.className = 'admin-btn upload-remove-file';
        removeFile.textContent = '×'; removeFile.setAttribute('aria-label', `${file.name} aus Auswahl entfernen`);
        removeFile.addEventListener('click', () => {
          try {
            const transfer = new DataTransfer();
            [...input.files].forEach((entry, i) => { if (i !== index) transfer.items.add(entry); });
            input.files = transfer.files; syncUpload();
            (list.querySelectorAll('button')[index] || list.querySelector('button') || input).focus();
          } catch { errorView.textContent = 'Einzelne Datei konnte nicht entfernt werden. Bitte Auswahl neu erstellen.'; errorView.hidden = false; }
        });
        item.append(icon, name, removeFile);
        return item;
      }));
      errorView.textContent = error;
      errorView.hidden = !error;
      send.disabled = !files.length || !!error;
      clear.hidden = !files.length;
    };
    input.addEventListener('change', syncUpload);
    clear.addEventListener('click', () => { input.value = ''; syncUpload(); input.focus(); });
    ['dragenter','dragover'].forEach(type => zone.addEventListener(type, e => { e.preventDefault(); zone.classList.add('dragover'); }));
    zone.addEventListener('dragleave', e => { if (!zone.contains(e.relatedTarget)) zone.classList.remove('dragover'); });
    zone.addEventListener('drop', e => {
      e.preventDefault(); zone.classList.remove('dragover');
      if (!e.dataTransfer.files.length) return;
      try { input.files = e.dataTransfer.files; syncUpload(); }
      catch { errorView.textContent = 'Dateien konnten nicht übernommen werden. Bitte die Auswahl löschen und die Dateiauswahl verwenden.'; errorView.hidden = false; }
    });
    uploadForm.addEventListener('submit', () => { send.disabled = true; send.querySelector('span').textContent = 'Wird hochgeladen …'; });
    syncUpload();
  }
  const filter = document.getElementById('media-filter');
  const cards = [...document.querySelectorAll('#media-manager-grid .media-card')];
  const checks = cards.map(card => card.querySelector('.media-select input'));
  const form = document.getElementById('media-bulk-form');
  if (!form) return;
  const move = document.getElementById('media-move-selected');
  const remove = document.getElementById('media-delete-selected');
  const selected = () => checks.filter(c => c.checked && !c.closest('.media-card').hidden);
  const sync = () => {
    const count = selected().length;
    document.getElementById('media-count').textContent = `${count} ausgewählt`;
    move.disabled = remove.disabled = count === 0;
    document.getElementById('media-clear').disabled = count === 0;
    document.getElementById('media-select-all').disabled = !cards.some(c => !c.hidden);
    document.getElementById('media-count').textContent = count ? `${count} ausgewählt` : `${cards.filter(c=>!c.hidden).length} ${cards.filter(c=>!c.hidden).length === 1 ? 'Datei' : 'Dateien'}`;
    checks.forEach(c => c.closest('.media-card').classList.toggle('selected', c.checked));
  };
  checks.forEach(c => c.addEventListener('change', sync));
  filter?.addEventListener('input', () => {
    cards.forEach((card, i) => {
      card.hidden = !card.dataset.mediaName.includes(filter.value.toLowerCase());
      if (card.hidden) checks[i].checked = false;
    });
    sync();
  });
  document.getElementById('media-select-all').addEventListener('click', () => {
    checks.forEach(c => { c.checked = !c.closest('.media-card').hidden; }); sync();
  });
  document.getElementById('media-clear').addEventListener('click', () => { checks.forEach(c => c.checked = false); sync(); });
  const populate = () => {
    form.elements.selection.value = JSON.stringify(selected().map(c => c.value));
  };
  const target = form.elements.target_folder;
  const submit = document.getElementById('media-move-submit');
  const preview = document.getElementById('media-target-preview');
  const breadcrumb = form.querySelector('[data-media-target-breadcrumb]');
  const list = form.querySelector('[data-media-target-list]');
  const children = new Map();
  for (const option of target.options) {
    const path = option.value;
    if (!path) continue;
    const parent = path.split('/').slice(0, -1).join('/');
    if (!children.has(parent)) children.set(parent, []);
    children.get(parent).push(path);
  }
  const updateTarget = () => {
    submit.disabled = target.selectedIndex < 0 || target.value === form.elements.folder.value || !selected().length;
    preview.textContent = `Zielpfad: ${target.value || 'Hauptordner'}`;
  };
  const icon = classes => {
    const node = document.createElement('span');
    node.className = classes; node.setAttribute('aria-hidden', 'true');
    return node;
  };
  const folderButton = (label, path, classes, symbol, trailing = false) => {
    const button = document.createElement('button');
    button.type = 'button'; button.className = classes;
    if (symbol) button.append(icon(symbol));
    const text = document.createElement('span'); text.textContent = label; button.append(text);
    if (trailing) button.append(icon('hub-folder-chevron'));
    button.addEventListener('click', () => {
      target.value = path; renderFolders(); breadcrumb.lastElementChild?.focus();
    });
    return button;
  };
  const renderFolders = () => {
    const path = target.value;
    const parts = path ? path.split('/') : [];
    breadcrumb.replaceChildren(folderButton('Hauptordner', '', 'hub-folder-crumb', 'fa-solid fa-house'));
    parts.forEach((part, index) => breadcrumb.append(icon('hub-folder-chevron'), folderButton(part, parts.slice(0, index + 1).join('/'), 'hub-folder-crumb')));
    breadcrumb.lastElementChild.setAttribute('aria-current', 'location');
    list.replaceChildren();
    if (path) list.append(folderButton('Eine Ebene höher', parts.slice(0, -1).join('/'), 'hub-folder-row hub-folder-parent', 'fa-solid fa-arrow-turn-up'));
    for (const child of children.get(path) || []) list.append(folderButton(child.split('/').pop(), child, 'hub-folder-row', 'hub-nav-icon hub-nav-folder-icon', true));
    if (!children.get(path)?.length) {
      const empty = document.createElement('p'); empty.className = 'hub-folder-empty'; empty.textContent = 'Keine Unterordner'; list.append(empty);
    }
    list.scrollTop = 0; updateTarget();
  };
  document.querySelectorAll('[data-open-media]').forEach(button => button.addEventListener('click', () => {
    const dialog = document.getElementById(button.dataset.openMedia);
    if (['folder-dialog', 'folder-rename-dialog', 'folder-delete-dialog'].includes(dialog.id)) {
      const path = form.elements.folder.value;
      if (!path && dialog.id !== 'folder-dialog') return;
      const fields = dialog.querySelector('form').elements;
      if (dialog.id === 'folder-dialog') { fields.folder.value = path; fields.folder_name.value = ''; }
      else { fields.source_folder.value = path; if (fields.folder_name) fields.folder_name.value = path.split('/').pop(); }
      dialog.querySelector('[data-folder-current]').textContent = path || 'Hauptordner';
    }
    const menu = button.closest('.media-context');
    if (menu) menu.open = false;
    if (dialog.id === 'rename-dialog') {
      const renameForm = dialog.querySelector('form');
      renameForm.elements.file.value = button.dataset.mediaPath;
      renameForm.elements.target_name.value = button.dataset.mediaFilename;
      dialog.querySelector('[data-current-name]').textContent = button.dataset.mediaFilename;
    }
    if (dialog.id === 'move-dialog') {
      if (!selected().length) return;
      populate(); form.elements.operation.value = 'move';
      target.value = form.elements.folder.value; renderFolders();
    }
    dialog.showModal();
  }));
  document.querySelectorAll('[data-close-media]').forEach(b => b.addEventListener('click', () => b.closest('dialog').close()));
  remove.addEventListener('click', async () => {
    const count = selected().length;
    if (!count) return;
    const message = `${count} Medien endgültig löschen? Verwendete Dateien fehlen danach auf Wiki-Seiten.`;
    const ok = window.HomeHubFeedback ? await window.HomeHubFeedback.confirm(message,{title:'Medien löschen',confirmLabel:'Endgültig löschen'}) : confirm(message);
    if (!ok) return;
    populate(); form.elements.operation.value = 'delete';
    HTMLFormElement.prototype.submit.call(form);
  });
  form.addEventListener('submit', e => {
    updateTarget();
    if (submit.disabled) e.preventDefault();
    else populate();
  });
  const grid = document.getElementById('media-manager-grid');
  const setView = mode => {
    grid.classList.toggle('media-list', mode === 'list');
    document.getElementById('media-grid-view').setAttribute('aria-pressed', String(mode !== 'list'));
    document.getElementById('media-list-view').setAttribute('aria-pressed', String(mode === 'list'));
    try { localStorage.setItem('homehub-media-view', mode); } catch {}
  };
  let mode = 'grid'; try { mode = localStorage.getItem('homehub-media-view') || 'grid'; } catch {}
  setView(mode);
  document.getElementById('media-grid-view').addEventListener('click', () => setView('grid'));
  document.getElementById('media-list-view').addEventListener('click', () => setView('list'));
  document.querySelectorAll('[data-single-media]').forEach(b => b.addEventListener('click', () => {
    checks.forEach(c => c.checked = c.closest('.media-card') === b.closest('.media-card'));
    sync(); (b.dataset.singleMedia === 'move' ? move : remove).click();
  }));
  document.querySelectorAll('.media-context').forEach(menu => menu.addEventListener('toggle', () => {
    if (menu.open) document.querySelectorAll('.media-context[open]').forEach(other => { if (other !== menu) other.open = false; });
  }));
  document.addEventListener('click', e => document.querySelectorAll('.media-context[open]').forEach(menu => { if (!menu.contains(e.target)) menu.open = false; }));
  document.querySelectorAll('.folder-toggle').forEach(button => button.addEventListener('click', () => {
    const children = button.closest('.media-folder-row').nextElementSibling;
    const expanded = button.getAttribute('aria-expanded') === 'true';
    children.hidden = expanded;
    button.setAttribute('aria-expanded', String(!expanded));
    button.querySelector('i').className = 'fa-solid fa-chevron-' + (expanded ? 'right' : 'down');
    button.closest('.media-folder-row').querySelector('a i').className = 'fa-regular fa-folder' + (expanded ? '' : '-open');
  }));
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape') document.querySelectorAll('.media-context[open]').forEach(menu => { menu.open = false; menu.querySelector('summary').focus(); });
  });
  sync();
})();
