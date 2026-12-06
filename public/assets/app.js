document.addEventListener('DOMContentLoaded', () => {
  const form = document.querySelector('.location-form');
  if (!form) return;

  form.addEventListener('submit', (event) => {
    const input = form.querySelector('input[name="maps_url"]');
    if (!input || !input.value.trim()) {
      event.preventDefault();
      input?.focus();
      input?.setCustomValidity('Tempel tautan Google Maps terlebih dahulu.');
      input?.reportValidity();
      return;
    }
    input.setCustomValidity('');
    const button = form.querySelector('button[type="submit"]');
    const loading = form.querySelector('.loading-message');
    if (button) {
      button.disabled = true;
      const label = button.querySelector('[data-button-label]');
      if (label) label.textContent = 'Memeriksa tautan…';
    }
    if (loading) loading.hidden = false;
  });

  form.querySelector('input[name="maps_url"]')?.addEventListener('input', (event) => {
    event.currentTarget.setCustomValidity('');
  });
});
