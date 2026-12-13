() => {
  function init() {
    const tabs   = Array.from(document.querySelectorAll('.pf-tab[data-tab]'));
    const panels = Array.from(document.querySelectorAll('.pf-panel'));

    if (tabs.length === 0 || panels.length === 0) {
      return;
    }

    const validTabNames = new Set(tabs.map((t) => t.dataset.tab));

    function activateTab(name) {
      const target = tabs.find((t) => t.dataset.tab === name) || tabs[0];
      if (!target) return;

      tabs.forEach((tab) => {
        const isActive = tab === target;
        tab.classList.toggle('pf-tab--active', isActive);
        tab.setAttribute('aria-selected', String(isActive));
        tab.tabIndex = isActive ? 0 : -1;
      });

      panels.forEach((panel) => {
        const shouldHide = panel.id !== `tab-${target.dataset.tab}`;
        panel.classList.toggle('pf-panel--hidden', shouldHide);
      });
    }

    tabs.forEach((tab) => {
      tab.addEventListener('click', () => {
        const name = tab.dataset.tab || 'personal';
        activateTab(name);
        const nextHash = `#${name}`;
        if (window.location.hash !== nextHash) {
          window.history.replaceState(null, '', nextHash);
        }
      });
    });

    // Activate from URL hash on load
    const hashName = window.location.hash.replace('#', '');
    if (validTabNames.has(hashName)) {
      activateTab(hashName);
    }

    window.addEventListener('hashchange', () => {
      const name = window.location.hash.replace('#', '');
      if (validTabNames.has(name)) {
        activateTab(name);
      }
    });

    // ── Edit profile ──────────────────────────────────────────
    const editBtn       = document.getElementById('editProfileBtn');
    const cancelBtn     = document.getElementById('cancelEditBtn');
    const viewMode      = document.getElementById('viewMode');
    const editMode      = document.getElementById('editMode');
    const editableFields = editMode
      ? Array.from(editMode.querySelectorAll('input[name]'))
      : [];

    function showEdit() {
      viewMode?.setAttribute('hidden', '');
      editMode?.removeAttribute('hidden');
      if (editBtn) editBtn.hidden = true;
      const nameField = editMode?.querySelector('#edit_full_name');
      if (nameField instanceof HTMLInputElement) {
        nameField.focus();
        nameField.setSelectionRange(nameField.value.length, nameField.value.length);
      }
    }

    function hideEdit(resetValues) {
      if (resetValues) {
        editableFields.forEach((input) => {
          if (input instanceof HTMLInputElement && typeof input.dataset.original === 'string') {
            input.value = input.dataset.original;
          }
        });
      }
      editMode?.setAttribute('hidden', '');
      viewMode?.removeAttribute('hidden');
      if (editBtn) {
        editBtn.hidden = false;
        editBtn.focus();
      }
    }

    editBtn?.addEventListener('click', showEdit);
    cancelBtn?.addEventListener('click', () => hideEdit(true));

    if (document.body.dataset.profileEdit === 'open') {
      activateTab('personal');
      showEdit();
    }
  }

  // Run after DOM is ready whether the script is deferred, async, or inline.
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
