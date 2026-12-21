<?php require_once __DIR__ . '/includes/header.php'; ?>

<section class="auth-screen portal-auth" id="portalAuthScreen">
  <div class="auth-card portal-auth-card">
    <div class="brand-lockup auth-brand">
      <div class="brand-mark" aria-hidden="true">L</div>
      <div>
        <p class="eyebrow">COMPANY MANAGEMENT PORTAL</p>
        <h1>License &amp; Installations</h1>
      </div>
    </div>
    <div class="utility-bar auth-utilities">
      <button type="button" class="utility-pill theme-toggle" id="themeToggleAuth" aria-label="Toggle dark mode">
        <span class="theme-icon" aria-hidden="true">🌙</span>
        <span data-i18n="theme_dark">Dark mode</span>
      </button>
      <select class="utility-select lang-select" id="langSelectAuth" aria-label="Language">
        <option value="en">English</option>
        <option value="sd">سنڌي (Sindhi)</option>
        <option value="ur">اردو (Urdu)</option>
      </select>
    </div>
    <div id="portalAuthMessage" class="auth-message" role="status" hidden></div>

    <form id="portalSetupForm" hidden>
      <h2 data-i18n="portal_setup_title">Set up company portal admin</h2>
      <p class="form-help" data-i18n="portal_setup_help">Create the master company account used to activate, disable, and manage all installation licenses.</p>
      <label><span data-i18n="username">Username</span><input name="username" minlength="3" maxlength="80" required autocomplete="username"></label>
      <label><span data-i18n="password">Password</span><input name="password" type="password" minlength="12" maxlength="72" required autocomplete="new-password"></label>
      <button class="button checkout" type="submit" data-i18n="portal_create_admin">Create portal account</button>
    </form>

    <form id="portalLoginForm" hidden>
      <h2 data-i18n="portal_login_title">Company portal sign in</h2>
      <p class="form-help" data-i18n="portal_login_help">Manage Standard, Pro, and Enterprise licenses in PKR across all installations.</p>
      <label><span data-i18n="username">Username</span><input name="username" maxlength="80" required autocomplete="username"></label>
      <label><span data-i18n="password">Password</span><input name="password" type="password" required autocomplete="current-password"></label>
      <button class="button checkout" type="submit" data-i18n="sign_in">Sign in</button>
    </form>

    <p class="auth-security-note"><a href="index.php" class="link-button">← <span data-i18n="back_to_pos">Back to POS</span></a></p>
  </div>
</section>

<main class="pos-app portal-app" id="portalShell" hidden>
  <header class="app-header">
    <div class="header-top">
      <div class="brand-lockup">
        <div class="brand-mark" aria-hidden="true">L</div>
        <div>
          <p class="eyebrow" data-i18n="portal_eyebrow">COMPANY LICENSE PORTAL</p>
          <h1 data-i18n="portal_heading">Installations &amp; License Control</h1>
        </div>
      </div>
      <div class="header-meta">
        <a href="index.php" class="utility-pill">← <span data-i18n="back_to_pos">Back to POS</span></a>
        <button type="button" class="utility-pill theme-toggle" id="themeToggle" aria-label="Toggle dark mode">
          <span class="theme-icon" aria-hidden="true">🌙</span>
          <span class="theme-label" data-i18n="theme_dark">Dark mode</span>
        </button>
        <select class="utility-select lang-select" id="langSelect" aria-label="Language">
          <option value="en">English</option>
          <option value="sd">سنڌي (Sindhi)</option>
          <option value="ur">اردو (Urdu)</option>
        </select>
        <span class="user-badge" id="portalAdminBadge"></span>
        <button class="text-button" id="portalLogoutBtn" type="button" data-i18n="sign_out">Sign out</button>
      </div>
    </div>
  </header>

  <section class="workspace-panel">
    <div class="workspace-heading">
      <div>
        <p class="eyebrow" data-i18n="portal_overview">LICENSE REGISTRY</p>
        <h2 data-i18n="portal_all_installs">All installations &amp; licenses</h2>
      </div>
      <div class="dashboard-actions">
        <button class="button secondary" id="portalRefreshBtn" type="button" data-i18n="refresh">Refresh</button>
        <button class="button checkout compact-button" id="portalNewLicenseBtn" type="button">+ <span data-i18n="issue_license">Issue license</span></button>
      </div>
    </div>

    <div class="dashboard-metrics">
      <article class="metric-card">
        <div class="metric-top"><span class="metric-icon">▣</span><span class="metric-label" data-i18n="kpi_total_installs">Total installations</span></div>
        <strong class="metric-value tabular-nums" id="statTotal">0</strong>
      </article>
      <article class="metric-card metric-revenue">
        <div class="metric-top"><span class="metric-icon">✓</span><span class="metric-label" data-i18n="kpi_active_licenses">Active licenses</span></div>
        <strong class="metric-value tabular-nums" id="statActive">0</strong>
      </article>
      <article class="metric-card metric-stock">
        <div class="metric-top"><span class="metric-icon">⊘</span><span class="metric-label" data-i18n="kpi_disabled_expired">Disabled / Expired</span></div>
        <strong class="metric-value tabular-nums" id="statInactive">0</strong>
      </article>
      <article class="metric-card metric-production">
        <div class="metric-top"><span class="metric-icon">₨</span><span class="metric-label" data-i18n="kpi_active_pkr">Active PKR value</span></div>
        <strong class="metric-value tabular-nums" id="statPkr">PKR 0</strong>
        <div class="metric-foot"><span id="statPkrBreakdown">Monthly: 0 · Yearly: 0</span></div>
      </article>
    </div>

    <div class="plan-cards-grid" id="portalPlanCards"></div>

    <section class="admin-card">
      <div class="section-heading">
        <div>
          <p class="eyebrow" data-i18n="installations">INSTALLATIONS</p>
          <h3 data-i18n="registered_sites">Registered sites</h3>
        </div>
        <div class="table-tools">
          <input id="portalSearch" class="table-search" type="search" placeholder="Search company, host or key…">
          <select id="portalStatusFilter" class="period-select">
            <option value="all" data-i18n="all_statuses">All statuses</option>
            <option value="active" data-i18n="status_active">Active</option>
            <option value="disabled" data-i18n="status_disabled">Disabled</option>
            <option value="expired" data-i18n="status_expired">Expired</option>
          </select>
        </div>
      </div>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Company / Host</th>
              <th>Installation ID / Key</th>
              <th>Plan</th>
              <th>Billing (PKR)</th>
              <th>Expires</th>
              <th>Last seen</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody id="portalInstallRows">
            <tr><td colspan="8" class="empty-cart">Loading installations…</td></tr>
          </tbody>
        </table>
      </div>
    </section>

    <section class="admin-card">
      <div class="section-heading">
        <div>
          <p class="eyebrow">AUDIT LOG</p>
          <h3 data-i18n="recent_events">Recent license activity</h3>
        </div>
      </div>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr><th>Time</th><th>Company</th><th>Event</th><th>Details</th><th>By</th></tr>
          </thead>
          <tbody id="portalEventRows"></tbody>
        </table>
      </div>
    </section>
  </section>

  <footer class="powered-by">Powered by <strong>DATAPOIINT Technologies AI Automation</strong></footer>
</main>

<dialog id="newLicenseDialog" class="operation-dialog" aria-labelledby="newLicenseTitle">
  <form id="newLicenseForm">
    <div class="dialog-heading">
      <div><p class="eyebrow">LICENSE ISSUANCE</p><h2 id="newLicenseTitle">Register installation &amp; issue key</h2></div>
      <button type="button" class="dialog-close" data-close-portal-dialog aria-label="Close">×</button>
    </div>
    <div class="dialog-fields">
      <label>Company / Branch name<input name="company_name" maxlength="150" required></label>
      <label>Domain / Host<input name="domain_host" maxlength="190" placeholder="e.g. pos.example.com"></label>
      <label>Contact name<input name="contact_name" maxlength="120"></label>
      <label>Contact phone<input name="contact_phone" maxlength="40"></label>
      <label>Contact email<input name="contact_email" type="email" maxlength="150"></label>
      <label>Software tier
        <select name="plan_tier" id="newLicenseTier">
          <option value="standard">Standard (Basic: POS, Admin, Purchase, Bank)</option>
          <option value="pro">Pro (+ Processing, Quality, Packaging, Inventory)</option>
          <option value="enterprise">Enterprise (+ Sales &amp; Distribution, Analytics)</option>
        </select>
      </label>
      <label>Billing cycle
        <select name="billing_cycle" id="newLicenseCycle">
          <option value="monthly">Monthly</option>
          <option value="yearly">Yearly</option>
        </select>
      </label>
      <label>Price (PKR)<input name="price_pkr" id="newLicensePrice" type="number" min="0" step="1" required></label>
      <label>Notes<input name="notes" maxlength="500"></label>
    </div>
    <div class="dialog-actions">
      <button type="button" class="button secondary" data-close-portal-dialog>Cancel</button>
      <button type="submit" class="button checkout compact-button">Issue license</button>
    </div>
  </form>
</dialog>

<div id="toast" class="toast" role="status" aria-live="polite"></div>

<script src="assets/js/i18n.js?v=<?= (string) filemtime(__DIR__ . '/assets/js/i18n.js') ?>"></script>
<script src="assets/js/license-portal.js?v=<?= (string) filemtime(__DIR__ . '/assets/js/license-portal.js') ?>"></script>
</body>
</html>
