(() => {
  const $ = (selector) => document.querySelector(selector);
  let csrfToken = '';
  let allInstallations = [];
  let plansCatalog = [];

  function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, (c) => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    })[c]);
  }

  function formatPkr(amount) {
    return 'PKR ' + new Intl.NumberFormat('en-PK', { maximumFractionDigits: 0 }).format(Number(amount) || 0);
  }

  function toast(message, type = 'success') {
    const node = $('#toast');
    if (!node) return;
    node.textContent = message;
    node.className = `toast show ${type}`;
    window.clearTimeout(toast.t);
    toast.t = window.setTimeout(() => { node.className = 'toast'; }, 4000);
  }

  async function api(url, options = {}) {
    const response = await fetch(url, options);
    let data;
    try {
      data = await response.json();
    } catch {
      throw new Error('Invalid server response');
    }
    if (!response.ok || !data.success) {
      throw new Error(data.error || 'Request failed');
    }
    return data;
  }

  async function postJson(url, payload) {
    return api(url, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-Token': csrfToken,
      },
      body: JSON.stringify(payload),
    });
  }

  function setAuthMessage(msg, type = '') {
    const node = $('#portalAuthMessage');
    if (!node) return;
    node.textContent = msg;
    node.className = `auth-message ${type}`;
    node.hidden = !msg;
  }

  async function checkPortalAuth() {
    try {
      const res = await api('api/portal_auth.php');
      csrfToken = res.data.csrf_token;
      if (res.data.admin) {
        $('#portalAuthScreen').hidden = true;
        $('#portalShell').hidden = false;
        $('#portalAdminBadge').textContent = res.data.admin.username;
        await loadPortalData();
      } else {
        $('#portalShell').hidden = true;
        $('#portalAuthScreen').hidden = false;
        $('#portalSetupForm').hidden = res.data.configured;
        $('#portalLoginForm').hidden = !res.data.configured;
        setAuthMessage(res.data.tables_ready ? '' : 'Run migrations/20261221_licensing_plans_i18n.sql first.', res.data.tables_ready ? '' : 'error');
      }
    } catch (err) {
      setAuthMessage(err.message, 'error');
    }
  }

  async function loadPortalData() {
    try {
      const res = await api('api/portal_licenses.php');
      const { stats, installations, events, plans } = res.data;
      allInstallations = installations || [];
      plansCatalog = plans || [];

      $('#statTotal').textContent = stats.total;
      $('#statActive').textContent = stats.active;
      $('#statInactive').textContent = (stats.disabled || 0) + (stats.expired || 0);
      $('#statPkr').textContent = formatPkr(stats.total_pkr);
      $('#statPkrBreakdown').textContent = `Monthly: ${formatPkr(stats.monthly_pkr)} · Yearly: ${formatPkr(stats.yearly_pkr)}`;

      renderPlanCards();
      renderInstallations();
      renderEvents(events || []);
    } catch (err) {
      toast(err.message, 'error');
    }
  }

  function renderPlanCards() {
    const container = $('#portalPlanCards');
    if (!container) return;
    container.innerHTML = plansCatalog.map((plan) => `
      <article class="plan-card tier-${escapeHtml(plan.id)}">
        <div class="plan-card-head">
          <span class="tier-badge tier-${escapeHtml(plan.id)}">${escapeHtml(plan.name)}</span>
          <strong class="plan-price">${formatPkr(plan.monthly_pkr)}<small>/mo</small></strong>
        </div>
        <p class="plan-yearly">${formatPkr(plan.yearly_pkr)} / year</p>
        <ul class="plan-features">${(plan.features || []).map((f) => `<li>${escapeHtml(f)}</li>`).join('')}</ul>
      </article>
    `).join('');
  }

  function renderInstallations() {
    const tbody = $('#portalInstallRows');
    if (!tbody) return;
    const query = ($('#portalSearch').value || '').trim().toLowerCase();
    const statusFilter = $('#portalStatusFilter').value || 'all';

    const filtered = allInstallations.filter((row) => {
      if (statusFilter !== 'all' && row.effective_status !== statusFilter) return false;
      if (!query) return true;
      return `${row.company_name} ${row.domain_host || ''} ${row.installation_uid} ${row.license_key}`.toLowerCase().includes(query);
    });

    if (!filtered.length) {
      tbody.innerHTML = '<tr><td colspan="8" class="empty-cart">No matching installations found.</td></tr>';
      return;
    }

    tbody.innerHTML = filtered.map((row) => {
      const badgeClass = row.effective_status === 'active'
        ? 'status-received'
        : (row.effective_status === 'disabled' ? 'status-rejected' : 'status-hold');
      const isDisabled = row.status === 'disabled';
      return `
        <tr>
          <td>
            <strong>${escapeHtml(row.company_name)}</strong>
            <div class="table-sub">${escapeHtml(row.domain_host || '—')}</div>
          </td>
          <td>
            <code class="key-code">${escapeHtml(row.license_key)}</code>
            <div class="table-sub">${escapeHtml(row.installation_uid)}</div>
          </td>
          <td>
            <span class="tier-badge tier-${escapeHtml(row.plan_tier)}">${escapeHtml(row.plan_tier.toUpperCase())}</span>
          </td>
          <td class="tabular-nums">
            <strong>${formatPkr(row.price_pkr)}</strong>
            <div class="table-sub">${escapeHtml(row.billing_cycle)}</div>
          </td>
          <td>
            ${escapeHtml((row.expires_at || '').slice(0, 10))}
            <div class="table-sub">${row.days_remaining}d left</div>
          </td>
          <td>${escapeHtml((row.last_seen_at || 'Never').slice(0, 16))}</td>
          <td><span class="status-badge ${badgeClass}">${escapeHtml(row.effective_status)}</span></td>
          <td>
            <div class="action-buttons">
              ${isDisabled
                ? `<button type="button" class="mini-btn btn-activate" data-act="activate" data-id="${row.id}">Activate</button>`
                : `<button type="button" class="mini-btn btn-disable" data-act="disable" data-id="${row.id}">Disable</button>`}
              <button type="button" class="mini-btn" data-act="renew-monthly" data-id="${row.id}">+1 Mo</button>
              <button type="button" class="mini-btn" data-act="renew-yearly" data-id="${row.id}">+1 Yr</button>
              <select class="mini-select" data-act="change-plan" data-id="${row.id}" data-cycle="${escapeHtml(row.billing_cycle)}" aria-label="Change plan">
                <option value="standard" ${row.plan_tier === 'standard' ? 'selected' : ''}>Standard</option>
                <option value="pro" ${row.plan_tier === 'pro' ? 'selected' : ''}>Pro</option>
                <option value="enterprise" ${row.plan_tier === 'enterprise' ? 'selected' : ''}>Enterprise</option>
              </select>
            </div>
          </td>
        </tr>
      `;
    }).join('');
  }

  function renderEvents(events) {
    const tbody = $('#portalEventRows');
    if (!tbody) return;
    if (!events.length) {
      tbody.innerHTML = '<tr><td colspan="5" class="empty-cart">No license activity yet.</td></tr>';
      return;
    }
    tbody.innerHTML = events.map((ev) => `
      <tr>
        <td>${escapeHtml((ev.created_at || '').slice(0, 16))}</td>
        <td><strong>${escapeHtml(ev.company_name)}</strong><div class="table-sub">${escapeHtml(ev.license_key)}</div></td>
        <td><span class="status-badge status-ordered">${escapeHtml(ev.event_type)}</span></td>
        <td>${escapeHtml(ev.details || '')}</td>
        <td>${escapeHtml(ev.actor || 'System')}</td>
      </tr>
    `).join('');
  }

  function updateNewLicenseDefaultPrice() {
    const tier = $('#newLicenseTier').value;
    const cycle = $('#newLicenseCycle').value;
    const plan = plansCatalog.find((p) => p.id === tier);
    if (plan) {
      $('#newLicensePrice').value = cycle === 'yearly' ? plan.yearly_pkr : plan.monthly_pkr;
    }
  }

  $('#portalSetupForm')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const fd = new FormData(e.target);
    try {
      const res = await postJson('api/portal_auth.php', {
        action: 'setup',
        username: fd.get('username'),
        password: fd.get('password'),
      });
      csrfToken = res.data.csrf_token;
      await checkPortalAuth();
    } catch (err) {
      setAuthMessage(err.message, 'error');
    }
  });

  $('#portalLoginForm')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const fd = new FormData(e.target);
    try {
      const res = await postJson('api/portal_auth.php', {
        action: 'login',
        username: fd.get('username'),
        password: fd.get('password'),
      });
      csrfToken = res.data.csrf_token;
      await checkPortalAuth();
    } catch (err) {
      setAuthMessage(err.message, 'error');
    }
  });

  $('#portalLogoutBtn')?.addEventListener('click', async () => {
    try {
      await postJson('api/portal_auth.php', { action: 'logout' });
      await checkPortalAuth();
    } catch (err) {
      toast(err.message, 'error');
    }
  });

  $('#portalRefreshBtn')?.addEventListener('click', loadPortalData);
  $('#portalSearch')?.addEventListener('input', renderInstallations);
  $('#portalStatusFilter')?.addEventListener('change', renderInstallations);

  $('#portalNewLicenseBtn')?.addEventListener('click', () => {
    updateNewLicenseDefaultPrice();
    $('#newLicenseDialog').showModal();
  });
  document.querySelectorAll('[data-close-portal-dialog]').forEach((btn) => {
    btn.addEventListener('click', () => $('#newLicenseDialog').close());
  });
  $('#newLicenseTier')?.addEventListener('change', updateNewLicenseDefaultPrice);
  $('#newLicenseCycle')?.addEventListener('change', updateNewLicenseDefaultPrice);

  $('#newLicenseForm')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const fd = new FormData(e.target);
    try {
      const res = await postJson('api/portal_licenses.php', {
        action: 'create',
        company_name: fd.get('company_name'),
        domain_host: fd.get('domain_host'),
        contact_name: fd.get('contact_name'),
        contact_phone: fd.get('contact_phone'),
        contact_email: fd.get('contact_email'),
        plan_tier: fd.get('plan_tier'),
        billing_cycle: fd.get('billing_cycle'),
        price_pkr: Number(fd.get('price_pkr')),
        notes: fd.get('notes'),
      });
      $('#newLicenseDialog').close();
      e.target.reset();
      toast(`License issued: ${res.data.license_key}`, 'success');
      await loadPortalData();
    } catch (err) {
      toast(err.message, 'error');
    }
  });

  $('#portalInstallRows')?.addEventListener('click', async (e) => {
    const btn = e.target.closest('button[data-act]');
    if (!btn) return;
    const id = Number(btn.dataset.id);
    const act = btn.dataset.act;
    try {
      if (act === 'activate') {
        await postJson('api/portal_licenses.php', { action: 'activate', id });
        toast('License activated');
      } else if (act === 'disable') {
        await postJson('api/portal_licenses.php', { action: 'disable', id });
        toast('License disabled', 'error');
      } else if (act === 'renew-monthly') {
        await postJson('api/portal_licenses.php', { action: 'renew', id, billing_cycle: 'monthly' });
        toast('License renewed (+1 month)');
      } else if (act === 'renew-yearly') {
        await postJson('api/portal_licenses.php', { action: 'renew', id, billing_cycle: 'yearly' });
        toast('License renewed (+1 year)');
      }
      await loadPortalData();
    } catch (err) {
      toast(err.message, 'error');
    }
  });

  $('#portalInstallRows')?.addEventListener('change', async (e) => {
    const sel = e.target.closest('select[data-act="change-plan"]');
    if (!sel) return;
    const id = Number(sel.dataset.id);
    try {
      await postJson('api/portal_licenses.php', {
        action: 'change_plan',
        id,
        plan_tier: sel.value,
        billing_cycle: sel.dataset.cycle || 'monthly',
      });
      toast(`Plan updated to ${sel.value.toUpperCase()}`);
      await loadPortalData();
    } catch (err) {
      toast(err.message, 'error');
    }
  });

  checkPortalAuth();
})();
