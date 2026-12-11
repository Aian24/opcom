<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/db.php';

/**
 * Renders the shared authenticated OPCOM page header with a full-width sticky Top Navigation Bar.
 */
function render_header(string $pageTitle, string $activeNav, array $user, bool $includeChartJs = false): void
{
    $csrf = csrf_token();
    $pdo = get_db();
    $trashCount = (int) $pdo->query('SELECT COUNT(*) FROM action_items WHERE deleted_at IS NOT NULL')->fetchColumn();
    $baseUrl = BASE_URL;
    $initials = strtoupper(substr(trim($user['full_name'] ?? 'OP'), 0, 2));
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="<?= e($csrf) ?>" />
  <title><?= e($pageTitle) ?> · OPCOM</title>
  <link rel="icon" type="image/svg+xml" href="<?= e($baseUrl) ?>/images/opcom-logo.svg" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/lucide@latest"></script>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css" />
  <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
  <?php if ($includeChartJs): ?>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
  <?php endif; ?>
  <link rel="stylesheet" href="<?= e($baseUrl) ?>/assets/css/opcom.css" />
</head>
<body data-base-url="<?= e($baseUrl) ?>" data-user-role="<?= e($user['role'] ?? 'user') ?>" data-user-id="<?= (int) ($user['id'] ?? 0) ?>" class="min-h-screen bg-slate-100 text-slate-900 flex flex-col overflow-x-hidden">

  <!-- Solid Top Accent Bar -->
  <div class="h-1 w-full" style="background-color: #1D4ED8;"></div>

  <!-- Full-Width Sticky Top Navigation Bar -->
  <header class="sticky top-0 z-30 bg-white border-b border-slate-200 shadow-sm">
    <div class="w-full px-4 sm:px-6 lg:px-10 h-16 flex items-center justify-between gap-3">

      <!-- Left: Brand + Single-Line Nav Tabs -->
      <div class="flex items-center gap-4 lg:gap-6 min-w-0">
        <a href="<?= e($baseUrl) ?>/pages/dashboard.php" class="flex items-center gap-2.5 shrink-0 group">
          <img src="<?= e($baseUrl) ?>/images/opcom-logo.svg" alt="OPCOM Logo" class="w-9 h-9 rounded-xl transition-transform duration-200 group-hover:scale-105" />
          <div class="leading-none">
            <div class="text-base font-extrabold tracking-tight text-slate-900">OPCOM</div>
            <div class="hidden sm:block text-[9px] font-bold uppercase tracking-widest text-blue-700 mt-0.5">Tracker</div>
          </div>
        </a>

        <!-- Desktop Top Navigation Tabs (lg+ so medium screens never compress) -->
        <nav class="hidden lg:flex items-center gap-1" aria-label="Primary Navigation">
          <a href="<?= e($baseUrl) ?>/pages/dashboard.php" class="topnav-link <?= $activeNav === 'dashboard' ? 'active' : '' ?>">
            <i data-lucide="layout-dashboard" class="w-4 h-4 shrink-0"></i>
            <span>Dashboard</span>
          </a>
          <a href="<?= e($baseUrl) ?>/pages/action-tracker.php" class="topnav-link <?= $activeNav === 'tracker' ? 'active' : '' ?>">
            <i data-lucide="table-2" class="w-4 h-4 shrink-0"></i>
            <span>Tracker</span>
          </a>
          <a href="<?= e($baseUrl) ?>/pages/submit-action.php" class="topnav-link <?= $activeNav === 'submit' ? 'active' : '' ?>">
            <i data-lucide="plus-square" class="w-4 h-4 shrink-0"></i>
            <span>Submit</span>
          </a>
          <a href="<?= e($baseUrl) ?>/pages/deleted-actions.php" class="topnav-link <?= $activeNav === 'trash' ? 'active' : '' ?>">
            <i data-lucide="archive-restore" class="w-4 h-4 shrink-0"></i>
            <span>Trash</span>
            <span id="sidebar-trash-count" class="px-1.5 py-0.5 text-[11px] font-extrabold rounded-full <?= $trashCount > 0 ? 'bg-blue-700 text-white' : 'bg-slate-200 text-slate-700' ?>">
              <?= $trashCount ?>
            </span>
          </a>
          <?php if (($user['role'] ?? '') === 'admin'): ?>
          <a href="<?= e($baseUrl) ?>/pages/users.php" class="topnav-link <?= $activeNav === 'users' ? 'active' : '' ?>">
            <i data-lucide="users" class="w-4 h-4 shrink-0"></i>
            <span>Users</span>
          </a>
          <?php endif; ?>
        </nav>
      </div>

      <!-- Right: Quick Search Trigger, New Action CTA, User Menu -->
      <div class="flex items-center gap-2 shrink-0">
        <button id="cmd-palette-btn" type="button" title="Quick Jump (Ctrl+K)" class="inline-flex items-center gap-2 px-2.5 sm:px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 hover:bg-blue-50 hover:border-blue-300 text-xs font-semibold text-slate-600 hover:text-blue-700 transition">
          <i data-lucide="search" class="w-4 h-4"></i>
          <span class="hidden xl:inline">Search</span>
          <kbd class="hidden 2xl:inline px-1.5 py-0.5 text-[10px] font-bold bg-white border border-slate-200 rounded text-slate-500">Ctrl K</kbd>
        </button>

        <a href="<?= e($baseUrl) ?>/pages/submit-action.php" class="btn-primary inline-flex items-center gap-1.5 px-3 sm:px-3.5 py-2 rounded-xl text-xs sm:text-sm font-bold whitespace-nowrap">
          <i data-lucide="plus" class="w-4 h-4 shrink-0"></i>
          <span class="hidden sm:inline">New Action</span>
        </a>

        <!-- User Account Dropdown -->
        <div class="relative" id="user-menu-wrap">
          <button id="user-menu-btn" type="button" class="flex items-center gap-2 pl-1 pr-2 py-1 rounded-xl border border-slate-200 hover:border-blue-300 hover:bg-blue-50/60 transition">
            <div class="w-8 h-8 rounded-lg flex items-center justify-center font-extrabold text-xs text-white shrink-0" style="background-color: #1D4ED8;">
              <?= e($initials) ?>
            </div>
            <div class="hidden 2xl:block text-left leading-tight max-w-[140px]">
              <div class="text-xs font-bold text-slate-900 truncate"><?= e($user['full_name']) ?></div>
              <div class="text-[10px] font-semibold text-slate-500 truncate">@<?= e($user['username']) ?></div>
            </div>
            <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
          </button>

          <div id="user-menu-dropdown" class="hidden absolute right-0 mt-2 w-60 bg-white rounded-2xl border border-slate-200 shadow-xl py-2 z-50 animate-modal-pop">
            <div class="px-4 py-2.5 border-b border-slate-100">
              <div class="text-xs font-extrabold text-slate-900 truncate"><?= e($user['full_name']) ?></div>
              <div class="text-[11px] text-slate-500 mt-0.5"><?= e(ucfirst($user['role'])) ?> · @<?= e($user['username']) ?></div>
            </div>
            <a href="<?= e($baseUrl) ?>/pages/dashboard.php" class="flex items-center gap-2.5 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-blue-50 hover:text-blue-700">
              <i data-lucide="layout-dashboard" class="w-3.5 h-3.5"></i>
              <span>OPCOM Dashboard</span>
            </a>
            <a href="<?= e($baseUrl) ?>/pages/action-tracker.php" class="flex items-center gap-2.5 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-blue-50 hover:text-blue-700">
              <i data-lucide="table-2" class="w-3.5 h-3.5"></i>
              <span>Action Tracker</span>
            </a>
            <?php if (($user['role'] ?? '') === 'admin'): ?>
            <a href="<?= e($baseUrl) ?>/pages/users.php" class="flex items-center gap-2.5 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-blue-50 hover:text-blue-700">
              <i data-lucide="users" class="w-3.5 h-3.5"></i>
              <span>Users Management</span>
            </a>
            <?php endif; ?>
            <div class="my-1 border-t border-slate-100"></div>
            <button id="logout-btn" type="button" class="w-full flex items-center gap-2.5 px-4 py-2 text-xs font-bold text-red-600 hover:bg-red-50 transition">
              <i data-lucide="log-out" class="w-3.5 h-3.5"></i>
              <span>Sign Out</span>
            </button>
          </div>
        </div>

        <!-- Mobile / Tablet Menu Button (< lg) -->
        <button id="mobile-nav-btn" type="button" class="lg:hidden p-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-blue-50 hover:text-blue-700 transition" aria-label="Toggle Menu">
          <i data-lucide="menu" class="w-5 h-5"></i>
        </button>
      </div>
    </div>

    <!-- Mobile & Tablet Dropdown Navigation -->
    <nav id="mobile-nav-drawer" class="hidden lg:hidden border-t border-slate-200 bg-white px-4 py-3 space-y-1.5 animate-fade-in">
      <a href="<?= e($baseUrl) ?>/pages/dashboard.php" class="topnav-link w-full <?= $activeNav === 'dashboard' ? 'active' : '' ?>">
        <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
        <span>Dashboard</span>
      </a>
      <a href="<?= e($baseUrl) ?>/pages/action-tracker.php" class="topnav-link w-full <?= $activeNav === 'tracker' ? 'active' : '' ?>">
        <i data-lucide="table-2" class="w-4 h-4"></i>
        <span>Action Tracker</span>
      </a>
      <a href="<?= e($baseUrl) ?>/pages/submit-action.php" class="topnav-link w-full <?= $activeNav === 'submit' ? 'active' : '' ?>">
        <i data-lucide="plus-square" class="w-4 h-4"></i>
        <span>Submit Action</span>
      </a>
      <a href="<?= e($baseUrl) ?>/pages/deleted-actions.php" class="topnav-link w-full justify-between <?= $activeNav === 'trash' ? 'active' : '' ?>">
        <span class="flex items-center gap-2"><i data-lucide="archive-restore" class="w-4 h-4"></i><span>Deleted &amp; Restore</span></span>
        <span id="mobile-trash-count" class="px-2 py-0.5 text-[11px] font-bold rounded-full <?= $trashCount > 0 ? 'bg-blue-700 text-white' : 'bg-slate-200 text-slate-700' ?>"><?= $trashCount ?></span>
      </a>
      <?php if (($user['role'] ?? '') === 'admin'): ?>
      <a href="<?= e($baseUrl) ?>/pages/users.php" class="topnav-link w-full <?= $activeNav === 'users' ? 'active' : '' ?>">
        <i data-lucide="users" class="w-4 h-4"></i>
        <span>Users Management</span>
      </a>
      <?php endif; ?>
    </nav>
  </header>

  <!-- Full-Width Workspace Content with Balanced Left/Right Margins -->
  <main class="flex-1 w-full min-w-0 px-3 sm:px-6 lg:px-10 py-5 sm:py-8">
    <?php
}

/**
 * Renders the shared page footer, Quick Jump Command Palette, and global toast container.
 */
function render_footer(array $extraScripts = []): void
{
    $baseUrl = BASE_URL;
    ?>
  </main>

  <!-- Command Palette (Ctrl + K) -->
  <div id="cmd-palette-modal" class="fixed inset-0 z-50 hidden items-start justify-center pt-20 bg-slate-900/50 p-4">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-lg animate-modal-pop overflow-hidden">
      <div class="flex items-center gap-3 px-4 py-3.5 border-b border-slate-200">
        <i data-lucide="search" class="w-4 h-4 text-blue-700 shrink-0"></i>
        <input id="cmd-palette-input" type="text" placeholder="Search actions by ID, deliverable, or jump to a page..." class="w-full text-sm text-slate-900 placeholder-slate-400 focus:outline-none" />
        <button id="cmd-palette-close" type="button" class="text-xs font-bold px-2 py-1 rounded-md bg-slate-100 text-slate-500 hover:text-slate-800">ESC</button>
      </div>
      <div id="cmd-palette-results" class="max-h-80 overflow-y-auto p-2 space-y-1"></div>
    </div>
  </div>

  <!-- Floating Scroll-to-Top Button -->
  <button id="scroll-top-btn" type="button" aria-label="Scroll to top" title="Back to top"
          class="fixed bottom-5 left-5 sm:left-auto sm:right-6 sm:bottom-20 z-40 w-11 h-11 rounded-2xl text-white shadow-lg flex items-center justify-center hover:bg-slate-900"
          style="background-color: #1D4ED8;">
    <i data-lucide="arrow-up" class="w-5 h-5"></i>
  </button>

  <!-- Global Toast Container -->
  <div id="toast-container" class="fixed bottom-5 right-5 z-50 flex flex-col gap-2.5 pointer-events-none"></div>

  <script src="<?= e($baseUrl) ?>/assets/js/app.js"></script>
  <?php foreach ($extraScripts as $script): ?>
  <script src="<?= e($baseUrl) ?>/assets/js/<?= e($script) ?>"></script>
  <?php endforeach; ?>
</body>
</html>
    <?php
}
