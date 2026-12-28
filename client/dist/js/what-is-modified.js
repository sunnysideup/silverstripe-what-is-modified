(() => {
  // The CMS replaces forms without reloading the page, so listen on the document
  document.addEventListener('click', (event) => {
    const button = event.target.closest?.('[data-what-is-modified]');
    if (button && isDiffUrl(button.dataset.whatIsModified)) {
      event.preventDefault();
      open(button);
    }
  });

  // Only handle buttons that point to this module's dialog
  function isDiffUrl(url) {
    const { origin, pathname } = new URL(url, document.baseURI);
    return origin === window.location.origin && /\/what-is-modified\/diff\/[\w-]+\/\d+$/.test(pathname);
  }

  async function open(button) {
    const { whatIsModified: url, close, loading, error, unsaved } = button.dataset;
    const hasUnsavedEdits = button.closest('form')?.classList.contains('changed');

    const dialog = document.createElement('dialog');
    dialog.className = 'what-is-modified';
    dialog.setAttribute('aria-label', button.textContent.trim());

    const closeButton = document.createElement('button');
    closeButton.type = 'button';
    closeButton.className = 'what-is-modified__close btn btn-secondary font-icon-cancel btn--no-text';
    closeButton.setAttribute('aria-label', close);
    closeButton.title = close;

    const body = document.createElement('div');
    body.className = 'what-is-modified__body';
    body.setAttribute('aria-live', 'polite');
    body.textContent = loading;

    dialog.append(closeButton, body);
    document.body.append(dialog);

    const request = new AbortController();
    closeButton.addEventListener('click', () => dialog.close());
    // A click on the dialog element itself is a click on the backdrop
    dialog.addEventListener('click', (event) => event.target === dialog && dialog.close());
    dialog.addEventListener('close', () => {
      request.abort();
      dialog.remove();
    });
    dialog.showModal();

    try {
      const response = await fetch(url, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        signal: request.signal,
      });
      if (!response.ok || response.redirected) {
        throw new Error(`Unexpected response: ${response.status}`);
      }
      body.innerHTML = await response.text();
      if (hasUnsavedEdits) {
        const note = document.createElement('p');
        note.className = 'alert alert-warning';
        note.textContent = unsaved;
        body.prepend(note);
      }
    } catch (e) {
      if (e.name !== 'AbortError') {
        body.textContent = error;
      }
    }
  }
})();
