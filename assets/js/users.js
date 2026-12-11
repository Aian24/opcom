/**
 * OPCOM Admin Users Management Table & Slide-Over Drawer
 */
document.addEventListener('DOMContentLoaded', () => {
  const state = { search: '', role: '', is_active: '', page: 1, limit: '10' };

  const tbody = document.getElementById('users-tbody');
  const mobileCards = document.getElementById('users-mobile-cards');
  const limitEl = document.getElementById('u-limit');
  const roleEl = document.getElementById('u-role');
  const statusEl = document.getElementById('u-status');
  const searchEl = document.getElementById('u-search');
  const searchMobileEl = document.getElementById('u-search-mobile');
  const usersFilterToggle = document.getElementById('users-filters-toggle');
  const usersFilterPanel = document.getElementById('users-filters-panel');
  const usersFilterBadge = document.getElementById('users-filter-badge');
  const showingEl = document.getElementById('u-showing');
  const paginationEl = document.getElementById('u-pagination');
  const myId = parseInt(document.body.dataset.userId || '0', 10);

  const dbPanel = document.getElementById('db-guide-panel');
  document.getElementById('toggle-db-guide-btn')?.addEventListener('click', () => {
    dbPanel.classList.toggle('hidden');
  });

  const deployPanel = document.getElementById('deploy-guide-panel');
  document.getElementById('toggle-deploy-btn')?.addEventListener('click', () => {
    deployPanel?.classList.toggle('hidden');
  });

  document.getElementById('pull-github-btn')?.addEventListener('click', async () => {
    const btn = document.getElementById('pull-github-btn');
    btn.disabled = true;
    try {
      const res = await OPCOM.api('deploy.php?action=pull', { method: 'POST' });
      OPCOM.toast(res.output || 'Pulled latest from GitHub!', 'success');
    } catch (err) {
      OPCOM.toast(err.message, 'error');
    } finally {
      btn.disabled = false;
    }
  });

  document.getElementById('fix-lowercase-btn')?.addEventListener('click', async () => {
    try {
      const res = await OPCOM.api('deploy.php?action=fix_lowercase', { method: 'POST' });
      OPCOM.toast(res.message, res.ok ? 'success' : 'warning');
    } catch (err) {
      OPCOM.toast(err.message, 'error');
    }
  });

  let currentUsers = [];
  let deleteUserId = null;

  async function loadUsers() {
    const qs = new URLSearchParams({
      search: state.search,
      role: state.role,
      is_active: state.is_active,
      page: String(state.page),
      limit: String(state.limit),
    });

    try {
      const res = await OPCOM.api(`users.php?${qs.toString()}`);
      currentUsers = res.users || [];
      renderRows(currentUsers);
      renderPagination(res.meta);
    } catch (err) {
      OPCOM.toast(err.message, 'error');
    }
  }

  function renderRows(users) {
    if (!users.length) {
      tbody.innerHTML = `<tr><td colspan="8" class="px-6 py-12 text-center text-slate-400">No users matched your search.</td></tr>`;
      if (mobileCards) mobileCards.innerHTML = `<div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-xs text-slate-400">No users matched your search.</div>`;
      return;
    }

    tbody.innerHTML = users.map((u, idx) => {
      const isSelf = parseInt(u.id, 10) === myId;
      const roleBadge = u.role === 'admin'
        ? '<span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-100 text-blue-800 border border-blue-200">Admin</span>'
        : '<span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-700 border border-slate-200">User</span>';
      const activeBadge = parseInt(u.is_active, 10) === 1
        ? '<span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">Active</span>'
        : '<span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-red-100 text-red-700 border border-red-200">Inactive</span>';
      const delayMs = Math.min(idx * 25, 220);

      return `
        <tr class="row-enter" style="animation-delay:${delayMs}ms;">
          <td class="px-4 py-3.5 text-xs font-extrabold text-slate-500">#${u.id}</td>
          <td class="px-4 py-3.5 font-bold text-slate-900">
            ${OPCOM.escapeHtml(u.full_name)}
            ${isSelf ? '<span class="ml-1.5 text-[10px] font-extrabold px-2 py-0.5 rounded bg-blue-700 text-white">YOU</span>' : ''}
          </td>
          <td class="px-4 py-3.5 text-xs font-semibold text-blue-700">@${OPCOM.escapeHtml(u.username)}</td>
          <td class="px-4 py-3.5 text-xs font-semibold text-slate-700">${OPCOM.escapeHtml(u.department || '—')}</td>
          <td class="px-4 py-3.5">${roleBadge}</td>
          <td class="px-4 py-3.5">${activeBadge}</td>
          <td class="px-4 py-3.5 text-center">
            <a href="${OPCOM.getBaseUrl()}/pages/action-tracker.php?search=${encodeURIComponent(u.full_name)}"
               class="inline-flex items-center px-2.5 py-0.5 rounded-lg text-xs font-extrabold bg-blue-50 text-blue-700 hover:bg-blue-700 hover:text-white transition">
              ${u.assigned_count || 0}
            </a>
          </td>
          <td class="px-4 py-3.5 text-right whitespace-nowrap">
            <div class="inline-flex items-center gap-1.5">
              <button type="button" data-edit-user="${u.id}" class="p-2 rounded-xl text-blue-700 bg-blue-50 hover:bg-blue-700 hover:text-white transition" title="Edit User">
                <i data-lucide="pencil" class="w-4 h-4"></i>
              </button>
              ${!isSelf ? `
              <button type="button" data-del-user="${u.id}" class="p-2 rounded-xl text-red-600 bg-red-50 hover:bg-red-600 hover:text-white transition" title="Delete User">
                <i data-lucide="trash-2" class="w-4 h-4"></i>
              </button>` : ''}
            </div>
          </td>
        </tr>
      `;
    }).join('');

    if (window.lucide) window.lucide.createIcons({ nodes: [tbody] });

    if (mobileCards) {
      mobileCards.innerHTML = users.map((u, idx) => {
        const isSelf = parseInt(u.id, 10) === myId;
        const roleBadge = u.role === 'admin'
          ? '<span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-100 text-blue-800 border border-blue-200">Admin</span>'
          : '<span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-700 border border-slate-200">User</span>';
        const activeBadge = parseInt(u.is_active, 10) === 1
          ? '<span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">Active</span>'
          : '<span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-red-100 text-red-700 border border-red-200">Inactive</span>';
        const delayMs = Math.min(idx * 30, 240);

        return `
          <article class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm space-y-3 row-enter mobile-card-anim" style="animation-delay:${delayMs}ms;">
            <div class="flex items-start justify-between gap-2">
              <div>
                <div class="text-sm font-extrabold text-slate-900">
                  ${OPCOM.escapeHtml(u.full_name)}
                  ${isSelf ? '<span class="ml-1 text-[10px] font-extrabold px-2 py-0.5 rounded bg-blue-700 text-white">YOU</span>' : ''}
                </div>
                <div class="text-xs font-semibold text-blue-700 mt-0.5">@${OPCOM.escapeHtml(u.username)} · #${u.id}</div>
              </div>
              <div class="flex items-center gap-1.5">${roleBadge}${activeBadge}</div>
            </div>
            <div class="grid grid-cols-2 gap-2 pt-2 border-t border-slate-100 text-xs">
              <div>
                <div class="text-[10px] font-bold uppercase text-slate-400">Department</div>
                <div class="font-semibold text-slate-800 mt-0.5">${OPCOM.escapeHtml(u.department || '—')}</div>
              </div>
              <div>
                <div class="text-[10px] font-bold uppercase text-slate-400">Assigned Actions</div>
                <div class="font-extrabold text-blue-700 mt-0.5">${u.assigned_count || 0}</div>
              </div>
            </div>
            <div class="flex items-center gap-2 pt-2 border-t border-slate-100">
              <button type="button" data-edit-user="${u.id}" class="btn-secondary flex-1 py-2 rounded-xl text-xs font-bold inline-flex items-center justify-center gap-1.5">
                <i data-lucide="pencil" class="w-3.5 h-3.5"></i><span>Edit</span>
              </button>
              ${!isSelf ? `
              <button type="button" data-del-user="${u.id}" class="btn-danger px-4 py-2 rounded-xl text-xs font-bold inline-flex items-center justify-center gap-1.5">
                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i><span>Delete</span>
              </button>` : ''}
            </div>
          </article>
        `;
      }).join('');
      if (window.lucide) window.lucide.createIcons({ nodes: [mobileCards] });
    }
  }

  function renderPagination(meta) {
    showingEl.textContent = meta.total === 0 ? 'Showing 0 users' : `Showing ${meta.from} to ${meta.to} of ${meta.total} users`;
    if (meta.total_pages <= 1) {
      paginationEl.innerHTML = '';
      return;
    }
    const btns = [];
    for (let p = 1; p <= meta.total_pages; p++) {
      const act = p === meta.page;
      btns.push(`<button type="button" data-page="${p}" class="px-3 py-1.5 rounded-xl text-xs font-bold border ${act ? 'bg-blue-700 text-white border-blue-700' : 'bg-white text-slate-700 border-slate-300 hover:bg-blue-50'}">${p}</button>`);
    }
    paginationEl.innerHTML = btns.join('');
  }

  function updateUsersFilterBadge() {
    if (!usersFilterBadge) return;
    const count = [state.role, state.is_active].filter(Boolean).length;
    usersFilterBadge.textContent = count;
    usersFilterBadge.classList.toggle('hidden', count === 0);
  }
  usersFilterToggle?.addEventListener('click', () => {
    usersFilterPanel?.classList.toggle('hidden');
    usersFilterPanel?.classList.toggle('grid');
  });

  let t = null;
  const onSearchInput = (val) => {
    if (searchEl && searchEl.value !== val) searchEl.value = val;
    if (searchMobileEl && searchMobileEl.value !== val) searchMobileEl.value = val;
    clearTimeout(t);
    t = setTimeout(() => {
      state.search = val.trim();
      state.page = 1;
      loadUsers();
    }, 200);
  };
  searchEl?.addEventListener('input', () => onSearchInput(searchEl.value));
  searchMobileEl?.addEventListener('input', () => onSearchInput(searchMobileEl.value));

  [[limitEl, 'limit'], [roleEl, 'role'], [statusEl, 'is_active']].forEach(([el, k]) => {
    el.addEventListener('change', () => {
      state[k] = el.value;
      state.page = 1;
      updateUsersFilterBadge();
      loadUsers();
    });
  });

  paginationEl.addEventListener('click', (e) => {
    const btn = e.target.closest('button[data-page]');
    if (!btn) return;
    state.page = parseInt(btn.dataset.page, 10);
    loadUsers();
  });

  // Drawer Setup
  const drawer = document.getElementById('user-drawer');
  const form = document.getElementById('user-form');
  const ufId = document.getElementById('uf-id');
  const ufFull = document.getElementById('uf-fullname');
  const ufUser = document.getElementById('uf-username');
  const ufDept = document.getElementById('uf-department');
  const ufRole = document.getElementById('uf-role');
  const ufActive = document.getElementById('uf-active');
  const ufPw = document.getElementById('uf-password');
  const ufPwHint = document.getElementById('uf-pw-hint');
  const ufPwLabel = document.getElementById('uf-pw-label');
  const drawerTitle = document.getElementById('user-drawer-title');

  OPCOM.initCombobox(ufDept, window.OPCOM_AREA_SUGGESTIONS || []);
  const roleDd = OPCOM.initCustomDropdown(ufRole, { 'user': '#64748B', 'admin': '#1D4ED8' });
  const activeDd = OPCOM.initCustomDropdown(ufActive, { '1': '#059669', '0': '#DC2626' });

  function openDrawer(user = null) {
    if (user) {
      drawerTitle.textContent = `Edit User: ${user.full_name}`;
      ufId.value = user.id;
      ufFull.value = user.full_name;
      ufUser.value = user.username;
      ufDept.value = user.department || '';
      ufRole.value = user.role;
      ufActive.value = String(user.is_active);
      ufPw.value = '';
      ufPw.required = false;
      ufPwLabel.innerHTML = 'New Password <span class="text-[11px] font-normal text-slate-400">(Optional)</span>';
      ufPwHint.classList.remove('hidden');
    } else {
      drawerTitle.textContent = 'Add New User';
      ufId.value = '';
      form.reset();
      ufRole.value = 'user';
      ufActive.value = '1';
      ufPw.required = true;
      ufPwLabel.innerHTML = 'Password <span class="text-red-600">*</span>';
      ufPwHint.classList.add('hidden');
    }
    roleDd?.sync();
    activeDd?.sync();
    drawer.classList.remove('hidden');
    drawer.classList.add('flex');
  }

  function closeDrawer() {
    drawer.classList.add('hidden');
    drawer.classList.remove('flex');
  }

  // Auto-suggest username from full name when creating a new user
  ufFull.addEventListener('input', () => {
    if (ufId.value) return;
    ufUser.value = ufFull.value.toLowerCase().trim().replace(/[^a-z0-9]+/g, '.').replace(/^\.+|\.+$/g, '');
  });

  document.getElementById('add-user-btn').addEventListener('click', () => openDrawer(null));
  document.getElementById('close-user-drawer').addEventListener('click', closeDrawer);
  document.getElementById('cancel-user-drawer').addEventListener('click', closeDrawer);
  drawer.addEventListener('click', (e) => { if (e.target === drawer) closeDrawer(); });

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const body = Object.fromEntries(new FormData(form).entries());
    const isEdit = Boolean(body.id);
    if (isEdit && !body.password) delete body.password;
    const btn = document.getElementById('save-user-btn');
    btn.disabled = true;
    btn.textContent = 'Saving...';

    try {
      const res = await OPCOM.api(isEdit ? `users.php?id=${body.id}` : 'users.php', {
        method: isEdit ? 'PUT' : 'POST',
        body,
      });
      OPCOM.toast(res.message, 'success');
      closeDrawer();
      loadUsers();
    } catch (err) {
      OPCOM.toast(err.message, 'error');
    } finally {
      btn.disabled = false;
      btn.textContent = 'Save User';
    }
  });

  const delModal = document.getElementById('del-user-modal');
  function closeDelModal() {
    delModal.classList.add('hidden');
    delModal.classList.remove('flex');
    deleteUserId = null;
  }
  document.getElementById('cancel-del-user').addEventListener('click', closeDelModal);
  delModal.addEventListener('click', (e) => { if (e.target === delModal) closeDelModal(); });

  document.getElementById('confirm-del-user').addEventListener('click', async () => {
    if (!deleteUserId) return;
    try {
      const res = await OPCOM.api(`users.php?id=${deleteUserId}`, { method: 'DELETE' });
      OPCOM.toast(res.message, 'info');
      closeDelModal();
      loadUsers();
    } catch (err) {
      OPCOM.toast(err.message, 'error');
    }
  });

  const handleUserActionClick = (e) => {
    const editBtn = e.target.closest('button[data-edit-user]');
    if (editBtn) {
      const u = currentUsers.find((x) => String(x.id) === editBtn.dataset.editUser);
      if (u) openDrawer(u);
      return;
    }
    const delBtn = e.target.closest('button[data-del-user]');
    if (delBtn) {
      const u = currentUsers.find((x) => String(x.id) === delBtn.dataset.delUser);
      if (u) {
        deleteUserId = u.id;
        document.getElementById('del-user-name').textContent = u.full_name;
        delModal.classList.remove('hidden');
        delModal.classList.add('flex');
      }
    }
  };
  tbody.addEventListener('click', handleUserActionClick);
  mobileCards?.addEventListener('click', handleUserActionClick);

  loadUsers();
});

