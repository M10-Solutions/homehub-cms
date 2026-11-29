/* Copyright (C) 2026 M10-Solutions
 * SPDX-License-Identifier: GPL-3.0-or-later */
document.addEventListener('DOMContentLoaded', () => {
  const dialog = document.getElementById('hub-chapter-export-dialog');
  const trigger = document.getElementById('hub-chapter-export-open');
  if (!dialog || !trigger) return;
  const form = dialog.querySelector('form');
  const options = form.querySelector('#hub-export-document-options');
  const syncOptions = () => {
    const visible = form.elements.scope.value === 'tree' && form.elements.format.value !== 'zip';
    options.hidden = !visible;
    options.disabled = !visible;
  };
  const select = form.elements.format;
  const label = form.querySelector('label[for="hub-export-format"]');
  const picker = document.createElement('div');
  picker.className = 'hub-export-picker';
  const button = document.createElement('button');
  button.type = 'button'; button.id = 'hub-export-format-button';
  button.className = 'hub-export-picker-button';
  button.setAttribute('aria-haspopup', 'listbox');
  button.setAttribute('aria-expanded', 'false');
  button.setAttribute('aria-controls', 'hub-export-format-list');
  button.setAttribute('aria-labelledby', 'hub-export-format-label hub-export-format-value');
  button.innerHTML = '<span id="hub-export-format-value"></span><i class="fa-solid fa-chevron-down" aria-hidden="true"></i>';
  const list = document.createElement('div');
  list.id = 'hub-export-format-list'; list.className = 'hub-export-picker-list';
  list.setAttribute('role', 'listbox'); list.setAttribute('aria-labelledby', 'hub-export-format-label'); list.hidden = true;
  const icons = {pdf:'fa-file-pdf', odt:'fa-file-lines', zip:'fa-file-zipper'};
  const rows = Array.from(select.options, option => {
    const row = document.createElement('div');
    row.setAttribute('role', 'option'); row.tabIndex = -1;
    row.className = 'hub-export-picker-option';
    const icon = document.createElement('i'); icon.className = 'fa-solid ' + icons[option.value]; icon.setAttribute('aria-hidden','true');
    const text = document.createElement('span'); text.textContent = option.text;
    const check = document.createElement('i'); check.className = 'fa-solid fa-check'; check.setAttribute('aria-hidden','true');
    row.append(icon,text,check); list.append(row);
    row.addEventListener('click', () => choose(option.value));
    return row;
  });
  function syncPicker() {
    button.querySelector('span').textContent = select.options[select.selectedIndex].text;
    rows.forEach((row,i) => row.setAttribute('aria-selected', String(i === select.selectedIndex)));
  }
  function closePicker(focus = false) {
    list.hidden = true; button.setAttribute('aria-expanded','false');
    if (focus) button.focus();
  }
  function openPicker() {
    list.hidden = false; button.setAttribute('aria-expanded','true'); rows[select.selectedIndex].focus();
  }
  function choose(value) {
    select.value = value; select.dispatchEvent(new Event('change',{bubbles:true})); closePicker(true);
  }
  button.addEventListener('click', () => list.hidden ? openPicker() : closePicker(true));
  button.addEventListener('keydown', e => { if (['ArrowDown','ArrowUp'].includes(e.key)) { e.preventDefault(); openPicker(); } });
  list.addEventListener('keydown', e => {
    const i = rows.indexOf(document.activeElement);
    if (['ArrowDown','ArrowUp','Home','End'].includes(e.key)) {
      e.preventDefault(); rows[e.key === 'Home' ? 0 : e.key === 'End' ? rows.length-1 : (i + (e.key === 'ArrowDown' ? 1 : -1) + rows.length) % rows.length].focus();
    } else if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); choose(select.options[i].value); }
    else if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); closePicker(true); }
    else if (e.key === 'Tab') { closePicker(true); }
  });
  picker.addEventListener('focusout', e => { if (!picker.contains(e.relatedTarget)) closePicker(); });
  dialog.addEventListener('click', e => { if (!picker.contains(e.target)) closePicker(); });
  dialog.addEventListener('close', () => closePicker());
  label.id = 'hub-export-format-label'; label.htmlFor = button.id;
  picker.append(button,list); select.after(picker); select.hidden = true;
  select.addEventListener('change', syncPicker); syncPicker();
  form.addEventListener('change', syncOptions);
  trigger.addEventListener('click', () => {
    form.reset();
    closePicker(); syncPicker();
    syncOptions();
    dialog.showModal();
  });
  syncOptions();
  dialog.querySelector('[data-chapter-export-close]')?.addEventListener('click', () => dialog.close());
  dialog.querySelector('form').addEventListener('submit', () => dialog.close());
  dialog.addEventListener('click', event => { if (event.target === dialog) dialog.close(); });
});
