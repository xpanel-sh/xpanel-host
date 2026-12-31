/* XPanel's layout layer for Adminer. Adminer's own PHP and forms stay intact. */
(() => {
  function mount() {
    const menu = document.getElementById('menu');
    const content = document.getElementById('content');
    const foot = document.getElementById('foot');
    if (!menu || !content || !foot || document.getElementById('xp-adminer-header')) return;

    const header = document.createElement('header');
    header.id = 'xp-adminer-header';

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

    const label = document.createElement('span');
    label.className = 'xp-adminer-section-label';
    label.textContent = 'Bases de datos';

    const location = document.createElement('div');
    location.className = 'xp-adminer-location';
    const breadcrumb = document.getElementById('breadcrumb');
    if (breadcrumb) {
      location.appendChild(breadcrumb);
    } else {
      location.textContent = 'Administrador de bases de datos';
    }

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
    if (language) accountMenu.appendChild(language);
    if (logout) accountMenu.appendChild(logout);
    account.append(accountButton, accountMenu);

    header.append(toggle, brand, label, location, account);

    const scrim = document.createElement('button');
    scrim.type = 'button';
    scrim.className = 'xp-adminer-scrim';
    scrim.setAttribute('aria-label', 'Cerrar menú');

    const closeMenu = () => {
      document.body.classList.remove('xp-adminer-menu-open');
      toggle.setAttribute('aria-expanded', 'false');
      toggle.setAttribute('aria-label', 'Abrir menú');
    };
    toggle.addEventListener('click', () => {
      const open = document.body.classList.toggle('xp-adminer-menu-open');
      toggle.setAttribute('aria-expanded', String(open));
      toggle.setAttribute('aria-label', open ? 'Cerrar menú' : 'Abrir menú');
    });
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

    const login = content.querySelector('input[name="auth[username]"]')?.closest('form');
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
