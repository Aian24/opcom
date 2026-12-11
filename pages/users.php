<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';

$admin = require_admin_page();
$pdo = get_db();

$suggestions = get_action_suggestions($pdo);
$dbStats = [
    'database' => DB_NAME,
    'users_count' => (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
    'active_actions' => (int) $pdo->query('SELECT COUNT(*) FROM action_items WHERE deleted_at IS NULL')->fetchColumn(),
    'deleted_actions' => (int) $pdo->query('SELECT COUNT(*) FROM action_items WHERE deleted_at IS NOT NULL')->fetchColumn(),
    'activity_logs' => (int) $pdo->query('SELECT COUNT(*) FROM activity_logs')->fetchColumn(),
    'triggers' => $pdo->query("SHOW TRIGGERS LIKE 'action_items'")->fetchAll(),
];

render_header('Users Management', 'users', $admin);
?>

<!-- Full-Width Admin Banner -->
<section class="rounded-2xl p-6 text-white mb-6 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 animate-fade-up" style="background-color: #0B2545;">
  <div>
    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider mb-2" style="background-color: #1D4ED8;">
      <i data-lucide="shield" class="w-3.5 h-3.5"></i>
      <span>Administrator Console</span>
    </div>
    <h1 class="text-2xl font-extrabold">Users Management &amp; MySQL Database</h1>
    <p class="text-xs sm:text-sm text-blue-200 mt-1">Manage registered OPCOM users (accountable persons/departments) and inspect or export MySQL / phpMyAdmin data.</p>
  </div>
  <div class="flex flex-wrap items-center gap-2.5">
    <a href="<?= e(BASE_URL) ?>/api/users.php?action=export_sql" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold text-blue-100 hover:bg-blue-700 transition" style="background-color: #13315C; border: 1.5px solid #2563EB;">
      <i data-lucide="database-backup" class="w-4 h-4"></i>
      <span>Download phpMyAdmin .SQL</span>
    </a>
    <button id="toggle-deploy-btn" type="button" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold text-blue-100 hover:bg-blue-700 transition" style="background-color: #13315C; border: 1.5px solid #2563EB;">
      <i data-lucide="git-branch" class="w-4 h-4"></i>
      <span>GitHub Auto-Pull &amp; /opcom</span>
    </button>
    <button id="toggle-db-guide-btn" type="button" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold text-slate-900 bg-white hover:bg-blue-50 transition">
      <i data-lucide="database" class="w-4 h-4 text-blue-700"></i>
      <span>phpMyAdmin &amp; Triggers Info</span>
    </button>
    <button id="add-user-btn" type="button" class="btn-primary inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold">
      <i data-lucide="user-plus" class="w-4 h-4"></i>
      <span>Add New User</span>
    </button>
  </div>
</section>

<!-- Collapsible GitHub Auto-Pull & Bluehost /opcom Panel -->
<section id="deploy-guide-panel" class="hidden opcom-card p-6 mb-6 border-l-4 border-l-blue-700 animate-fade-in">
  <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
    <div>
      <h2 class="text-base font-extrabold text-slate-900">Bluehost GitHub Auto-Pull &amp; Lowercase /opcom URL Setup</h2>
      <p class="text-xs text-slate-500 mt-0.5">Target folder: <code class="px-1.5 py-0.5 rounded bg-slate-100">public_html/builder-lclopezresources.com/OPCOM</code></p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
      <button id="fix-lowercase-btn" type="button" class="btn-secondary px-3.5 py-2 rounded-xl text-xs font-bold inline-flex items-center gap-1.5">
        <i data-lucide="link" class="w-3.5 h-3.5 text-blue-700"></i>
        <span>Enable /opcom → /OPCOM</span>
      </button>
      <button id="pull-github-btn" type="button" class="btn-primary px-3.5 py-2 rounded-xl text-xs font-bold inline-flex items-center gap-1.5">
        <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
        <span>Pull Latest from GitHub</span>
      </button>
    </div>
  </div>

  <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 text-xs text-slate-700">
    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
      <div class="font-extrabold text-slate-900 uppercase tracking-wider">Option A: GitHub Webhook (Instant Auto-Pull)</div>
      <ol class="list-decimal pl-4 space-y-1">
        <li>In GitHub repo → <strong>Settings → Webhooks → Add webhook</strong>.</li>
        <li><strong>Payload URL:</strong> <code class="px-1.5 py-0.5 rounded bg-white border break-all">https://lclopezresources.com/OPCOM/api/deploy.php</code></li>
        <li><strong>Content type:</strong> <code class="px-1 py-0.5 rounded bg-white border">application/json</code> · <strong>Secret:</strong> <code class="px-1.5 py-0.5 rounded bg-white border"><?= e(DEPLOY_SECRET) ?></code></li>
        <li>If Bluehost restricts PHP <code class="px-1 py-0.5 rounded bg-white border">exec()</code>, set a cPanel Cron Job: <code class="px-1.5 py-0.5 rounded bg-white border block mt-1">*/2 * * * * cd ~/public_html/builder-lclopezresources.com/OPCOM && git pull origin main >/dev/null 2>&1</code></li>
      </ol>
    </div>
    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
      <div class="font-extrabold text-slate-900 uppercase tracking-wider">Fix lclopezresources.com/opcom 404 on Linux</div>
      <p>Click <strong>Enable /opcom → /OPCOM</strong> above (or add this inside <code class="px-1 py-0.5 rounded bg-white border">public_html/builder-lclopezresources.com/.htaccess</code>):</p>
      <pre class="p-2.5 rounded-lg bg-slate-900 text-blue-100 text-[11px] overflow-x-auto">RewriteEngine On
RewriteRule ^opcom(/.*)?$ /OPCOM$1 [R=301,L]</pre>
    </div>
  </div>
</section>

<!-- Collapsible MySQL & phpMyAdmin Guide Panel -->
<section id="db-guide-panel" class="hidden opcom-card p-6 mb-6 border-l-4 border-l-blue-700 animate-fade-in">
  <div class="flex flex-wrap items-start justify-between gap-4 mb-4">
    <div>
      <h2 class="text-base font-extrabold text-slate-900">MySQL &amp; phpMyAdmin Architecture (`<?= e($dbStats['database']) ?>`)</h2>
      <p class="text-xs text-slate-500 mt-0.5">Live connection via PHP PDO + automated MySQL triggers for direct phpMyAdmin inserts/updates.</p>
    </div>
    <a href="http://localhost/phpmyadmin/index.php?route=/database/structure&db=<?= urlencode(DB_NAME) ?>" target="_blank" rel="noopener" class="btn-secondary px-3.5 py-2 rounded-xl text-xs font-bold inline-flex items-center gap-1.5">
      <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
      <span>Open phpMyAdmin</span>
    </a>
  </div>

  <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-5">
    <div class="p-3.5 rounded-xl bg-blue-50 border border-blue-100">
      <div class="text-[11px] font-bold uppercase text-blue-700">Registered Users</div>
      <div class="text-2xl font-extrabold text-slate-900 mt-0.5"><?= (int) $dbStats['users_count'] ?></div>
    </div>
    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
      <div class="text-[11px] font-bold uppercase text-slate-500">Active Action Items</div>
      <div class="text-2xl font-extrabold text-slate-900 mt-0.5"><?= (int) $dbStats['active_actions'] ?></div>
    </div>
    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
      <div class="text-[11px] font-bold uppercase text-slate-500">Deleted (Trash)</div>
      <div class="text-2xl font-extrabold text-slate-900 mt-0.5"><?= (int) $dbStats['deleted_actions'] ?></div>
    </div>
    <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200">
      <div class="text-[11px] font-bold uppercase text-emerald-700">Active Triggers</div>
      <div class="text-2xl font-extrabold text-emerald-800 mt-0.5"><?= count($dbStats['triggers']) ?></div>
    </div>
  </div>

  <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 text-xs text-slate-700">
    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
      <div class="font-extrabold text-slate-900 uppercase tracking-wider">How Data Triggers &amp; Inserts Work</div>
      <ul class="list-disc pl-4 space-y-1">
        <li><strong>App Actions:</strong> Submitting forms on OPCOM calls `api/users.php` or `api/actions.php` via PDO prepared statements, inserting immediately into `opcom_tracker` in MySQL.</li>
        <li><strong>MySQL Trigger (`trg_action_items_before_insert`):</strong> Even if you insert a row directly inside phpMyAdmin with an empty `action_code`, MySQL automatically assigns the next `OP-XXX` code and fills `accountable_person` from `users.full_name` when `accountable_user_id` is chosen.</li>
        <li><strong>MySQL Trigger (`trg_action_items_before_update`):</strong> Reassigning `accountable_user_id` in phpMyAdmin automatically syncs `accountable_person`.</li>
      </ul>
    </div>
    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
      <div class="font-extrabold text-slate-900 uppercase tracking-wider">How to Import / Trigger via phpMyAdmin</div>
      <ol class="list-decimal pl-4 space-y-1">
        <li>Click <strong>Download phpMyAdmin .SQL</strong> above (or use `database/schema.sql`).</li>
        <li>Open <strong>phpMyAdmin</strong> → select database `opcom_tracker` → click <strong>Import</strong> and upload the `.sql` file.</li>
        <li>To insert a user manually in phpMyAdmin SQL tab: <code class="px-1.5 py-0.5 rounded bg-white border">INSERT INTO users (username, full_name, department, role, password_hash) VALUES (...);</code> — or use <strong>Add New User</strong> here for automatic bcrypt password hashing.</li>
      </ol>
    </div>
  </div>
</section>

<!-- Filter Controls (Compact Search + Single Filters Button on Mobile) -->
<section class="opcom-card p-4 sm:p-5 mb-6 animate-fade-up">
  <div class="flex items-center gap-2 md:hidden">
    <div class="relative flex-1">
      <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400">
        <i data-lucide="search" class="w-4 h-4"></i>
      </span>
      <input id="u-search-mobile" type="search" placeholder="Search users..." class="opcom-input opcom-input-icon !py-2" />
    </div>
    <button id="users-filters-toggle" type="button" class="btn-secondary px-3.5 py-2 rounded-xl text-xs font-bold inline-flex items-center gap-1.5 shrink-0">
      <i data-lucide="sliders-horizontal" class="w-4 h-4 text-blue-700"></i>
      <span>Filters</span>
      <span id="users-filter-badge" class="hidden px-1.5 py-0.5 rounded-full text-[10px] font-extrabold bg-blue-700 text-white">0</span>
    </button>
  </div>

  <div id="users-filters-panel" class="hidden md:grid mt-4 md:mt-0 pt-4 md:pt-0 border-t md:border-t-0 border-slate-100 grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3.5 items-end animate-fade-in">
    <div class="lg:col-span-2">
      <label for="u-limit" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Show Entries</label>
      <select id="u-limit" class="opcom-select">
        <option value="10" selected>10 entries</option>
        <option value="25">25 entries</option>
        <option value="50">50 entries</option>
        <option value="all">All users</option>
      </select>
    </div>
    <div class="lg:col-span-2">
      <label for="u-role" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Role</label>
      <select id="u-role" class="opcom-select">
        <option value="">All Roles</option>
        <option value="admin">Admin</option>
        <option value="user">User</option>
      </select>
    </div>
    <div class="lg:col-span-2">
      <label for="u-status" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Account Status</label>
      <select id="u-status" class="opcom-select">
        <option value="">All Statuses</option>
        <option value="1">Active</option>
        <option value="0">Inactive</option>
      </select>
    </div>
    <div class="hidden md:block lg:col-span-6">
      <label for="u-search" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Search Users</label>
      <div class="relative">
        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400">
          <i data-lucide="search" class="w-4 h-4"></i>
        </span>
        <input id="u-search" type="search" placeholder="Search by full name, username, or department..." class="opcom-input opcom-input-icon" />
      </div>
    </div>
  </div>
</section>

<!-- Users Data Table (Desktop Table + Mobile Cards) -->
<section class="opcom-card overflow-hidden animate-fade-up">
  <div class="hidden md:block overflow-x-auto">
    <table class="w-full text-left border-collapse opcom-table">
      <thead>
        <tr>
          <th class="px-4 py-3">ID</th>
          <th class="px-4 py-3">Full Name</th>
          <th class="px-4 py-3">Username</th>
          <th class="px-4 py-3">Department / Business Area</th>
          <th class="px-4 py-3">Role</th>
          <th class="px-4 py-3">Status</th>
          <th class="px-4 py-3 text-center">Assigned Actions</th>
          <th class="px-4 py-3 text-right">Actions</th>
        </tr>
      </thead>
      <tbody id="users-tbody" class="text-sm">
        <tr><td colspan="8" class="px-6 py-12 text-center text-slate-400">Loading users...</td></tr>
      </tbody>
    </table>
  </div>

  <!-- Mobile Cards per User -->
  <div id="users-mobile-cards" class="md:hidden p-3.5 space-y-3 bg-slate-50">
    <div class="p-8 text-center text-xs text-slate-400">Loading users...</div>
  </div>

  <div class="px-4 sm:px-5 py-4 bg-slate-50 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <div id="u-showing" class="text-xs font-semibold text-slate-600">Showing 0 entries</div>
    <div id="u-pagination" class="flex flex-wrap items-center gap-1.5"></div>
  </div>
</section>

<!-- Slide-Over Create / Edit User Drawer -->
<div id="user-drawer" class="fixed inset-0 z-50 hidden justify-end bg-slate-900/50">
  <div class="bg-white shadow-2xl w-full max-w-lg h-full flex flex-col animate-drawer-in overflow-hidden border-l border-slate-200">
    <div class="px-6 py-5 text-white flex items-center justify-between shrink-0" style="background-color: #0B2545;">
      <div>
        <h3 id="user-drawer-title" class="text-base font-extrabold">Add New User</h3>
        <p class="text-[11px] text-blue-200">Create or update an OPCOM user account</p>
      </div>
      <button type="button" id="close-user-drawer" class="text-blue-200 hover:text-white p-1.5 rounded-lg hover:bg-white/10">
        <i data-lucide="x" class="w-5 h-5"></i>
      </button>
    </div>

    <form id="user-form" class="p-6 space-y-4 overflow-y-auto flex-1">
      <input type="hidden" id="uf-id" name="id" value="" />

      <div>
        <label class="block text-xs font-extrabold uppercase text-slate-600 mb-1.5">Full Name (Accountable Display Name) <span class="text-red-600">*</span></label>
        <input type="text" id="uf-fullname" name="full_name" required placeholder="e.g. Maria Santos" class="opcom-input" />
      </div>

      <div>
        <label class="block text-xs font-extrabold uppercase text-slate-600 mb-1.5">Username (Login ID) <span class="text-red-600">*</span></label>
        <input type="text" id="uf-username" name="username" required placeholder="e.g. maria.santos" class="opcom-input" />
      </div>

      <div class="opcom-combo-wrap relative">
        <label class="block text-xs font-extrabold uppercase text-slate-600 mb-1.5">Department / Business Area</label>
        <input type="text" id="uf-department" name="department" autocomplete="off" placeholder="e.g. HR Dept, IT Dept" class="opcom-input" />
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <label class="block text-xs font-extrabold uppercase text-slate-600 mb-1.5">Role</label>
          <select id="uf-role" name="role" class="opcom-select">
            <option value="user">User (Standard)</option>
            <option value="admin">Admin (Full Access)</option>
          </select>
        </div>
        <div>
          <label class="block text-xs font-extrabold uppercase text-slate-600 mb-1.5">Account Status</label>
          <select id="uf-active" name="is_active" class="opcom-select">
            <option value="1">Active</option>
            <option value="0">Inactive</option>
          </select>
        </div>
      </div>

      <div>
        <label id="uf-pw-label" class="block text-xs font-extrabold uppercase text-slate-600 mb-1.5">Password <span class="text-red-600">*</span></label>
        <input type="password" id="uf-password" name="password" placeholder="Minimum 4 characters" class="opcom-input" />
        <p id="uf-pw-hint" class="hidden text-[11px] text-slate-400 mt-1">Leave blank to keep the existing password.</p>
      </div>

      <div class="flex justify-end gap-2.5 pt-4 border-t border-slate-200">
        <button type="button" id="cancel-user-drawer" class="btn-secondary px-4 py-2.5 rounded-xl text-sm font-semibold">Cancel</button>
        <button type="submit" id="save-user-btn" class="btn-primary px-6 py-2.5 rounded-xl text-sm font-bold">Save User</button>
      </div>
    </form>
  </div>
</div>

<!-- Delete User Confirmation Modal -->
<div id="del-user-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
  <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-md animate-modal-pop p-6">
    <div class="flex items-start gap-3">
      <div class="w-10 h-10 rounded-xl bg-red-100 text-red-600 flex items-center justify-center shrink-0">
        <i data-lucide="user-x" class="w-5 h-5"></i>
      </div>
      <div>
        <h3 class="text-base font-extrabold text-slate-900">Delete User <span id="del-user-name"></span>?</h3>
        <p class="text-xs text-slate-500 mt-1">Existing action items will keep their text name, while their user link is unlinked (`SET NULL`).</p>
      </div>
    </div>
    <div class="flex justify-end gap-2.5 mt-5">
      <button type="button" id="cancel-del-user" class="btn-secondary px-4 py-2 rounded-xl text-sm font-semibold">Cancel</button>
      <button type="button" id="confirm-del-user" class="btn-danger px-4 py-2 rounded-xl text-sm font-bold">Delete User</button>
    </div>
  </div>
</div>

<script>
  window.OPCOM_AREA_SUGGESTIONS = <?= json_encode($suggestions['business_areas'] ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>

<?php render_footer(['users.js']); ?>

