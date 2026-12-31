/* XPanel's layout layer for Adminer. Adminer's own PHP and forms stay intact. */
(() => {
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
    if (jump) quickSearch.appendChild(jump);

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
    const avatar = document.createElement('span');
    avatar.className = 'xp-adminer-account-avatar';
    avatar.textContent = username ? username.charAt(0).toUpperCase() : 'A';
    const accountName = document.createElement('span');
    accountName.className = 'xp-adminer-account-name';
    accountName.textContent = username || 'Opciones';
    const arrow = document.createElement('span');
    arrow.className = 'xp-adminer-account-arrow';
    arrow.textContent = '⌄';
    accountButton.append(avatar, accountName, arrow);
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
    themeLabel.textContent = '☾  Modo oscuro';
    const themeSwitch = document.createElement('input');
    themeSwitch.type = 'checkbox';
    themeSwitch.className = 'kt-switch';
    let savedTheme = 'light';
    try { savedTheme = localStorage.getItem('kt-theme') || 'light'; } catch (_) { /* Storage can be disabled. */ }
    let themeMode = ['light', 'dark', 'system'].includes(savedTheme) ? savedTheme : 'light';
    const applyTheme = () => {
      const dark = themeMode === 'dark' || (themeMode === 'system' && matchMedia('(prefers-color-scheme: dark)').matches);
      document.documentElement.classList.toggle('xp-adminer-dark', dark);
      document.documentElement.classList.toggle('dark', dark);
      document.documentElement.classList.toggle('light', !dark);
      themeSwitch.checked = dark;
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
    if (language) accountMenu.appendChild(language);
    if (logout) {
      const logoutButton = logout.querySelector('input[name="logout"]');
      if (logoutButton && document.documentElement.lang === 'es') logoutButton.value = 'Salir';
      accountMenu.appendChild(logout);
    }
    account.append(accountButton, accountMenu);

    applyTheme();

    header.append(location, quickSearch, toggle, account);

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

    if (login) {
      login.classList.add('xp-adminer-login-form');
      document.body.classList.add('xp-adminer-login');
      if (document.documentElement.lang === 'es') {
        const submit = login.querySelector('input[type="submit"]');
        if (submit) submit.value = 'Acceder';
        const heading = content.querySelector(':scope > h2');
        if (heading) {
          heading.textContent = 'Accede a tus bases de datos';
          const hint = document.createElement('p');
          hint.className = 'xp-adminer-login-hint';
          hint.textContent = 'Usa el usuario y la contraseña de la base creada en XPanel.';
          heading.after(hint);
        }
      }
    }

    document.body.prepend(header);
    content.before(menu, scrim);
    document.documentElement.classList.add('xp-adminer-ready');
    document.body.classList.add('xp-adminer-ready');
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', mount, { once: true });
  } else {
    mount();
  }
})();
