// Small progressive enhancements. Every form still works without JavaScript.
document.addEventListener('DOMContentLoaded', () => {
  // Dark mode switch (the layout's head script sets the theme before the first paint). The choice is kept in this browser.
  const root = document.documentElement;
  const themeButtons = document.querySelectorAll('[data-ep-theme]');
  const syncTheme = () => themeButtons.forEach((button) => button.setAttribute('aria-pressed', String(root.dataset.bsTheme === 'dark')));
  themeButtons.forEach((button) => {
    button.hidden = false;
    button.addEventListener('click', () => {
      const flip = () => {
        root.dataset.bsTheme = root.dataset.bsTheme === 'dark' ? 'light' : 'dark';
        try { localStorage.setItem('ep-theme', root.dataset.bsTheme); } catch (e) { /* private mode: the switch still works for this page */ }
        syncTheme();
      };
      if (!document.startViewTransition || matchMedia('(prefers-reduced-motion: reduce)').matches) { flip(); return; }
      // The new theme opens as a circle from the button.
      const box = button.getBoundingClientRect();
      const x = box.left + box.width / 2;
      const y = box.top + box.height / 2;
      const r = Math.hypot(Math.max(x, innerWidth - x), Math.max(y, innerHeight - y));
      root.classList.add('ep-theming');
      const switching = document.startViewTransition(flip);
      switching.ready.then(() => root.animate(
        { clipPath: [`circle(0 at ${x}px ${y}px)`, `circle(${r}px at ${x}px ${y}px)`] },
        { duration: 500, easing: 'cubic-bezier(0.2, 0.7, 0.2, 1)', pseudoElement: '::view-transition-new(root)' },
      )).catch(() => {});
      switching.finished.finally(() => root.classList.remove('ep-theming'));
    });
  });
  syncTheme();

  // Eye button on every password box: press to show the password, press again to hide it.
  document.querySelectorAll('input[type="password"]').forEach((input) => {
    const box = document.createElement('div');
    box.className = 'ep-pw';
    input.before(box);
    box.append(input);
    const eye = document.createElement('button');
    eye.type = 'button';
    eye.className = 'ep-pw-btn';
    eye.setAttribute('aria-label', 'Show password');
    eye.innerHTML = '<span class="ep-ico" aria-hidden="true"></span>';
    const show = (on) => {
      input.type = on ? 'text' : 'password';
      eye.setAttribute('aria-pressed', String(on));
      eye.firstChild.className = `ep-ico ${on ? 'i-eye-off' : 'i-eye'}`;
    };
    eye.addEventListener('click', () => show(input.type === 'password'));
    // Hide again on submit, so the browser never stores the password as plain text.
    input.form?.addEventListener('submit', () => show(false));
    show(false);
    box.append(eye);
  });

  // Demo account suggestions on /login. Chrome draws a long <datalist> beside the page, so show our own list under the box.
  const emailBox = document.querySelector('input[list="demo-accounts"]');
  if (emailBox) {
    const accounts = [...emailBox.list.options].map((option) => ({ email: option.value, who: option.label }));
    const list = document.createElement('ul');
    list.id = 'demo-accounts-list';
    list.className = 'ep-suggest';
    list.setAttribute('role', 'listbox');
    list.setAttribute('aria-label', 'Demo accounts');
    list.hidden = true;
    emailBox.removeAttribute('list');
    emailBox.setAttribute('role', 'combobox');
    emailBox.setAttribute('aria-autocomplete', 'list');
    emailBox.setAttribute('aria-controls', list.id);
    emailBox.setAttribute('aria-expanded', 'false');
    emailBox.parentElement.classList.add('ep-suggest-box');
    emailBox.after(list);
    let shown = [];
    let active = -1;
    const close = () => {
      list.hidden = true;
      active = -1;
      emailBox.setAttribute('aria-expanded', 'false');
      emailBox.removeAttribute('aria-activedescendant');
    };
    const render = () => {
      const typed = emailBox.value.trim().toLowerCase();
      shown = accounts.filter((a) => `${a.email} ${a.who}`.toLowerCase().includes(typed) && a.email !== emailBox.value);
      list.replaceChildren(...shown.map((a, i) => {
        const item = document.createElement('li');
        item.id = `demo-account-${i}`;
        item.dataset.i = String(i);
        item.setAttribute('role', 'option');
        item.setAttribute('aria-selected', String(i === active));
        const who = document.createElement('small');
        who.textContent = a.who;
        item.append(a.email, who);
        return item;
      }));
      if (shown.length === 0) { close(); return; }
      list.hidden = false;
      emailBox.setAttribute('aria-expanded', 'true');
      if (active >= 0) {
        emailBox.setAttribute('aria-activedescendant', `demo-account-${active}`);
        document.getElementById(`demo-account-${active}`).scrollIntoView({ block: 'nearest' });
      } else {
        emailBox.removeAttribute('aria-activedescendant');
      }
    };
    const pick = (account) => {
      emailBox.value = account.email;
      close();
      document.getElementById('password')?.focus();
    };
    emailBox.addEventListener('focus', () => { active = -1; render(); });
    emailBox.addEventListener('input', () => { active = -1; render(); });
    emailBox.addEventListener('blur', close);
    list.addEventListener('mousedown', (event) => event.preventDefault()); // keep focus in the box while clicking
    list.addEventListener('click', (event) => {
      const item = event.target.closest('li');
      if (item) pick(shown[Number(item.dataset.i)]);
    });
    emailBox.addEventListener('keydown', (event) => {
      if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
        event.preventDefault();
        if (list.hidden) { render(); if (list.hidden) return; }
        const n = shown.length;
        active = event.key === 'ArrowDown' ? (active + 1) % n : (active <= 0 ? n - 1 : active - 1);
        render();
      } else if (event.key === 'Enter' && !list.hidden && active >= 0) {
        event.preventDefault();
        pick(shown[active]);
      } else if (event.key === 'Escape' && !list.hidden) {
        event.preventDefault();
        close();
      }
    });
  }

  // Spotlight search bar: the glow follows the mouse across it (CSS draws it from --mx/--my).
  document.querySelectorAll('.ep-search').forEach((bar) => bar.addEventListener('pointermove', (event) => {
    const box = bar.getBoundingClientRect();
    bar.style.setProperty('--mx', `${event.clientX - box.left}px`);
    bar.style.setProperty('--my', `${event.clientY - box.top}px`);
  }));

  // Magnetic cursor on every page: a ring follows the pointer and snaps around the hovered button, and the button
  // leans toward the pointer. Mouse only; skipped for reduced motion. The real cursor stays visible.
  const magnets = document.querySelectorAll('.btn');
  if (magnets.length && matchMedia('(hover: hover) and (pointer: fine) and (prefers-reduced-motion: no-preference)').matches) {
    const ring = document.createElement('div');
    ring.className = 'ep-cursor';
    ring.setAttribute('aria-hidden', 'true');
    document.body.append(ring);
    let x = 0; let y = 0; let rx = 0; let ry = 0; let rw = 28; let rh = 28;
    let hovered = null;
    let running = false;
    const centre = (b) => {
      const r = b.getBoundingClientRect();
      // Minus the button's current lean (mid-transition too), so the ring and the lean aim at its resting centre.
      const [mx = 0, my = 0] = (getComputedStyle(b).translate.match(/-?[\d.]+/g) || []).map(Number);
      return { cx: r.left + r.width / 2 - mx, cy: r.top + r.height / 2 - my, w: r.width, h: r.height };
    };
    const tick = () => {
      let tx = x; let ty = y; let tw = 28; let th = 28;
      if (hovered) {
        const c = centre(hovered);
        tx = c.cx + (x - c.cx) * 0.15;
        ty = c.cy + (y - c.cy) * 0.15;
        tw = c.w + 10;
        th = c.h + 10;
      }
      rx += (tx - rx) * 0.22; ry += (ty - ry) * 0.22; rw += (tw - rw) * 0.22; rh += (th - rh) * 0.22;
      ring.style.width = `${rw}px`;
      ring.style.height = `${rh}px`;
      ring.style.transform = `translate(${rx - rw / 2}px, ${ry - rh / 2}px)`;
      // Stop once the ring has caught up; the next pointer move starts it again.
      running = Math.abs(tx - rx) + Math.abs(ty - ry) + Math.abs(tw - rw) + Math.abs(th - rh) > 0.5;
      if (running) requestAnimationFrame(tick);
    };
    const kick = () => { if (!running) { running = true; requestAnimationFrame(tick); } };
    document.addEventListener('pointermove', (event) => {
      if (event.pointerType !== 'mouse') return;
      if (!ring.classList.contains('on')) { rx = event.clientX; ry = event.clientY; }
      x = event.clientX; y = event.clientY;
      ring.classList.add('on');
      kick();
    }, { passive: true });
    document.documentElement.addEventListener('mouseleave', () => ring.classList.remove('on'));
    magnets.forEach((button) => {
      button.addEventListener('pointerenter', () => { hovered = button; ring.classList.add('snap'); kick(); });
      button.addEventListener('pointerleave', () => {
        hovered = null;
        ring.classList.remove('snap');
        button.style.translate = '';
        kick();
      });
      button.addEventListener('pointermove', (event) => {
        const c = centre(button);
        // Capped, and less for small buttons, so a button in a table row never runs into its neighbour.
        const cap = (v, max) => Math.max(-max, Math.min(max, v));
        const lean = [cap((event.clientX - c.cx) * 0.2, Math.min(10, c.w * 0.06)), cap((event.clientY - c.cy) * 0.3, Math.min(6, c.h * 0.15))];
        button.style.translate = `${lean[0]}px ${lean[1]}px`;
      });
    });
  }

  // File preview: a <div data-file-preview hidden> in a form shows the chosen file: a saved one from
  // <select name="document_id"> (<option data-src data-type>), or a new one from the device before upload
  // (opened with its eye button, [data-preview-name]). Call with only the box to hide it.
  const syncEyes = (box) => {
    box.closest('form')?.querySelectorAll('[data-preview-name]').forEach((eye) => {
      const on = !box.hidden && eye.dataset.previewName === box.dataset.name;
      eye.setAttribute('aria-pressed', String(on));
      eye.firstChild.className = `ep-ico ${on ? 'i-eye-off' : 'i-eye'}`;
    });
  };
  const showPreview = (box, src, type, name) => {
    if (box.dataset.blob) URL.revokeObjectURL(box.dataset.blob);
    delete box.dataset.blob;
    box.dataset.name = name ?? '';
    box.hidden = !type;
    if (!type) { box.replaceChildren(); syncEyes(box); return; }
    let view;
    if (type === 'pdf' || type === 'jpg' || type === 'png') {
      view = document.createElement(type === 'pdf' ? 'iframe' : 'img');
      view.className = type === 'pdf' ? 'preview-frame' : 'preview-img';
      view.setAttribute(type === 'pdf' ? 'title' : 'alt', `Preview of ${name}`);
      view.src = src;
      if (src.startsWith('blob:')) box.dataset.blob = src;
    } else {
      view = document.createElement('p');
      view.className = 'small mb-0';
      view.textContent = `${name}: Word files can't be previewed in the browser.`;
    }
    box.replaceChildren(view);
    syncEyes(box);
  };
  const previewNewFile = (box, file) => {
    const type = { 'application/pdf': 'pdf', 'image/jpeg': 'jpg', 'image/png': 'png' }[file.type] ?? 'docx';
    showPreview(box, type === 'docx' ? '' : URL.createObjectURL(file), type, file.name);
  };
  document.querySelectorAll('[data-file-preview]').forEach((box) => {
    const select = box.closest('form')?.querySelector('select[name="document_id"]');
    if (!select) return;
    const update = () => {
      const option = select.selectedOptions[0];
      if (option?.dataset.src) showPreview(box, option.dataset.src, option.dataset.type, option.textContent.trim());
      else showPreview(box);
    };
    select.addEventListener('change', update);
    update(); // a file chosen before a failed submit
  });

  // Multi-file boxes: each "Choose files" adds to the chosen files instead of replacing them, with a Remove button per file
  // (and an eye button that opens and closes its preview when the form has a [data-file-preview] box).
  // <input type="file" multiple data-max-files="5">. Without JavaScript, files picked together in one go still work.
  document.querySelectorAll('input[type="file"][multiple]').forEach((input) => {
    if (typeof DataTransfer !== 'function') return;
    const max = Number(input.dataset.maxFiles) || Infinity;
    const box = input.form?.querySelector('[data-file-preview]');
    let kept = new DataTransfer();
    const list = document.createElement('ul');
    list.className = 'list-unstyled small mt-2 mb-0';
    input.after(list);
    const same = (a, b) => a.name === b.name && a.size === b.size && a.lastModified === b.lastModified;
    const render = (dropped = 0) => {
      input.files = kept.files;
      const items = [...kept.files].map((file, i) => {
        const item = document.createElement('li');
        item.className = 'd-flex align-items-center gap-2 py-1 border-bottom';
        const name = document.createElement('span');
        name.className = 'text-truncate';
        name.textContent = `${file.name} · ${file.size < 1048576 ? `${Math.ceil(file.size / 1024)} KB` : `${(file.size / 1048576).toFixed(1)} MB`}`;
        const remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'btn btn-link btn-sm p-0';
        remove.textContent = 'Remove';
        remove.setAttribute('aria-label', `Remove ${file.name}`);
        remove.addEventListener('click', () => {
          const next = new DataTransfer();
          [...kept.files].forEach((f, j) => { if (j !== i) next.items.add(f); });
          kept = next;
          if (box && box.dataset.name === file.name) showPreview(box);
          render();
          input.focus();
        });
        const actions = [remove];
        if (box) {
          const eye = document.createElement('button');
          eye.type = 'button';
          eye.className = 'btn btn-link btn-sm ep-eye';
          eye.dataset.previewName = file.name;
          eye.title = 'Preview';
          eye.setAttribute('aria-label', `Preview ${file.name}`);
          eye.innerHTML = '<span class="ep-ico i-eye" aria-hidden="true"></span>';
          eye.addEventListener('click', () => {
            if (eye.getAttribute('aria-pressed') === 'true') { showPreview(box); return; }
            previewNewFile(box, file);
            box.scrollIntoView({ block: 'start', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
          });
          actions.unshift(eye);
        }
        actions[0].classList.add('ms-auto');
        item.append(name, ...actions);
        return item;
      });
      if (dropped > 0) {
        const note = document.createElement('li');
        note.className = 'text-danger py-1';
        note.setAttribute('role', 'alert');
        note.textContent = `Up to ${max} files at a time: ${dropped} file(s) not added.`;
        items.push(note);
      }
      list.replaceChildren(...items);
      if (box) syncEyes(box);
    };
    input.addEventListener('change', () => {
      const next = new DataTransfer();
      [...kept.files].forEach((f) => next.items.add(f));
      let dropped = 0;
      [...input.files].forEach((file) => {
        if ([...next.files].some((f) => same(f, file))) return; // chosen already
        if (next.files.length < max) next.items.add(file); else dropped += 1;
      });
      kept = next;
      render(dropped);
    });
  });

  // Print options: <select data-spec-split> (each <option data-spec='{"size":…,"type":…,"color":…,"sides":…}' data-price>)
  // becomes four pickers. Each lists only what the shop sells with the choices before it. The original select stays
  // in the form, hidden, and still sends the chosen option; without JavaScript it shows as one list.
  document.querySelectorAll('select[data-spec-split]').forEach((select) => {
    const fields = [['size', 'Size'], ['type', 'Paper type'], ['color', 'Color'], ['sides', 'Sides']];
    const combos = [...select.options].map((option) => ({ option, ...JSON.parse(option.dataset.spec) }));
    const label = select.labels[0];
    if (!combos.length || !label) return;
    const row = document.createElement('div');
    row.className = 'row g-2 mb-2';
    const price = document.createElement('div');
    price.className = 'form-text mt-0 mb-2';
    price.setAttribute('aria-live', 'polite');
    const pickers = fields.map(([key, text], i) => {
      const col = document.createElement('div');
      col.className = 'col-6 col-md-3';
      const picker = document.createElement('select');
      picker.className = select.className.replace(/\bmb-\d\b/, '');
      picker.id = `${select.id}-${key}`;
      const name = document.createElement('label');
      name.className = label.className;
      name.htmlFor = picker.id;
      name.textContent = text;
      col.append(name, picker);
      row.append(col);
      picker.addEventListener('change', () => fill(i + 1));
      return picker;
    });
    // Rebuilds the pickers from `from` on. A picker keeps its value (or takes want's) while it is still on offer.
    const fill = (from, want = {}) => {
      for (let i = from; i < fields.length; i += 1) {
        const key = fields[i][0];
        const matching = combos.filter((c) => fields.slice(0, i).every(([k], j) => c[k] === pickers[j].value));
        const values = [...new Set(matching.map((c) => c[key]))];
        const keep = want[key] ?? pickers[i].value;
        pickers[i].replaceChildren(...values.map((v) => new Option(v, v)));
        pickers[i].value = values.includes(keep) ? keep : values[0];
      }
      const chosen = combos.find((c) => fields.every(([k], j) => c[k] === pickers[j].value));
      select.value = chosen.option.value;
      price.textContent = `${chosen.option.dataset.price} per page`;
    };
    fill(0, combos.find((c) => c.option.selected) ?? combos[0]);
    label.hidden = true;
    select.hidden = true;
    select.after(row, price);
  });

  // Ask before destructive actions: <form data-confirm="Cancel this order?">
  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      if (!window.confirm(form.dataset.confirm)) {
        event.preventDefault();
      }
    });
  });

  // Skeleton while the next page loads. The 150 ms delay keeps fast pages from flashing.
  const main = document.querySelector('.ep-main');
  const status = document.getElementById('ep-loading');
  let timer = 0;
  const showSkeleton = () => {
    if (!main || !status) return;
    clearTimeout(timer);
    timer = setTimeout(() => {
      main.setAttribute('aria-busy', 'true');
      main.setAttribute('aria-hidden', 'true');
      main.inert = true;
      // VoiceOver skips a repeat of the same message, so make a repeat differ.
      status.textContent = status.textContent === 'Loading…' ? 'Loading… ' : 'Loading…';
    }, 150);
  };
  // The Back button can restore this page from memory, skeleton and all.
  window.addEventListener('pageshow', (event) => {
    if (!event.persisted || !main || !status) return;
    clearTimeout(timer);
    main.removeAttribute('aria-busy');
    main.removeAttribute('aria-hidden');
    main.inert = false;
    status.textContent = '';
  });
  document.addEventListener('click', (event) => {
    const link = event.target.closest('a[href]');
    if (!link || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    if (link.target === '_blank' || link.hasAttribute('download') || link.hasAttribute('data-bs-toggle')) return;
    const to = new URL(link.href, location.href);
    if (to.origin !== location.origin) return;
    if (to.pathname.includes('/files/')) return; // file views and downloads do not leave the page
    if (to.hash && to.pathname === location.pathname && to.search === location.search) return;
    showSkeleton();
  });

  // A click anywhere on a table row with an a.row-link opens that link. The row's own
  // buttons, forms, menus and links keep their clicks, and selecting text opens nothing.
  document.addEventListener('click', (event) => {
    const link = event.target.closest('tr')?.querySelector('a.row-link');
    if (!link || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    if (event.target.closest('a, button, input, select, textarea, label, form, .dropdown-menu')) return;
    if (getSelection().toString() !== '') return;
    link.click();
  });

  // Stop double submits (e.g. clicking "Place order" twice).
  document.querySelectorAll('form').forEach((form) => {
    form.addEventListener('submit', (event) => {
      if (event.defaultPrevented) return;
      if (form.target !== '_blank') showSkeleton();
      // Disable after the browser has read the form, so the clicked button's value is still sent.
      setTimeout(() => {
        form.querySelectorAll('button[type="submit"]').forEach((button) => {
          button.disabled = true;
        });
      }, 0);
    });
  });
});
