/* XPanel's layout layer for Adminer. Adminer's own PHP and forms stay intact. */
(() => {
  function mountStickyTableHead(content) {
    const overlay = document.createElement('div');
    overlay.className = 'xp-adminer-sticky-table-head';
    overlay.setAttribute('aria-hidden', 'true');
    document.body.appendChild(overlay);
    let activeTable = null;
    let cloneTable = null;
    let frame = 0;

    const rebuild = (table) => {
      const sourceHead = table.tHead;
      const sourceCells = [...(sourceHead?.rows[0]?.cells || [])];
      if (!sourceCells.length) return;
      cloneTable = document.createElement('table');
      cloneTable.className = table.className;
      cloneTable.style.width = `${table.getBoundingClientRect().width}px`;
      const cloneHead = sourceHead.cloneNode(true);
      [...cloneHead.rows[0].cells].forEach((cell, index) => {
        cell.style.width = `${sourceCells[index].getBoundingClientRect().width}px`;
      });
      cloneHead.querySelectorAll('[id]').forEach((node) => node.removeAttribute('id'));
      cloneHead.querySelectorAll('a, button, input, select').forEach((node) => { node.tabIndex = -1; });
      cloneTable.appendChild(cloneHead);
      overlay.replaceChildren(cloneTable);
      activeTable = table;
    };

    const update = () => {
      frame = 0;
      const contentRect = content.getBoundingClientRect();
      const top = contentRect.top + content.clientTop;
      const table = [...content.querySelectorAll('.scrollable table')].find((candidate) => {
        const head = candidate.tHead;
        if (!head) return false;
        const headRect = head.getBoundingClientRect();
        const tableRect = candidate.getBoundingClientRect();
        return headRect.bottom <= top && tableRect.bottom > top + headRect.height;
      });
      if (!table) {
        overlay.style.display = 'none';
        return;
      }
      const wrapper = table.closest('.scrollable');
      if (table !== activeTable || !cloneTable || Math.abs(cloneTable.getBoundingClientRect().width - table.getBoundingClientRect().width) > 1) {
        rebuild(table);
      }
      const wrapperRect = wrapper.getBoundingClientRect();
      const headHeight = table.tHead.getBoundingClientRect().height;
      overlay.style.left = `${wrapperRect.left}px`;
      overlay.style.top = `${top}px`;
      overlay.style.width = `${Math.min(wrapperRect.width, table.getBoundingClientRect().width)}px`;
      overlay.style.height = `${headHeight}px`;
      cloneTable.style.transform = `translateX(${-wrapper.scrollLeft}px)`;
      const originalChecks = table.tHead.querySelectorAll('input[type="checkbox"]');
      cloneTable.tHead.querySelectorAll('input[type="checkbox"]').forEach((check, index) => {
        check.checked = originalChecks[index]?.checked || false;
      });
      overlay.style.display = 'block';
    };
    const schedule = () => {
      if (!frame) frame = requestAnimationFrame(update);
    };
    overlay.addEventListener('click', (event) => {
      const checkbox = event.target.closest('input[type="checkbox"]');
      if (!checkbox || !activeTable) return;
      const index = [...overlay.querySelectorAll('input[type="checkbox"]')].indexOf(checkbox);
      const original = activeTable.tHead.querySelectorAll('input[type="checkbox"]')[index];
      if (!original) return;
      event.preventDefault();
      event.stopPropagation();
      original.click();
      checkbox.checked = original.checked;
    });
    content.addEventListener('scroll', schedule, true);
    window.addEventListener('resize', () => { activeTable = null; schedule(); });
    new MutationObserver(schedule).observe(content, { childList: true, subtree: true });
    if (window.ResizeObserver) new ResizeObserver(schedule).observe(content);
    schedule();
  }

  function setDocumentTheme(mode) {
    const dark = mode === 'dark' || (mode === 'system' && matchMedia('(prefers-color-scheme: dark)').matches);
    document.documentElement.classList.toggle('xp-adminer-dark', dark);
    document.documentElement.classList.toggle('dark', dark);
    document.documentElement.classList.toggle('light', !dark);
    return dark;
  }

  function mount() {
    const menu = document.getElementById('menu');
    const content = document.getElementById('content');
    const foot = document.getElementById('foot');
    if (!menu || !content || !foot || document.getElementById('xp-adminer-header')) return;

    const header = document.createElement('header');
    header.id = 'xp-adminer-header';

    const login = content.querySelector('input[name="auth[username]"]')?.closest('form');

    const toggle = document.createElement('button');
    toggle.type = 'button';
    toggle.className = 'xp-adminer-menu-toggle';
    toggle.setAttribute('aria-controls', 'menu');
    toggle.setAttribute('aria-expanded', 'false');
    toggle.setAttribute('aria-label', 'Abrir menú');
    toggle.textContent = '☰';

    const brand = document.createElement('a');
    brand.className = 'xp-adminer-brand';
    brand.href = '/sites';
    brand.setAttribute('aria-label', 'Volver a XPanel Host');
    const mark = document.createElement('span');
    mark.className = 'xp-adminer-brand-mark';
    mark.textContent = 'x';
    const name = document.createElement('span');
    name.textContent = 'Panel';
    brand.append(mark, name);

    if (login) {
      const spanish = document.documentElement.lang === 'es';
      const heading = content.querySelector(':scope > h2');
      const hint = document.createElement('p');
      hint.className = 'xp-adminer-login-hint';
      hint.textContent = spanish
        ? 'Usa el usuario y la contraseña de la base creada en XPanel.'
        : 'Use the database credentials created in XPanel.';
      brand.classList.add('xp-adminer-login-brand');
      if (heading) {
        heading.textContent = spanish ? 'Accede a tus bases de datos' : 'Sign in to your databases';
        login.prepend(brand, heading, hint);
      } else {
        login.prepend(brand, hint);
      }
      const rememberInput = login.querySelector('input[name="auth[permanent]"]');
      if (spanish && rememberInput?.closest('label')) {
        rememberInput.closest('label').replaceChildren(rememberInput, ' Mantener sesión');
      }
      const submit = login.querySelector('input[type="submit"]');
      if (spanish && submit) submit.value = 'Acceder';
      login.classList.add('xp-adminer-login-form');
      document.body.classList.add('xp-adminer-login');
      let loginTheme = 'light';
      try { loginTheme = localStorage.getItem('kt-theme') || 'light'; } catch (_) { /* Storage can be disabled. */ }
      const applyLoginTheme = () => setDocumentTheme(loginTheme);
      applyLoginTheme();
      window.addEventListener('storage', (event) => {
        if (event.key === 'kt-theme') {
          loginTheme = event.newValue || 'light';
          applyLoginTheme();
        }
      });
      matchMedia('(prefers-color-scheme: dark)').addEventListener('change', applyLoginTheme);
      document.documentElement.classList.add('xp-adminer-ready');
      document.body.classList.add('xp-adminer-ready');
      return;
    }

    const location = document.createElement('div');
    location.className = 'xp-adminer-location';
    const breadcrumb = document.getElementById('breadcrumb');
    const jump = breadcrumb?.querySelector('#jump');
    if (jump) {
      jump.querySelector('input[type="search"]')?.setAttribute('placeholder', 'Buscar tablas o bases (Ctrl+K)');
      jump.querySelector('input[type="search"]')?.setAttribute('aria-label', 'Buscar tablas o bases de datos');
    }
    if (breadcrumb) {
      location.appendChild(breadcrumb);
      const heading = content.querySelector(':scope > h2');
      if (heading && breadcrumb.textContent.includes(heading.textContent.trim())) {
        heading.classList.add('xp-adminer-redundant-title');
      }
    } else {
      location.textContent = 'Administrador de bases de datos';
    }

    const quickSearch = document.createElement('div');
    quickSearch.className = 'xp-adminer-quick-search';
    const searchInput = jump?.querySelector('input[type="search"]');
    if (jump && searchInput) {
      const searchButton = document.createElement('button');
      searchButton.type = 'button';
      searchButton.className = 'xp-adminer-search-toggle';
      searchButton.setAttribute('aria-label', 'Buscar tablas o bases');
      searchButton.setAttribute('aria-expanded', 'false');
      searchButton.title = 'Buscar tablas o bases';
      searchButton.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5"/></svg>';
      const setSearchOpen = (open) => {
        quickSearch.classList.toggle('xp-adminer-search-open', open);
        searchButton.setAttribute('aria-expanded', String(open));
        if (open) searchInput.focus();
      };
      searchButton.addEventListener('click', () => setSearchOpen(!quickSearch.classList.contains('xp-adminer-search-open')));
      document.addEventListener('keydown', (event) => {
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
          event.preventDefault();
          setSearchOpen(true);
        } else if (event.key === 'Escape') {
          setSearchOpen(false);
        }
      });
      document.addEventListener('pointerdown', (event) => {
        if (!quickSearch.contains(event.target) && !searchInput.value) setSearchOpen(false);
      });
      quickSearch.append(searchButton, jump);
    }

    const sidebarTitle = menu.querySelector('h1');
    if (login || !sidebarTitle) {
      header.prepend(brand);
    } else {
      sidebarTitle.replaceChildren(brand);
    }

    const currentTable = ['select', 'edit', 'table', 'create', 'indexes', 'foreign', 'trigger', 'check', 'view']
      .map((key) => new URLSearchParams(window.location.search).get(key)).find(Boolean);
    menu.querySelectorAll('#tables > li').forEach((row) => {
      const dataLink = row.querySelector('a[href*="select="]');
      const structureLink = [...row.querySelectorAll('a')].find((link) => link !== dataLink);
      if (!dataLink || !structureLink) return;
      const tableName = structureLink.textContent.trim();
      if (!tableName) return;
      const tableKey = new URL(dataLink.href, window.location.href).searchParams.get('select');
      row.classList.add('xp-adminer-table-item');
      row.classList.toggle('xp-adminer-table-current', tableKey === currentTable);
      dataLink.classList.add('xp-adminer-table-data');
      dataLink.textContent = tableName;
      dataLink.title = `Ver registros de ${tableName}`;
      structureLink.classList.add('xp-adminer-table-structure');
      structureLink.textContent = '▤';
      structureLink.title = `Ver estructura de ${tableName}`;
      structureLink.setAttribute('aria-label', structureLink.title);
    });

    const account = document.createElement('details');
    account.className = 'xp-adminer-account';
    const logout = foot.querySelector(':scope > form');
    const language = menu.querySelector('#lang')?.closest('form');
    const username = logout?.querySelector('.logout > span')?.textContent?.trim();
    const accountButton = document.createElement('summary');
    accountButton.className = 'xp-adminer-account-button';
    accountButton.setAttribute('aria-label', 'Opciones de cuenta e idioma');
    accountButton.title = 'Opciones de cuenta';
    const avatar = document.createElement('span');
    avatar.className = 'xp-adminer-account-avatar';
    avatar.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="7.5" r="3.5"/><path d="M5 20v-2a7 7 0 0 1 14 0v2"/></svg>';
    accountButton.appendChild(avatar);
    const accountMenu = document.createElement('div');
    accountMenu.className = 'xp-adminer-account-menu';
    const profile = document.createElement('div');
    profile.className = 'xp-adminer-account-profile';
    const profileTitle = document.createElement('strong');
    profileTitle.textContent = 'Cuenta de base de datos';
    const profileName = document.createElement('span');
    profileName.textContent = username || 'Adminer';
    profile.append(profileTitle, profileName);
    accountMenu.appendChild(profile);
    const themeField = document.createElement('label');
    themeField.className = 'xp-adminer-theme-field';
    const themeLabel = document.createElement('span');
    themeLabel.className = 'xp-adminer-setting-label';
    themeLabel.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.2 15.3A8.5 8.5 0 0 1 8.7 3.8 8.5 8.5 0 1 0 20.2 15.3Z"/></svg><span>Modo oscuro</span>';
    const themeSwitch = document.createElement('input');
    themeSwitch.type = 'checkbox';
    themeSwitch.className = 'kt-switch';
    let savedTheme = 'light';
    try { savedTheme = localStorage.getItem('kt-theme') || 'light'; } catch (_) { /* Storage can be disabled. */ }
    let themeMode = ['light', 'dark', 'system'].includes(savedTheme) ? savedTheme : 'light';
    const applyTheme = () => {
      themeSwitch.checked = setDocumentTheme(themeMode);
    };
    themeSwitch.addEventListener('change', () => {
      themeMode = themeSwitch.checked ? 'dark' : 'light';
      try { localStorage.setItem('kt-theme', themeMode); } catch (_) { /* Keep this page usable. */ }
      applyTheme();
    });
    window.addEventListener('storage', (event) => {
      if (event.key === 'kt-theme') {
        themeMode = ['light', 'dark', 'system'].includes(event.newValue) ? event.newValue : 'light';
        applyTheme();
      }
    });
    matchMedia('(prefers-color-scheme: dark)').addEventListener('change', applyTheme);
    themeField.append(themeLabel, themeSwitch);
    accountMenu.appendChild(themeField);
    if (language) {
      const languageLabel = language.querySelector('#lang label');
      const languageSelect = languageLabel?.querySelector('select');
      if (languageLabel && languageSelect) {
        const labelText = document.createElement('span');
        labelText.className = 'xp-adminer-setting-label';
        labelText.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c-5 5-5 13 0 18M12 3c5 5 5 13 0 18"/></svg><span>Idioma</span>';
        languageLabel.replaceChildren(labelText, languageSelect);
      }
      accountMenu.appendChild(language);
    }
    if (logout) {
      const logoutButton = logout.querySelector('input[name="logout"]');
      if (logoutButton && document.documentElement.lang === 'es') logoutButton.value = 'Salir';
      accountMenu.appendChild(logout);
    }
    account.append(accountButton, accountMenu);

    applyTheme();

    header.append(toggle, quickSearch, location, account);

    const scrim = document.createElement('button');
    scrim.type = 'button';
    scrim.className = 'xp-adminer-scrim';
    scrim.setAttribute('aria-label', 'Cerrar menú');

    const desktop = matchMedia('(min-width: 921px)');
    const updateToggle = () => {
      const open = desktop.matches
        ? !document.body.classList.contains('xp-adminer-collapsed')
        : document.body.classList.contains('xp-adminer-menu-open');
      toggle.setAttribute('aria-expanded', String(open));
      toggle.setAttribute('aria-label', open ? 'Contraer menú lateral' : 'Expandir menú lateral');
      toggle.title = open ? 'Contraer menú lateral' : 'Expandir menú lateral';
    };
    try {
      if (localStorage.getItem('xpanel-adminer-sidebar') === 'collapsed') document.body.classList.add('xp-adminer-collapsed');
    } catch (_) { /* Storage can be disabled. */ }
    const closeMenu = () => {
      document.body.classList.remove('xp-adminer-menu-open');
      updateToggle();
    };
    toggle.addEventListener('click', () => {
      if (desktop.matches) {
        const collapsed = document.body.classList.toggle('xp-adminer-collapsed');
        try { localStorage.setItem('xpanel-adminer-sidebar', collapsed ? 'collapsed' : 'expanded'); } catch (_) { /* Keep the toggle usable. */ }
      } else {
        document.body.classList.toggle('xp-adminer-menu-open');
      }
      updateToggle();
    });
    desktop.addEventListener('change', () => { closeMenu(); updateToggle(); });
    updateToggle();
    scrim.addEventListener('click', closeMenu);
    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape') {
        closeMenu();
        account.open = false;
      }
    });
    document.addEventListener('pointerdown', (event) => {
      if (!account.contains(event.target)) account.open = false;
    });

    document.body.prepend(header);
    content.before(menu, scrim);
    document.documentElement.classList.add('xp-adminer-ready');
    document.body.classList.add('xp-adminer-ready');
    mountStickyTableHead(content);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', mount, { once: true });
  } else {
    mount();
  }
})();
