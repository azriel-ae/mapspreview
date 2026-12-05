document.addEventListener('DOMContentLoaded', () => {
  const form = document.querySelector('.location-form');
  if (form) {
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
    form.querySelector('input[name="maps_url"]')?.addEventListener('input', (event) => event.currentTarget.setCustomValidity(''));
  }

  const loadButton = document.querySelector('#load-google-photos');
  const results = document.querySelector('#google-photo-results');
  const toolbar = document.querySelector('#gallery-controls');
  const grid = document.querySelector('#google-photo-grid');
  const filter = document.querySelector('#photo-filter');
  const sort = document.querySelector('#photo-sort');
  const selectAll = document.querySelector('#select-all-photos');
  const selectedCount = document.querySelector('#selection-count');
  const visibleCount = document.querySelector('#visible-photo-count');
  const noMatches = document.querySelector('#no-filter-results');
  const resultState = document.querySelector('#gallery-result-state');
  const initialState = document.querySelector('#initial-gallery-state');
  const preview = document.querySelector('#photo-preview-dialog');
  const previewImage = document.querySelector('#photo-preview-image');
  const previewCaption = document.querySelector('#photo-preview-caption');

  const photoCards = () => grid ? [...grid.querySelectorAll('[data-photo-card]')] : [];
  const visibleCards = () => photoCards().filter((card) => !card.hidden);

  const refreshSelection = () => {
    if (!grid) return;
    const cards = photoCards();
    const visible = visibleCards();
    const selected = cards.filter((card) => card.querySelector('[data-photo-select]')?.checked);
    if (selectedCount) selectedCount.textContent = selected.length ? `${selected.length} dipilih · hanya untuk peninjauan` : 'Belum ada foto dipilih';
    if (selectAll) {
      const checkedVisible = visible.filter((card) => card.querySelector('[data-photo-select]')?.checked).length;
      selectAll.checked = visible.length > 0 && checkedVisible === visible.length;
      selectAll.indeterminate = checkedVisible > 0 && checkedVisible < visible.length;
      selectAll.disabled = visible.length === 0;
    }
    if (visibleCount) visibleCount.textContent = String(visible.length);
    if (noMatches) noMatches.hidden = visible.length > 0 || cards.length === 0;
    cards.forEach((card) => card.classList.toggle('is-selected', Boolean(card.querySelector('[data-photo-select]')?.checked)));
  };

  const refreshGallery = () => {
    if (!grid) return;
    const query = (filter?.value || '').trim().toLocaleLowerCase('id');
    const mode = sort?.value || 'source';
    const ordered = photoCards().sort((a, b) => {
      if (mode === 'attribution') return (a.dataset.attribution || '').localeCompare(b.dataset.attribution || '', 'id');
      return Number(a.dataset.sourceOrder || 0) - Number(b.dataset.sourceOrder || 0);
    });
    ordered.forEach((card) => {
      card.hidden = !`${card.dataset.search || ''} ${card.dataset.attribution || ''}`.toLocaleLowerCase('id').includes(query);
      grid.append(card);
    });
    refreshSelection();
  };

  filter?.addEventListener('input', refreshGallery);
  sort?.addEventListener('change', refreshGallery);
  selectAll?.addEventListener('change', () => {
    visibleCards().forEach((card) => {
      const checkbox = card.querySelector('[data-photo-select]');
      if (checkbox) checkbox.checked = selectAll.checked;
    });
    refreshSelection();
  });
  grid?.addEventListener('change', (event) => {
    if (event.target instanceof HTMLInputElement && event.target.matches('[data-photo-select]')) refreshSelection();
  });
  grid?.addEventListener('click', (event) => {
    const link = event.target instanceof Element ? event.target.closest('[data-preview-link]') : null;
    if (!link || !(preview instanceof HTMLDialogElement) || !preview.showModal || !(previewImage instanceof HTMLImageElement)) return;
    event.preventDefault();
    const image = link.querySelector('img');
    if (!(image instanceof HTMLImageElement)) return;
    previewImage.src = image.currentSrc || image.src;
    previewImage.alt = image.alt;
    if (previewCaption) previewCaption.textContent = link.dataset.caption || image.alt;
    preview.showModal();
  });
  preview?.addEventListener('click', (event) => {
    if (event.target === preview) preview.close();
  });
  preview?.addEventListener('close', () => {
    if (previewImage instanceof HTMLImageElement) previewImage.removeAttribute('src');
  });

  const showNotice = (className, text) => {
    if (!results) return;
    const notice = document.createElement('p');
    notice.className = className;
    notice.textContent = text;
    if (grid && grid.parentElement === results) results.insertBefore(notice, grid);
    else results.append(notice);
  };

  const renderAttribution = (footer, item) => {
    const mapLink = document.createElement('a');
    mapLink.className = 'photo-source-link';
    mapLink.href = item.source_url;
    mapLink.target = '_blank';
    mapLink.rel = 'noopener noreferrer';
    mapLink.textContent = 'Sumber: Google Maps';
    footer.append(mapLink);
    if (!Array.isArray(item.attributions)) return;
    item.attributions.forEach((author) => {
      if (!author || typeof author.name !== 'string') return;
      const label = document.createElement('span');
      label.className = 'photo-author-name';
      label.textContent = author.name;
      if (typeof author.url === 'string') {
        const authorLink = document.createElement('a');
        authorLink.href = author.url;
        authorLink.target = '_blank';
        authorLink.rel = 'noopener noreferrer';
        authorLink.append(label);
        footer.append(authorLink);
      } else {
        footer.append(label);
      }
    });
  };

  const renderPhotos = (payload) => {
    if (!results || !grid || !Array.isArray(payload.photos)) return;
    initialState?.remove();
    results.querySelectorAll('.google-photo-notice,.gallery-empty,.google-photo-error,.loading-notice,.photo-skeletons').forEach((node) => node.remove());
    grid.replaceChildren();
    const notice = document.createElement('p');
    notice.className = 'google-photo-notice';
    notice.textContent = payload.notice || 'Foto Places API ditampilkan sementara.';
    results.insertBefore(notice, grid);
    if (payload.photos.length === 0) {
      showNotice('gallery-empty', 'Places API tidak mengembalikan foto untuk lokasi ini. Tidak ada foto contoh yang ditampilkan.');
      if (resultState) resultState.textContent = 'Places API tidak mengembalikan foto';
      if (toolbar) toolbar.hidden = true;
      refreshSelection();
      return;
    }

    payload.photos.forEach((item, index) => {
      if (!item || typeof item.image_url !== 'string' || typeof item.source_url !== 'string') return;
      const card = document.createElement('article');
      card.className = 'photo-card';
      card.dataset.photoCard = '';
      const attributionNames = Array.isArray(item.attributions)
        ? item.attributions.map((author) => (author && typeof author.name === 'string' ? author.name : '')).filter(Boolean)
        : [];
      card.dataset.sourceOrder = String(index);
      card.dataset.attribution = attributionNames.join(' ');
      card.dataset.search = `foto ${index + 1} places google`;
      card.dataset.downloadEligible = item.download_eligible === true ? 'true' : 'false';

      const selectLabel = document.createElement('label');
      selectLabel.className = 'photo-select';
      const checkbox = document.createElement('input');
      checkbox.type = 'checkbox';
      checkbox.dataset.photoSelect = '';
      checkbox.setAttribute('aria-label', `Pilih foto ${index + 1} untuk ditinjau`);
      const selectText = document.createElement('span');
      selectText.textContent = 'Pilih';
      selectLabel.append(checkbox, selectText);

      const link = document.createElement('a');
      link.className = 'photo-preview-link';
      link.href = item.image_url;
      link.target = '_blank';
      link.rel = 'noopener noreferrer';
      link.dataset.previewLink = '';
      link.dataset.caption = `Foto Places API ${index + 1}`;
      link.setAttribute('aria-label', `Perbesar foto Places API ${index + 1}`);
      const image = document.createElement('img');
      image.src = item.image_url;
      image.alt = `Foto terkait lokasi dari Places API, item ${index + 1}`;
      image.loading = 'lazy';
      image.referrerPolicy = 'no-referrer';
      image.addEventListener('error', () => {
        card.classList.add('photo-unavailable');
        const failed = document.createElement('span');
        failed.className = 'photo-unavailable-label';
        failed.textContent = 'Pratinjau gambar tidak tersedia.';
        link.replaceChildren(failed);
      }, { once: true });
      link.append(image);

      const footer = document.createElement('footer');
      footer.className = 'photo-attribution';
      renderAttribution(footer, item);
      const rights = document.createElement('span');
      rights.className = 'display-only-label';
      rights.textContent = 'Tampil saja · tidak dapat diunduh';
      footer.append(rights);
      card.append(selectLabel, link, footer);
      grid.append(card);
    });
    if (resultState) resultState.textContent = `${grid.children.length} foto diterima dari Places API`;
    if (toolbar) toolbar.hidden = grid.children.length === 0;
    refreshGallery();
  };

  loadButton?.addEventListener('click', async () => {
    if (!(loadButton instanceof HTMLButtonElement) || !(results instanceof HTMLElement)) return;
    loadButton.disabled = true;
    loadButton.textContent = 'Meminta foto…';
    results.setAttribute('aria-busy', 'true');
    initialState?.remove();
    results.querySelectorAll('.google-photo-notice,.gallery-empty,.google-photo-error,.loading-notice,.photo-skeletons').forEach((node) => node.remove());
    grid?.replaceChildren();
    if (toolbar) toolbar.hidden = true;
    if (resultState) resultState.textContent = 'Permintaan foto sedang diproses';
    const status = document.createElement('p');
    status.className = 'loading-notice';
    status.textContent = 'Meminta data foto dari Places API lalu menyiapkannya untuk ditampilkan sementara.';
    if (grid && grid.parentElement === results) results.insertBefore(status, grid);
    else results.append(status);
    const skeleton = document.createElement('div');
    skeleton.className = 'photo-skeletons';
    skeleton.setAttribute('aria-hidden', 'true');
    for (let index = 0; index < 3; index += 1) {
      const block = document.createElement('span');
      block.className = 'photo-skeleton';
      skeleton.append(block);
    }
    if (grid && grid.parentElement === results) results.insertBefore(skeleton, grid);
    else results.append(skeleton);
    try {
      const body = new URLSearchParams({ project_id: loadButton.dataset.projectId || '' });
      const response = await fetch('/maps-photos', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8', 'X-CSRF-Token': loadButton.dataset.csrf || '' },
        body,
        cache: 'no-store',
      });
      const payload = await response.json();
      if (!response.ok || payload.status !== 'ok') throw new Error(payload.message || 'Foto Places belum tersedia.');
      renderPhotos(payload);
    } catch (error) {
      results.querySelectorAll('.google-photo-notice,.gallery-empty,.google-photo-error,.loading-notice,.photo-skeletons').forEach((node) => node.remove());
      initialState?.remove();
      grid?.replaceChildren();
      if (resultState) resultState.textContent = 'Foto belum tersedia';
      showNotice('google-photo-error', error instanceof Error ? error.message : 'Foto Places belum dapat dimuat.');
    } finally {
      results.setAttribute('aria-busy', 'false');
      loadButton.disabled = false;
      loadButton.textContent = 'Coba muat lagi';
    }
  });
});
