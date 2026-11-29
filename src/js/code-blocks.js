/* Copyright (C) 2026 M10-Solutions
 * SPDX-License-Identifier: GPL-3.0-or-later */
(() => {
  async function copyText(value) {
    try {
      if (navigator.clipboard?.writeText) { await navigator.clipboard.writeText(value); return true; }
    } catch {}
    const previous = document.activeElement;
    const field = document.createElement('textarea');
    field.value = value; field.readOnly = true;
    field.style.cssText = 'position:fixed;left:0;top:0;opacity:0;pointer-events:none';
    (previous?.closest('dialog[open]') || document.body).append(field);
    try {
      field.focus({preventScroll:true}); field.select(); field.setSelectionRange(0, value.length);
      return document.execCommand('copy');
    } catch { return false; }
    finally { field.remove(); previous?.focus({preventScroll:true}); }
  }
  function enhance() {
    document.querySelectorAll('.markdown-content pre > code, .preview-code pre > code').forEach(code => {
      const pre = code.parentElement;
      if (pre.dataset.enhanced) return;
      pre.dataset.enhanced = '1';
      const match = code.className.match(/(?:^|\s)(?:language|lang)-([a-z0-9_+-]+)/i);
      const lang = match ? match[1].toLowerCase() : '';
      if (lang && window.Prism && Prism.languages[lang]) Prism.highlightElement(code);
      pre.classList.add('hub-code-block');
      const bar = document.createElement('div');
      bar.className = 'hub-code-toolbar';
      const title = document.createElement('span');
      title.textContent = lang ? lang.toUpperCase() : 'CODE';
      const copy = document.createElement('button');
      copy.type = 'button'; copy.className = 'hub-code-copy';
      copy.setAttribute('aria-label', 'Code kopieren');
      copy.innerHTML = '<i class="fa-regular fa-copy" aria-hidden="true"></i><span>Kopieren</span>';
      let timer;
      copy.addEventListener('click', async () => {
        const copied = await copyText(code.textContent);
        clearTimeout(timer);
        copy.querySelector('span').textContent = copied ? 'Kopiert' : 'Nicht möglich';
        timer = setTimeout(() => { copy.querySelector('span').textContent = 'Kopieren'; }, 1600);
      });
      bar.append(title, copy);
      pre.parentNode.insertBefore(bar, pre);
      pre.parentNode.classList.add('hub-code-wrap');
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', enhance);
  else enhance();
})();
