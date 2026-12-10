<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth_guard.php';
require_once __DIR__ . '/includes/helpers.php';

if (current_user()) {
    header('Location: ' . BASE_URL . '/pages/dashboard.php');
    exit;
}

$csrf = csrf_token();
$baseUrl = BASE_URL;
$demoUsers = [];
try {
    $demoUsers = get_db()->query("SELECT username, full_name, department, role FROM users WHERE is_active = 1 ORDER BY id ASC")->fetchAll();
} catch (Throwable $e) {
    $demoUsers = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="<?= e($csrf) ?>" />
  <title>Sign In · OPCOM Meeting Productivity Tracker</title>
  <link rel="icon" type="image/svg+xml" href="<?= e($baseUrl) ?>/images/opcom-logo.svg" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/lucide@latest"></script>
  <link rel="stylesheet" href="<?= e($baseUrl) ?>/assets/css/opcom.css" />
</head>
<body data-base-url="<?= e($baseUrl) ?>" class="min-h-screen bg-slate-100 flex flex-col">

  <!-- Solid Top Accent -->
  <div class="h-1.5 w-full" style="background-color: #1D4ED8;"></div>

  <div class="flex-1 flex items-center justify-center px-3 sm:px-8 lg:px-12 py-4 sm:py-10">
    <div class="w-full max-w-7xl bg-white rounded-2xl sm:rounded-3xl border border-slate-200 shadow-2xl overflow-hidden grid grid-cols-1 lg:grid-cols-12 animate-fade-up">

      <!-- Left Solid Navy Branding Panel (Compact Hero on Mobile, Full Panel on Desktop) -->
      <div class="lg:col-span-6 min-w-0 p-5 sm:p-8 lg:p-12 text-white flex flex-col justify-between relative overflow-hidden" style="background-color: #0B2545;">
        <div class="hidden lg:block absolute -right-14 -top-14 w-52 h-52 rounded-3xl opacity-20 animate-float-slow pointer-events-none" style="background-color: #2563EB;"></div>
        <div class="hidden lg:block absolute -left-12 -bottom-16 w-56 h-56 rounded-full opacity-15 pointer-events-none" style="background-color: #3B82F6;"></div>

        <div class="relative z-10">
          <div class="flex items-center gap-3">
            <img src="<?= e($baseUrl) ?>/images/opcom-logo.svg" alt="OPCOM" class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl shadow-lg shrink-0" />
            <div class="min-w-0">
              <span class="text-xl sm:text-2xl font-extrabold tracking-tight block leading-none">OPCOM</span>
              <span class="text-[10px] sm:text-xs font-bold uppercase tracking-widest text-blue-300 block mt-0.5">Operations Committee</span>
            </div>
          </div>

          <h1 class="mt-4 lg:mt-9 text-xl sm:text-3xl lg:text-4xl font-extrabold leading-tight tracking-tight">
            Meeting Productivity &amp; Action Tracker
          </h1>
          <p class="mt-2 lg:mt-3.5 text-xs sm:text-sm text-blue-100 leading-relaxed max-w-md">
            Centralized workspace for management minutes, real-time KPI monitoring, deadline tracking, and department accountability.
          </p>

          <!-- Feature Highlights (Desktop) -->
          <div class="hidden lg:grid mt-8 grid-cols-2 gap-3">
            <div class="p-4 rounded-2xl border border-white/10 transition hover:border-blue-400" style="background-color: #13315C;">
              <div class="w-9 h-9 rounded-xl flex items-center justify-center mb-2.5" style="background-color: #1D4ED8;">
                <i data-lucide="calendar-days" class="w-4 h-4 text-white"></i>
              </div>
              <div class="text-xs font-extrabold text-white">Deadline Calendar</div>
              <div class="text-[11px] text-blue-200 mt-1">View meeting schedules, target deadlines, and due items by date.</div>
            </div>

            <div class="p-4 rounded-2xl border border-white/10 transition hover:border-blue-400" style="background-color: #13315C;">
              <div class="w-9 h-9 rounded-xl flex items-center justify-center mb-2.5" style="background-color: #1D4ED8;">
                <i data-lucide="kanban" class="w-4 h-4 text-white"></i>
              </div>
              <div class="text-xs font-extrabold text-white">Action Tracking &amp; Recovery</div>
              <div class="text-[11px] text-blue-200 mt-1">Manage deliverables, update status, and restore archived items.</div>
            </div>
          </div>
        </div>

        <div class="hidden lg:flex relative z-10 mt-10 pt-5 border-t border-white/10 text-xs text-blue-200 items-center justify-between">
          <span>RLLD OPCOM Portal</span>
          <span>Management &amp; Accountability</span>
        </div>
      </div>

      <!-- Right Modern Login Form -->
      <div class="lg:col-span-6 min-w-0 p-5 sm:p-8 lg:p-12 flex flex-col justify-center bg-white">
        <div class="max-w-md w-full mx-auto">
          <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-[11px] sm:text-xs font-bold mb-3 sm:mb-4" style="background-color: #EFF6FF; color: #1D4ED8;">
            <i data-lucide="shield-check" class="w-3.5 h-3.5 shrink-0"></i>
            <span>Secure Workspace Sign In</span>
          </div>

          <h2 class="text-xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Welcome back</h2>
          <p class="mt-1 text-xs sm:text-sm text-slate-500">Sign in to access your OPCOM Dashboard and Action Tracker.</p>

          <div id="login-error" class="hidden mt-4 p-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs sm:text-sm flex items-center gap-2.5 animate-fade-in">
            <i data-lucide="alert-circle" class="w-4 h-4 shrink-0"></i>
            <span id="login-error-text"></span>
          </div>

          <form id="login-form" class="mt-5 space-y-4 sm:space-y-5" novalidate>
            <div>
              <label for="username" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Username</label>
              <div class="relative">
                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400">
                  <i data-lucide="user" class="w-4 h-4"></i>
                </span>
                <input id="username" name="username" type="text" required autocomplete="username"
                       placeholder="Enter username"
                       class="opcom-input opcom-input-icon" />
              </div>
            </div>

            <div>
              <label for="password" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Password</label>
              <div class="relative">
                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400">
                  <i data-lucide="lock" class="w-4 h-4"></i>
                </span>
                <input id="password" name="password" type="password" required autocomplete="current-password"
                       placeholder="Enter password"
                       class="opcom-input opcom-input-icon pr-11" />
                <button type="button" id="toggle-pw" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-blue-700 p-1.5 rounded-lg hover:bg-blue-50 transition" aria-label="Show password">
                  <i data-lucide="eye" class="w-4 h-4"></i>
                </button>
              </div>
            </div>

            <button id="login-submit" type="submit" class="btn-primary w-full py-3 sm:py-3.5 px-4 rounded-xl text-sm font-bold flex items-center justify-center gap-2">
              <span>Sign In to OPCOM</span>
              <i data-lucide="arrow-right" class="w-4 h-4"></i>
            </button>
          </form>

          <!-- Interactive Quick-Fill Accounts -->
          <div class="mt-5 sm:mt-7 p-3.5 sm:p-4 rounded-2xl border border-blue-200" style="background-color: #EFF6FF;">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-0.5 mb-2.5">
              <span class="text-[11px] sm:text-xs font-extrabold uppercase tracking-wider text-blue-900">Quick Access Accounts</span>
              <span class="text-[11px] font-semibold text-blue-700">User pass: opcom@user</span>
            </div>
            <div class="grid grid-cols-2 gap-2 mb-2.5">
              <button type="button" data-fill-user="admin" data-fill-pass="opcom@admin"
                      class="quick-fill text-left px-3 py-2 rounded-xl bg-white border border-blue-200 hover:border-blue-600 hover:shadow-sm transition min-w-0">
                <div class="text-xs font-extrabold text-slate-900 truncate">Admin</div>
                <div class="text-[10px] sm:text-[11px] text-slate-500 truncate mt-0.5">@admin</div>
              </button>
              <button type="button" data-fill-user="aian" data-fill-pass="opcom@user"
                      class="quick-fill text-left px-3 py-2 rounded-xl bg-white border border-blue-200 hover:border-blue-600 hover:shadow-sm transition min-w-0">
                <div class="text-xs font-extrabold text-slate-900 truncate">Aian</div>
                <div class="text-[10px] sm:text-[11px] text-slate-500 truncate mt-0.5">@aian</div>
              </button>
            </div>
            <?php if (!empty($demoUsers)): ?>
            <select id="quick-user-select" class="opcom-select text-xs bg-white w-full truncate">
              <option value="">Pick a registered user...</option>
              <?php foreach ($demoUsers as $du): ?>
              <option value="<?= e($du['username']) ?>" data-role="<?= e($du['role']) ?>">
                <?= e($du['full_name']) ?><?= !empty($du['department']) ? ' — ' . e($du['department']) : '' ?> (@<?= e($du['username']) ?>)
              </option>
              <?php endforeach; ?>
            </select>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div id="toast-container" class="fixed bottom-5 right-5 z-50 flex flex-col gap-2.5 pointer-events-none"></div>
  <script src="<?= e($baseUrl) ?>/assets/js/app.js"></script>
  <script>
    document.addEventListener('DOMContentLoaded', () => {
      const form = document.getElementById('login-form');
      const userInp = document.getElementById('username');
      const passInp = document.getElementById('password');
      const togglePw = document.getElementById('toggle-pw');
      const errBox = document.getElementById('login-error');
      const errTxt = document.getElementById('login-error-text');
      const submitBtn = document.getElementById('login-submit');

      togglePw.addEventListener('click', () => {
        const isPw = passInp.type === 'password';
        passInp.type = isPw ? 'text' : 'password';
        togglePw.innerHTML = `<i data-lucide="${isPw ? 'eye-off' : 'eye'}" class="w-4 h-4"></i>`;
        if (window.lucide) window.lucide.createIcons({ nodes: [togglePw] });
      });

      document.querySelectorAll('.quick-fill').forEach(btn => {
        btn.addEventListener('click', () => {
          userInp.value = btn.dataset.fillUser;
          passInp.value = btn.dataset.fillPass;
          errBox.classList.add('hidden');
          userInp.focus();
          OPCOM.toast(`Filled ${btn.dataset.fillUser} credentials`, 'info');
        });
      });

      const quickSel = document.getElementById('quick-user-select');
      quickSel?.addEventListener('change', () => {
        if (!quickSel.value) return;
        const opt = quickSel.options[quickSel.selectedIndex];
        userInp.value = quickSel.value;
        passInp.value = opt.dataset.role === 'admin' ? 'opcom@admin' : 'opcom@user';
        errBox.classList.add('hidden');
        OPCOM.toast(`Filled ${quickSel.value} credentials`, 'info');
      });

      form.addEventListener('submit', async (ev) => {
        ev.preventDefault();
        errBox.classList.add('hidden');
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span>Signing in...</span>';

        try {
          const res = await OPCOM.api('auth.php?action=login', {
            method: 'POST',
            body: { username: userInp.value.trim(), password: passInp.value },
          });
          OPCOM.toast('Welcome back to OPCOM!', 'success');
          window.location.href = res.redirect;
        } catch (err) {
          errTxt.textContent = err.message;
          errBox.classList.remove('hidden');
          submitBtn.disabled = false;
          submitBtn.innerHTML = '<span>Sign In to OPCOM</span><i data-lucide="arrow-right" class="w-4 h-4"></i>';
          if (window.lucide) window.lucide.createIcons({ nodes: [submitBtn] });
        }
      });
    });
  </script>
</body>
</html>
