// Small progressive enhancements. Every form still works without JavaScript.
document.addEventListener('DOMContentLoaded', () => {
  // Dark mode switch (the layout's head script sets the theme before the first paint). The choice is kept in this browser.
  const root = document.documentElement;
  const themeButtons = document.querySelectorAll('[data-ep-theme]');
  const syncTheme = () => themeButtons.forEach((button) => button.setAttribute('aria-pressed', String(root.dataset.bsTheme === 'dark')));
  themeButtons.forEach((button) => {
    button.hidden = false;
    button.addEventListener('click', () => {
      root.dataset.bsTheme = root.dataset.bsTheme === 'dark' ? 'light' : 'dark';
      try { localStorage.setItem('ep-theme', root.dataset.bsTheme); } catch (e) { /* private mode: the switch still works for this page */ }
      syncTheme();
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
