// Small progressive enhancements. Every form still works without JavaScript.
document.addEventListener('DOMContentLoaded', () => {
  // Ask before destructive actions: <form data-confirm="Cancel this order?">
  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      if (!window.confirm(form.dataset.confirm)) {
        event.preventDefault();
      }
    });
  });

  // Stop double submits (e.g. clicking "Place order" twice).
  document.querySelectorAll('form').forEach((form) => {
    form.addEventListener('submit', (event) => {
      if (event.defaultPrevented) return;
      // Disable after the browser has read the form, so the clicked button's value is still sent.
      setTimeout(() => {
        form.querySelectorAll('button[type="submit"]').forEach((button) => {
          button.disabled = true;
        });
      }, 0);
    });
  });
});
