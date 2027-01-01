/* FAA Engineers — shared site script
   - mobile navigation
   - header hairline on scroll
   - soft reveal for below-the-fold blocks
   - enquiry form: validates, then opens the visitor's email app with the
     details filled in (no backend on the static site) */
(() => {
  const header = document.getElementById('siteHeader');
  const navToggle = document.getElementById('navToggle');
  const primaryNav = document.getElementById('primaryNav');

  /* ── header state ── */
  const onScroll = () => {
    if (!header) return;
    header.classList.toggle('is-scrolled', window.scrollY > 8);
  };
  onScroll();
  window.addEventListener('scroll', onScroll, { passive: true });

  /* ── mobile nav ── */
  const closeNav = (returnFocus = false) => {
    if (!header || !navToggle) return;
    header.classList.remove('nav-open');
    document.body.classList.remove('nav-locked');
    navToggle.setAttribute('aria-expanded', 'false');
    navToggle.setAttribute('aria-label', 'Open menu');
    if (returnFocus) navToggle.focus();
  };
  const openNav = () => {
    if (!header) return;
    header.classList.add('nav-open');
    document.body.classList.add('nav-locked');
    navToggle.setAttribute('aria-expanded', 'true');
    navToggle.setAttribute('aria-label', 'Close menu');
  };
  if (navToggle && primaryNav && header) {
    navToggle.addEventListener('click', () => {
      if (header.classList.contains('nav-open')) closeNav();
      else openNav();
    });
    primaryNav.querySelectorAll('a').forEach((link) => {
      link.addEventListener('click', () => closeNav());
    });
  }
  document.addEventListener('click', (event) => {
    if (!header?.classList.contains('nav-open')) return;
    if (primaryNav?.contains(event.target) || navToggle?.contains(event.target)) return;
    closeNav();
  });
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && header?.classList.contains('nav-open')) closeNav(true);
  });
  window.addEventListener('resize', () => {
    if (window.innerWidth > 1080 && header?.classList.contains('nav-open')) closeNav();
  });

  /* ── enquiry form → mailto ── */
  const form = document.getElementById('enquiryForm');
  if (form) {
    const note = document.getElementById('formNote');
    const fail = (message) => {
      if (!note) return;
      note.textContent = message;
      note.classList.add('is-error');
    };
    form.addEventListener('submit', (event) => {
      event.preventDefault();
      const data = new FormData(form);
      const get = (key) => String(data.get(key) || '').trim();
      const name = get('name');
      const phone = get('phone');
      const email = get('email');
      const type = get('type');
      const message = get('message');

      if (!name) return fail('Please add your name so we know who to reply to.');
      if (!phone && !email) return fail('Please add a phone number or an email address.');
      if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return fail('That email address does not look right — please check it.');
      if (!message) return fail('Please add a few details about the project.');

      const subject = `Project enquiry — ${type} — ${name}`;
      const body = [
        `Name: ${name}`,
        `Phone: ${phone || '—'}`,
        `Email: ${email || '—'}`,
        `Project type: ${type}`,
        '',
        'Project details:',
        message,
      ].join('\n');
      window.location.href = `mailto:faisal@faaengineers.com.au?subject=${encodeURIComponent(subject)}&body=${encodeURIComponent(body)}`;

      if (note) {
        note.classList.remove('is-error');
        note.textContent = 'Opening your email app with the details filled in. If nothing opens, email faisal@faaengineers.com.au or call 0413 175 451.';
      }
    });
  }

  /* ── reveal ── */
  const reveals = [...document.querySelectorAll('.reveal')];
  if (!reveals.length) return;
  if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    reveals.forEach((element) => element.classList.add('in'));
    return;
  }
  const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      if (!entry.isIntersecting) return;
      entry.target.classList.add('in');
      observer.unobserve(entry.target);
    });
  }, { rootMargin: '0px 0px -8% 0px', threshold: 0.06 });
  reveals.forEach((element) => observer.observe(element));
  setTimeout(() => reveals.forEach((element) => element.classList.add('in')), 900);
})();
