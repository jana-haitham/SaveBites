(() => {
  if (document.getElementById('savebites-back-button')) {
    return;
  }

  const scriptUrl = document.currentScript ? document.currentScript.src : '';
  const homeUrl = scriptUrl
    ? new URL('../../index.php', scriptUrl).href
    : 'index.php';
  const button = document.createElement('button');
  const arrow = document.createElement('span');
  const style = document.createElement('style');
  const registrationAside = document.querySelector(
    'main > aside, main [role="complementary"]'
  );
  const isAdminShell = Boolean(document.querySelector('.admin-shell'));

  document.body.classList.add('has-savebites-back-button');
  button.id = 'savebites-back-button';
  button.type = 'button';
  button.setAttribute('aria-label', 'Go back to the previous page');
  button.title = 'Back';
  arrow.setAttribute('aria-hidden', 'true');
  arrow.textContent = '←';
  button.append(arrow);

  button.addEventListener('click', () => {
    if (window.history.length > 1) {
      window.history.back();
      return;
    }

    window.location.assign(homeUrl);
  });

  if (registrationAside) {
    const brandLink = registrationAside.querySelector('a');
    if (brandLink) {
      brandLink.style.marginLeft = '56px';
    }
  }

  button.classList.add('floating');
  if (isAdminShell) {
    button.classList.add('admin-shell-back');
  }
  document.body.append(button);

  style.textContent = `
    #savebites-back-button {
      position: fixed;
      z-index: 9999;
      top: 16px;
      left: 16px;
      display: inline-grid;
      place-items: center;
      flex: 0 0 44px;
      width: 44px;
      min-width: 44px;
      height: 44px;
      box-sizing: border-box;
      padding: 0;
      border: 2px solid var(--role-accent-border, #F8F5EF);
      border-radius: 50%;
      background: var(--role-accent, #E87961);
      box-shadow: 0 7px 18px rgba(32, 36, 58, 0.2);
      color: var(--role-accent-ink, #20243A);
      font: 700 25px/1 "DM Sans", "Segoe UI", sans-serif;
      cursor: pointer;
      transition: background-color 160ms ease, transform 160ms ease,
        box-shadow 160ms ease;
    }
    #savebites-back-button:hover {
      background: var(--role-accent-hover, #C65D46);
      color: var(--role-accent-ink, #fff);
      transform: translateY(-2px);
      box-shadow: 0 11px 26px rgba(32, 36, 58, 0.28);
    }
    #savebites-back-button:focus-visible {
      outline: 3px solid #20243A;
      outline-offset: 3px;
    }
    #savebites-back-button.admin-shell-back {
      left: 260px;
    }
    @media (max-width: 1180px) and (min-width: 901px) {
      #savebites-back-button.admin-shell-back {
        left: 224px;
      }
    }
    @media (max-width: 900px) {
      body.has-savebites-back-button .topbar .brand {
        margin-left: 56px;
      }
      body.has-savebites-back-button .admin-shell .premium-nav {
        padding-left: 56px;
      }
      #savebites-back-button.admin-shell-back {
        top: 12px;
        left: 12px;
      }
    }
    @media (max-width: 600px) {
      #savebites-back-button.floating {
        top: 12px;
        left: 12px;
      }
    }
    @media (prefers-reduced-motion: reduce) {
      #savebites-back-button {
        transition: none;
      }
    }
  `;

  document.head.append(style);
  document.body.append(button);
})();
