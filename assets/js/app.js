/**
 * OPCOM Modern UI Core: API, Toasts, Badges, Modern Calendar (Flatpickr),
 * Custom Animated Dropdowns, Searchable Comboboxes & Command Palette (Ctrl+K)
 */
const OPCOM = (() => {
  const getBaseUrl = () => {
    const val = document.body.dataset.baseUrl;
    return val !== undefined ? val : '/OPCOM';
  };
  const getCsrf = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

  async function api(path, options = {}) {
    const url = `${getBaseUrl()}/api/${path.replace(/^\/+/, '')}`;
    const headers = {
      'Accept': 'application/json',
      ...(options.headers || {}),
    };

    if (options.body && !(options.body instanceof FormData)) {
      headers['Content-Type'] = 'application/json';
      options.body = typeof options.body === 'string' ? options.body : JSON.stringify(options.body);
    }

    const method = (options.method || 'GET').toUpperCase();
    if (method !== 'GET' && method !== 'HEAD') {
      headers['X-CSRF-Token'] = getCsrf();
    }

    const res = await fetch(url, { ...options, method, headers, credentials: 'same-origin' });
    let data = null;
    try {
      data = await res.json();
    } catch (_) {
      data = { ok: false, error: 'Unexpected server response.' };
    }

    if (res.status === 401) {
      window.location.href = `${getBaseUrl()}/index.php`;
      throw new Error('Session expired');
    }

    if (!res.ok || (data && data.ok === false)) {
      const err = new Error(data?.error || `Request failed (${res.status})`);
      err.details = data?.errors || null;
      err.status = res.status;
      throw err;
    }

    return data;
  }

  function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function toast(message, type = 'info', actionButton = null) {
    const container = document.getElementById('toast-container');
    if (!container) return;

    const palette = {
      success: { bg: '#059669', icon: 'check-circle-2' },
      error: { bg: '#DC2626', icon: 'alert-circle' },
      warning: { bg: '#D97706', icon: 'alert-triangle' },
      info: { bg: '#1D4ED8', icon: 'info' },
    };
    const style = palette[type] || palette.info;

    const el = document.createElement('div');
    el.className = 'animate-toast flex items-center gap-3 px-4 py-3 rounded-xl text-white shadow-xl max-w-md pointer-events-auto';
    el.style.backgroundColor = style.bg;

    el.innerHTML = `
      <i data-lucide="${style.icon}" class="w-5 h-5 shrink-0"></i>
      <div class="text-sm font-semibold flex-1">${escapeHtml(message)}</div>
      ${actionButton ? `<button type="button" class="toast-action px-2.5 py-1 text-xs font-extrabold bg-white text-slate-900 rounded-lg hover:bg-blue-50 transition">${escapeHtml(actionButton.label)}</button>` : ''}
      <button type="button" class="toast-close opacity-80 hover:opacity-100 p-0.5" aria-label="Close">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    `;

    container.appendChild(el);
    if (window.lucide) window.lucide.createIcons({ nodes: [el] });

    const removeToast = () => {
      el.style.opacity = '0';
      el.style.transform = 'translateX(20px)';
      el.style.transition = 'all 0.2s ease';
      setTimeout(() => el.remove(), 200);
    };

    if (actionButton && typeof actionButton.onClick === 'function') {
      el.querySelector('.toast-action')?.addEventListener('click', () => {
        actionButton.onClick();
        removeToast();
      });
    }
    el.querySelector('.toast-close')?.addEventListener('click', removeToast);
    setTimeout(removeToast, actionButton ? 6500 : 4200);
  }

  function priorityBadge(priority) {
    if (!priority) return '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-500">Unassigned</span>';
    const map = {
      'Critical': 'bg-red-100 text-red-800 border border-red-200',
      'High': 'bg-blue-100 text-blue-800 border border-blue-200',
      'Medium': 'bg-cyan-100 text-cyan-800 border border-cyan-200',
      'Low': 'bg-slate-100 text-slate-700 border border-slate-200',
    };
    const dot = {
      'Critical': '#DC2626',
      'High': '#1D4ED8',
      'Medium': '#0891B2',
      'Low': '#64748B',
    }[priority] || '#64748B';
    const cls = map[priority] || 'bg-slate-100 text-slate-700';
    return `<span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold ${cls}"><span class="w-1.5 h-1.5 rounded-full" style="background:${dot}"></span>${escapeHtml(priority)}</span>`;
  }

  function statusBadge(status) {
    if (!status) return '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-500">Unset</span>';
    const map = {
      'Completed': 'bg-emerald-100 text-emerald-800 border border-emerald-200',
      'In Progress': 'bg-blue-100 text-blue-800 border border-blue-200',
      'For Follow-up': 'bg-amber-100 text-amber-800 border border-amber-200',
      'Started': 'bg-slate-200 text-slate-700 border border-slate-300',
      'Delayed': 'bg-orange-100 text-orange-800 border border-orange-200',
    };
    const cls = map[status] || 'bg-slate-100 text-slate-700';
    return `<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold ${cls}">${escapeHtml(status)}</span>`;
  }

  function flagBadge(flag) {
    if (!flag) return '<span class="text-xs text-slate-400">—</span>';
    const map = {
      'Overdue': 'bg-red-600 text-white',
      'Due Soon': 'bg-amber-500 text-white',
      'On Track': 'bg-emerald-600 text-white',
      'Check date': 'bg-slate-500 text-white',
    };
    const cls = map[flag] || 'bg-slate-200 text-slate-700';
    return `<span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-bold ${cls}">${escapeHtml(flag)}</span>`;
  }

  function progressBar(percent) {
    if (percent === null || percent === undefined) {
      return '<div class="flex items-center gap-2"><div class="progress-track w-16"><div class="progress-fill bg-slate-400" style="width:0%"></div></div><span class="text-xs font-semibold text-slate-400">—</span></div>';
    }
    const color = percent >= 100 ? '#059669' : (percent >= 50 ? '#1D4ED8' : '#94A3B8');
    return `
      <div class="flex items-center gap-2">
        <div class="progress-track w-16">
          <div class="progress-fill" style="width:${percent}%; background-color:${color};"></div>
        </div>
        <span class="text-xs font-bold text-slate-700">${percent}%</span>
      </div>
    `;
  }

  function phTodayIso() {
    return new Intl.DateTimeFormat('en-CA', {
      timeZone: 'Asia/Manila',
      year: 'numeric',
      month: '2-digit',
      day: '2-digit',
    }).format(new Date());
  }

  function computeClientFlag(deadline, status) {
    if (!deadline || status === 'Completed') return '';
    const d = new Date(deadline + 'T00:00:00');
    if (Number.isNaN(d.getTime())) return 'Check date';
    const today = new Date(phTodayIso() + 'T00:00:00');
    const diffDays = Math.round((d - today) / (1000 * 60 * 60 * 24));
    if (diffDays < 0) return 'Overdue';
    if (diffDays <= 7) return 'Due Soon';
    return 'On Track';
  }

  function computeClientProgress(status) {
    if (status === 'Completed') return 100;
    if (status === 'In Progress' || status === 'For Follow-up') return 50;
    if (status === 'Started') return 0;
    return null;
  }

  function formatDate(dateStr) {
    if (!dateStr) return '—';
    const d = new Date(dateStr + 'T00:00:00');
    if (Number.isNaN(d.getTime())) return dateStr;
    return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
  }

  function animateCounter(el, target, suffix = '') {
    if (!el) return;
    const end = parseInt(target, 10) || 0;
    const duration = 550;
    const startTime = performance.now();
    const step = (now) => {
      const progress = Math.min((now - startTime) / duration, 1);
      const eased = 1 - Math.pow(1 - progress, 3);
      el.textContent = `${Math.round(end * eased)}${suffix}`;
      if (progress < 1) requestAnimationFrame(step);
      else el.textContent = `${end}${suffix}`;
    };
    requestAnimationFrame(step);
  }

  /**
   * Initializes Flatpickr modern calendar on any input matching selector (default .opcom-datepicker).
   * Supports quick preset buttons via [data-date-preset] on sibling buttons.
   */
  function initDatePickers(root = document) {
    if (typeof window.flatpickr !== 'function') return [];
    const instances = [];
    root.querySelectorAll('.opcom-datepicker').forEach((inp) => {
      if (inp.dataset.fpAlt === '1') return;
      if (inp._flatpickr) {
        instances.push(inp._flatpickr);
        return;
      }
      const cleanAltClass = inp.className
        .replace(/\bopcom-datepicker\b/g, '')
        .replace(/\s+/g, ' ')
        .trim() + ' cursor-pointer';

      const fp = window.flatpickr(inp, {
        dateFormat: 'Y-m-d',
        altInput: true,
        altFormat: 'M j, Y',
        altInputClass: cleanAltClass,
        allowInput: false,
        disableMobile: true,
        onChange: () => {
          inp.dispatchEvent(new Event('change', { bubbles: true }));
        },
      });
      if (fp.altInput) {
        fp.altInput.dataset.fpAlt = '1';
      }
      instances.push(fp);
    });

    root.querySelectorAll('[data-date-preset]').forEach((btn) => {
      if (btn.dataset.bound) return;
      btn.dataset.bound = '1';
      btn.addEventListener('click', () => {
        const targetId = btn.dataset.dateTarget;
        const targetInp = document.getElementById(targetId);
        if (!targetInp) return;
        const days = btn.dataset.datePreset;
        if (days === 'clear') {
          if (targetInp._flatpickr) targetInp._flatpickr.clear();
          else targetInp.value = '';
          targetInp.dispatchEvent(new Event('change', { bubbles: true }));
          return;
        }
        const d = new Date(phTodayIso() + 'T00:00:00');
        d.setDate(d.getDate() + parseInt(days, 10));
        const iso = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
        if (targetInp._flatpickr) targetInp._flatpickr.setDate(iso, true);
        else {
          targetInp.value = iso;
          targetInp.dispatchEvent(new Event('change', { bubbles: true }));
        }
      });
    });

    return instances;
  }

  /**
   * Enhances a text input into a modern searchable dropdown combobox with chips/options.
   */
  function initCombobox(inputEl, optionsList = []) {
    if (!inputEl || inputEl.dataset.comboBound) return;
    inputEl.dataset.comboBound = '1';
    const wrapper = inputEl.closest('.opcom-combo-wrap');
    if (!wrapper) return;

    const menu = document.createElement('div');
    menu.className = 'opcom-combo-menu hidden';
    wrapper.appendChild(menu);

    function render(filter = '') {
      const q = filter.trim().toLowerCase();
      const matches = optionsList.filter((o) => o.toLowerCase().includes(q));
      let html = matches.map((o) => `
        <button type="button" class="opcom-combo-option ${inputEl.value === o ? 'selected' : ''}" data-val="${escapeHtml(o)}">
          <span>${escapeHtml(o)}</span>
          ${inputEl.value === o ? '<i data-lucide="check" class="w-3.5 h-3.5 text-blue-700"></i>' : ''}
        </button>
      `).join('');

      if (q && !optionsList.some((o) => o.toLowerCase() === q)) {
        html += `
          <button type="button" class="opcom-combo-option text-blue-700" data-val="${escapeHtml(filter.trim())}">
            <span>Use "${escapeHtml(filter.trim())}"</span>
            <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-blue-100">Custom</span>
          </button>
        `;
      }

      if (!html) {
        html = '<div class="px-3 py-2 text-xs text-slate-400">Type to enter a value...</div>';
      }

      menu.innerHTML = html;
      if (window.lucide) window.lucide.createIcons({ nodes: [menu] });
    }

    inputEl.addEventListener('focus', () => {
      render('');
      menu.classList.remove('hidden');
    });

    wrapper.querySelector('[data-combo-toggle]')?.addEventListener('click', (e) => {
      e.preventDefault();
      e.stopPropagation();
      const isHidden = menu.classList.contains('hidden');
      document.querySelectorAll('.opcom-combo-menu').forEach((m) => m.classList.add('hidden'));
      if (isHidden) {
        render('');
        menu.classList.remove('hidden');
        inputEl.focus();
      }
    });

    inputEl.addEventListener('input', () => {
      render(inputEl.value);
      menu.classList.remove('hidden');
    });

    menu.addEventListener('mousedown', (e) => {
      const opt = e.target.closest('.opcom-combo-option[data-val]');
      if (!opt) return;
      e.preventDefault();
      inputEl.value = opt.dataset.val;
      inputEl.dispatchEvent(new Event('change', { bubbles: true }));
      menu.classList.add('hidden');
    });

    document.addEventListener('click', (e) => {
      if (!wrapper.contains(e.target)) {
        menu.classList.add('hidden');
      }
    });
  }

  /**
   * Enhances a native <select> into an animated OPCOM custom dropdown with colored status/priority dots.
   * Keeps the underlying <select> synced so forms & listeners work seamlessly!
   */
  function initCustomDropdown(selectEl, dotColors = {}) {
    if (!selectEl || selectEl.dataset.ddBound) return;
    selectEl.dataset.ddBound = '1';

    const wrap = document.createElement('div');
    wrap.className = 'relative';
    selectEl.parentNode.insertBefore(wrap, selectEl);
    wrap.appendChild(selectEl);
    selectEl.classList.add('sr-only');
    selectEl.tabIndex = -1;

    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = 'opcom-input flex items-center justify-between gap-2 text-left cursor-pointer';

    const menu = document.createElement('div');
    menu.className = 'opcom-combo-menu hidden';

    wrap.appendChild(trigger);
    wrap.appendChild(menu);

    function syncTrigger() {
      const selectedOpt = selectEl.options[selectEl.selectedIndex];
      const val = selectEl.value;
      const label = selectedOpt ? selectedOpt.textContent : 'Select...';
      const dot = dotColors[val];
      trigger.innerHTML = `
        <span class="flex items-center gap-2 truncate">
          ${dot ? `<span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color:${dot};"></span>` : ''}
          <span class="${val ? 'text-slate-900 font-semibold' : 'text-slate-400'}">${escapeHtml(label)}</span>
        </span>
        <i data-lucide="chevron-down" class="w-4 h-4 text-slate-400 shrink-0"></i>
      `;
      if (window.lucide) window.lucide.createIcons({ nodes: [trigger] });
    }

    function renderMenu() {
      menu.innerHTML = Array.from(selectEl.options).map((opt) => {
        const dot = dotColors[opt.value];
        const isSel = opt.value === selectEl.value;
        return `
          <button type="button" class="opcom-combo-option ${isSel ? 'selected' : ''}" data-val="${escapeHtml(opt.value)}">
            <span class="flex items-center gap-2">
              ${dot ? `<span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color:${dot};"></span>` : '<span class="w-2.5 h-2.5 rounded-full border border-slate-300 shrink-0"></span>'}
              <span>${escapeHtml(opt.textContent)}</span>
            </span>
            ${isSel ? '<i data-lucide="check" class="w-3.5 h-3.5 text-blue-700"></i>' : ''}
          </button>
        `;
      }).join('');
      if (window.lucide) window.lucide.createIcons({ nodes: [menu] });
    }

    trigger.addEventListener('click', (e) => {
      e.stopPropagation();
      const willOpen = menu.classList.contains('hidden');
      document.querySelectorAll('.opcom-combo-menu').forEach((m) => m.classList.add('hidden'));
      if (willOpen) {
        renderMenu();
        menu.classList.remove('hidden');
      }
    });

    menu.addEventListener('click', (e) => {
      const optBtn = e.target.closest('.opcom-combo-option[data-val]');
      if (!optBtn) return;
      selectEl.value = optBtn.dataset.val;
      selectEl.dispatchEvent(new Event('change', { bubbles: true }));
      syncTrigger();
      menu.classList.add('hidden');
    });

    selectEl.addEventListener('change', syncTrigger);
    document.addEventListener('click', (e) => {
      if (!wrap.contains(e.target)) menu.classList.add('hidden');
    });

    syncTrigger();
    return { sync: syncTrigger };
  }

  function initTopNav() {
    const mobileBtn = document.getElementById('mobile-nav-btn');
    const mobileDrawer = document.getElementById('mobile-nav-drawer');
    if (mobileBtn && mobileDrawer) {
      mobileBtn.addEventListener('click', () => mobileDrawer.classList.toggle('hidden'));
    }

    const userBtn = document.getElementById('user-menu-btn');
    const userDrop = document.getElementById('user-menu-dropdown');
    const userWrap = document.getElementById('user-menu-wrap');
    if (userBtn && userDrop && userWrap) {
      userBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        userDrop.classList.toggle('hidden');
      });
      document.addEventListener('click', (e) => {
        if (!userWrap.contains(e.target)) userDrop.classList.add('hidden');
      });
    }
  }

  function initCommandPalette() {
    const modal = document.getElementById('cmd-palette-modal');
    const openBtn = document.getElementById('cmd-palette-btn');
    const closeBtn = document.getElementById('cmd-palette-close');
    const input = document.getElementById('cmd-palette-input');
    const results = document.getElementById('cmd-palette-results');
    if (!modal || !input || !results) return;

    const base = getBaseUrl();
    const isAdmin = (document.body.dataset.userRole || '') === 'admin';
    const staticRoutes = [
      { title: 'OPCOM Dashboard', sub: 'KPIs, Charts, Deadline Calendar & Narrative Summary', url: `${base}/pages/dashboard.php`, icon: 'layout-dashboard' },
      { title: 'Action Tracker', sub: 'Search, Filter, Sort, Kanban & Edit Table', url: `${base}/pages/action-tracker.php`, icon: 'table-2' },
      { title: 'Submit New Action', sub: 'Create a new OPCOM commitment', url: `${base}/pages/submit-action.php`, icon: 'plus-square' },
      { title: 'Deleted & Restore', sub: 'Recover soft-deleted items', url: `${base}/pages/deleted-actions.php`, icon: 'archive-restore' },
      ...(isAdmin ? [{ title: 'Users Management', sub: 'Add/edit registered users & phpMyAdmin SQL export', url: `${base}/pages/users.php`, icon: 'users' }] : []),
    ];

    async function renderResults(q = '') {
      const term = q.trim().toLowerCase();
      let html = '';
      const routeMatches = staticRoutes.filter((r) => !term || r.title.toLowerCase().includes(term) || r.sub.toLowerCase().includes(term));
      if (routeMatches.length) {
        html += `<div class="px-2 pt-1 pb-1 text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Navigation</div>`;
        html += routeMatches.map((r) => `
          <a href="${r.url}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-blue-50 text-slate-800 hover:text-blue-700 transition">
            <span class="w-8 h-8 rounded-lg bg-blue-100 text-blue-700 flex items-center justify-center shrink-0"><i data-lucide="${r.icon}" class="w-4 h-4"></i></span>
            <div class="min-w-0">
              <div class="text-xs font-bold">${escapeHtml(r.title)}</div>
              <div class="text-[11px] text-slate-500 truncate">${escapeHtml(r.sub)}</div>
            </div>
          </a>
        `).join('');
      }

      if (term.length >= 2) {
        try {
          const res = await api(`actions.php?search=${encodeURIComponent(term)}&limit=5`);
          const items = res.items || [];
          if (items.length) {
            html += `<div class="px-2 pt-2 pb-1 text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Matching Actions</div>`;
            html += items.map((i) => `
              <a href="${base}/pages/action-tracker.php?search=${encodeURIComponent(i.action_code)}" class="flex items-center justify-between gap-3 px-3 py-2.5 rounded-xl hover:bg-blue-50 transition">
                <div class="min-w-0">
                  <div class="flex items-center gap-2">
                    <span class="text-xs font-extrabold text-blue-700">${escapeHtml(i.action_code)}</span>
                    <span class="text-xs font-bold text-slate-800 truncate">${escapeHtml(i.deliverable)}</span>
                  </div>
                  <div class="text-[11px] text-slate-500 truncate">${escapeHtml(i.business_area)} · ${escapeHtml(i.accountable_person || 'Unassigned')}</div>
                </div>
                ${statusBadge(i.status)}
              </a>
            `).join('');
          }
        } catch (_) { }
      }

      results.innerHTML = html || '<div class="p-6 text-center text-xs text-slate-400">No matches found.</div>';
      if (window.lucide) window.lucide.createIcons({ nodes: [results] });
    }

    const open = () => {
      modal.classList.remove('hidden');
      modal.classList.add('flex');
      input.value = '';
      renderResults('');
      setTimeout(() => input.focus(), 40);
    };
    const close = () => {
      modal.classList.add('hidden');
      modal.classList.remove('flex');
    };

    openBtn?.addEventListener('click', open);
    closeBtn?.addEventListener('click', close);
    modal.addEventListener('click', (e) => { if (e.target === modal) close(); });

    let t = null;
    input.addEventListener('input', () => {
      clearTimeout(t);
      t = setTimeout(() => renderResults(input.value), 180);
    });

    document.addEventListener('keydown', (e) => {
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        if (modal.classList.contains('hidden')) open();
        else close();
      } else if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
        close();
      }
    });
  }

  function initScrollAnimations() {
    const targets = document.querySelectorAll('main > section, .opcom-card');
    if (!targets.length) return;

    if (!('IntersectionObserver' in window)) {
      targets.forEach((el) => el.classList.add('is-visible'));
      return;
    }

    const observer = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.06, rootMargin: '0px 0px -24px 0px' });

    targets.forEach((el, idx) => {
      const rect = el.getBoundingClientRect();
      if (rect.top < window.innerHeight * 0.92) {
        el.classList.add('is-visible');
      } else {
        el.classList.add('scroll-reveal');
        el.style.transitionDelay = `${Math.min((idx % 4) * 45, 160)}ms`;
        observer.observe(el);
      }
    });
  }

  function initScrollTopButton() {
    const btn = document.getElementById('scroll-top-btn');
    if (!btn) return;
    const toggle = () => {
      btn.classList.toggle('visible', window.scrollY > 220);
    };
    window.addEventListener('scroll', toggle, { passive: true });
    btn.addEventListener('click', () => {
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
    toggle();
  }

  function initLogout() {
    const btn = document.getElementById('logout-btn');
    if (!btn) return;
    btn.addEventListener('click', async () => {
      try {
        await api('auth.php?action=logout', { method: 'POST' });
        window.location.href = `${getBaseUrl()}/index.php`;
      } catch (e) {
        toast(e.message, 'error');
      }
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    if (window.lucide) window.lucide.createIcons();
    initTopNav();
    initCommandPalette();
    initDatePickers();
    initScrollAnimations();
    initScrollTopButton();
    initLogout();
  });

  return {
    api,
    escapeHtml,
    toast,
    priorityBadge,
    statusBadge,
    flagBadge,
    progressBar,
    computeClientFlag,
    computeClientProgress,
    formatDate,
    phTodayIso,
    animateCounter,
    initDatePickers,
    initCombobox,
    initCustomDropdown,
    getBaseUrl,
  };
})();
