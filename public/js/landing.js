// Landing PIPAS SPACE: JavaScript murni tanpa framework.
(() => {
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // --- Navbar, progress baca, tombol ke atas, parallax ---
  const navbar = $('#navbar'), progress = $('#progress'), toTop = $('#toTop');
  const parallax = $$('.parallax');
  let ticking = false;
  const onScroll = () => {
    const y = window.scrollY;
    const max = document.documentElement.scrollHeight - innerHeight;
    navbar.classList.toggle('bg-white/85', y > 12);
    navbar.classList.toggle('backdrop-blur', y > 12);
    navbar.classList.toggle('shadow-card', y > 12);
    progress.style.width = (max > 0 ? (y / max) * 100 : 0) + '%';
    toTop.classList.toggle('hidden', y < 600);
    toTop.classList.toggle('grid', y >= 600);
    if (!reduce && innerWidth >= 768) {
      parallax.forEach((el) => { el.style.transform = `translateY(${y * parseFloat(el.dataset.speed || 0.15)}px)`; });
    }
    ticking = false;
  };
  addEventListener('scroll', () => { if (!ticking) { ticking = true; requestAnimationFrame(onScroll); } }, { passive: true });
  onScroll();
  toTop.addEventListener('click', () => scrollTo({ top: 0, behavior: reduce ? 'auto' : 'smooth' }));

  // --- Menu mobile ---
  const menu = $('#mobileMenu'), overlay = $('#overlay'), btn = $('#menuBtn');
  const setMenu = (open) => {
    menu.classList.toggle('translate-x-full', !open);
    overlay.classList.toggle('hidden', !open);
    btn.setAttribute('aria-expanded', open);
    document.body.classList.toggle('overflow-hidden', open);
  };
  btn.addEventListener('click', () => setMenu(true));
  $('#menuClose').addEventListener('click', () => setMenu(false));
  overlay.addEventListener('click', () => setMenu(false));
  $$('.mnav').forEach((a) => a.addEventListener('click', () => setMenu(false)));
  addEventListener('keydown', (e) => { if (e.key === 'Escape') setMenu(false); });

  // --- Reveal saat scroll + hitung angka ---
  const countUp = (el) => {
    const end = +el.dataset.count, dur = 1400, t0 = performance.now();
    const tick = (t) => {
      const p = Math.min((t - t0) / dur, 1);
      el.textContent = Math.round(end * (1 - Math.pow(1 - p, 3)));
      if (p < 1) requestAnimationFrame(tick);
    };
    reduce ? (el.textContent = end) : requestAnimationFrame(tick);
  };
  const io = new IntersectionObserver((entries) => {
    entries.forEach((e) => {
      if (!e.isIntersecting) return;
      e.target.classList.add('is-visible');
      $$('[data-count]', e.target).forEach(countUp);
      io.unobserve(e.target);
    });
  }, { threshold: 0.15 });
  $$('.reveal').forEach((el) => io.observe(el));

  // --- Pemilih mapel di mockup ---
  const cta = $('#pickerCta');
  const styles = {
    ipa: { on: ['border-ipa-500', 'bg-ipa-100'], tick: 'bg-ipa-500', cta: 'bg-ipa-500' },
    ips: { on: ['border-ips-500', 'bg-ips-100'], tick: 'bg-ips-500', cta: 'bg-ips-500' },
  };
  const pick = (s) => {
    $$('.subject-opt').forEach((b) => {
      const mine = b.dataset.subject === s;
      b.setAttribute('aria-checked', mine);
      b.classList.remove('border-ipa-500', 'bg-ipa-100', 'border-ips-500', 'bg-ips-100', 'border-line', 'bg-white');
      b.classList.add(...(mine ? styles[s].on : ['border-line', 'bg-white']));
      const tick = $('.tick', b);
      tick.className = 'tick grid h-5 w-5 place-items-center rounded-full ' + (mine ? styles[s].tick + ' text-white animate-pop' : 'border border-line');
      tick.innerHTML = mine ? '<svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path d="M5 12l5 5 9-10"/></svg>' : '';
    });
    cta.classList.remove('bg-ipa-500', 'bg-ips-500');
    cta.classList.add(styles[s].cta);
  };
  $$('.subject-opt').forEach((b) => b.addEventListener('click', () => pick(b.dataset.subject)));

  // --- Demo ulangan: timer, progres, pilih jawaban ---
  const timer = $('#demoTimer'), bar = $('#demoBar');
  if (timer && !reduce) {
    let s = 29 * 60 + 59;
    setInterval(() => {
      s = s > 0 ? s - 1 : 29 * 60 + 59;
      timer.textContent = String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0');
    }, 1000);
  }
  $$('.demo-opt').forEach((o) => o.addEventListener('click', () => {
    $$('.demo-opt').forEach((x) => x.classList.remove('border-primary-500', 'bg-primary-100'));
    o.classList.add('border-primary-500', 'bg-primary-100');
    if (bar) bar.style.width = '66%';
  }));

})();
