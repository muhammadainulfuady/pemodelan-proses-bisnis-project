document.addEventListener('DOMContentLoaded', () => {
  const navToggle = document.getElementById('navToggle');
  const primaryNav = document.getElementById('primaryNav');

  if (navToggle && primaryNav) {
    navToggle.addEventListener('click', () => {
      const expanded = navToggle.getAttribute('aria-expanded') === 'true';
      navToggle.setAttribute('aria-expanded', String(!expanded));
      primaryNav.classList.toggle('is-open', !expanded);
    });

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && primaryNav.classList.contains('is-open')) {
        navToggle.setAttribute('aria-expanded', 'false');
        primaryNav.classList.remove('is-open');
        navToggle.focus();
      }
    });
  }

  // Quick-fill credentials on login page for testing the 6 BPMN lanes.
  const demoButtons = document.querySelectorAll('.js-fill-login');
  const usernameInput = document.getElementById('username');
  const passwordInput = document.getElementById('password');
  if (demoButtons.length > 0 && usernameInput && passwordInput) {
    demoButtons.forEach((btn) => {
      btn.addEventListener('click', () => {
        usernameInput.value = btn.getAttribute('data-user') || '';
        passwordInput.value = 'demo123';
        usernameInput.focus();
      });
    });
  }

  // Provide explicit loading feedback on form submissions while preventing double submits.
  const forms = document.querySelectorAll('form');
  forms.forEach((form) => {
    form.addEventListener('submit', (e) => {
      const submitter = e.submitter || form.querySelector('button[type="submit"]');
      if (submitter && !form.checkValidity()) {
        form.reportValidity();
        e.preventDefault();
        return;
      }
      if (submitter && submitter.dataset.submitting === 'true') {
        e.preventDefault();
        return;
      }
      if (submitter) {
        submitter.dataset.submitting = 'true';
        submitter.setAttribute('aria-busy', 'true');
        const originalText = submitter.textContent.trim();
        submitter.dataset.originalText = originalText;
        submitter.textContent = 'Memproses...';
      }
    });
  });

  const btnPrint = document.getElementById('btnPrintSurat');
  if (btnPrint) {
    btnPrint.addEventListener('click', () => {
      window.print();
    });
  }
});
