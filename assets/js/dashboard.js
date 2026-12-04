/**
 * OPCOM Dashboard Interactivity: KPI Counters, Solid Interactive Charts,
 * Interactive Deadline Calendar Widget, and Modern Flatpickr Meeting Modal
 */
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.kpi-counter').forEach((el) => {
    OPCOM.animateCounter(el, el.dataset.target || 0);
  });

  const data = window.OPCOM_DASHBOARD_DATA || {};
  const calendarItems = data.calendar_items || [];

  // 1. Interactive Status Chart (supports toggling vertical/horizontal)
  const statusCanvas = document.getElementById('statusChart');
  let statusChart = null;

  function renderStatusChart(indexAxis = 'x') {
    if (!statusCanvas || !window.Chart || !data.status_summary) return;
    if (statusChart) statusChart.destroy();
    const labels = Object.keys(data.status_summary);
    const values = Object.values(data.status_summary);

    statusChart = new Chart(statusCanvas, {
      type: 'bar',
      data: {
        labels,
        datasets: [{
          label: 'Actions',
          data: values,
          backgroundColor: ['#64748B', '#1D4ED8', '#D97706', '#059669', '#EA580C'],
          borderRadius: 8,
          borderSkipped: false,
          maxBarThickness: 40,
        }],
      },
      options: {
        indexAxis,
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        onClick: (_, elements) => {
          if (elements.length > 0) {
            const label = labels[elements[0].index];
            window.location.href = `${OPCOM.getBaseUrl()}/pages/action-tracker.php?status=${encodeURIComponent(label)}`;
          }
        },
        scales: {
          y: { beginAtZero: true, ticks: { precision: 0, color: '#475569' }, grid: { color: '#E2E8F0' } },
          x: { beginAtZero: true, ticks: { precision: 0, color: '#0F172A', font: { weight: '600', size: 11 } }, grid: { display: indexAxis === 'y', color: '#E2E8F0' } },
        },
      },
    });
  }

  renderStatusChart('x');
  document.querySelectorAll('.chart-toggle').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.chart-toggle').forEach((b) => b.classList.remove('active'));
      btn.classList.add('active');
      renderStatusChart(btn.dataset.chartDir || 'x');
    });
  });

  // 2. Priority Doughnut Chart
  const priorityCanvas = document.getElementById('priorityChart');
  if (priorityCanvas && window.Chart && data.priority_summary) {
    const labels = Object.keys(data.priority_summary);
    const values = Object.values(data.priority_summary);
    new Chart(priorityCanvas, {
      type: 'doughnut',
      data: {
        labels,
        datasets: [{
          data: values,
          backgroundColor: ['#DC2626', '#1D4ED8', '#0891B2', '#94A3B8'],
          borderColor: '#FFFFFF',
          borderWidth: 3,
          hoverOffset: 6,
        }],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '64%',
        onClick: (_, elements) => {
          if (elements.length > 0) {
            const label = labels[elements[0].index];
            window.location.href = `${OPCOM.getBaseUrl()}/pages/action-tracker.php?priority=${encodeURIComponent(label)}`;
          }
        },
        plugins: {
          legend: {
            position: 'right',
            labels: { usePointStyle: true, pointStyle: 'circle', padding: 16, color: '#0F172A', font: { size: 12, weight: '600' } },
          },
        },
      },
    });
  }

  // 3. Interactive Deadline Calendar Widget
  const calGrid = document.getElementById('cal-grid');
  const calMonthLabel = document.getElementById('cal-month-label');
  const calDayList = document.getElementById('cal-day-list');
  const calSelectedTitle = document.getElementById('cal-selected-title');
  const calSelectedCount = document.getElementById('cal-selected-count');

  const itemsByDate = {};
  calendarItems.forEach((item) => {
    if (!item.deadline) return;
    if (!itemsByDate[item.deadline]) itemsByDate[item.deadline] = [];
    itemsByDate[item.deadline].push(item);
  });

  const initialDateStr = data.meeting_date || new Date().toISOString().slice(0, 10);
  let viewDate = new Date(initialDateStr + 'T00:00:00');
  if (Number.isNaN(viewDate.getTime())) viewDate = new Date();
  let selectedIso = initialDateStr;

  function selectDay(iso) {
    selectedIso = iso;
    const list = itemsByDate[iso] || [];
    calSelectedTitle.textContent = OPCOM.formatDate(iso);
    calSelectedCount.textContent = list.length;

    if (!list.length) {
      calDayList.innerHTML = `
        <div class="p-6 text-center text-xs text-slate-400">
          No action deadlines on this date.<br/>
          <a href="${OPCOM.getBaseUrl()}/pages/submit-action.php" class="inline-block mt-2 text-blue-700 font-bold hover:underline">+ Schedule an action</a>
        </div>
      `;
    } else {
      calDayList.innerHTML = list.map((item) => `
        <a href="${OPCOM.getBaseUrl()}/pages/action-tracker.php?search=${encodeURIComponent(item.action_code)}"
           class="block p-3 rounded-xl bg-white border border-slate-200 hover:border-blue-500 transition">
          <div class="flex items-center justify-between gap-2">
            <span class="text-xs font-extrabold text-blue-700">${OPCOM.escapeHtml(item.action_code)}</span>
            ${OPCOM.flagBadge(item.deadline_flag || item.status)}
          </div>
          <div class="text-xs font-bold text-slate-900 mt-1 line-clamp-2">${OPCOM.escapeHtml(item.deliverable)}</div>
          <div class="text-[11px] text-slate-500 mt-1">${OPCOM.escapeHtml(item.business_area)} · ${OPCOM.escapeHtml(item.accountable_person || 'Unassigned')}</div>
        </a>
      `).join('');
    }
    renderCalendar();
  }

  function renderCalendar() {
    if (!calGrid) return;
    const year = viewDate.getFullYear();
    const month = viewDate.getMonth();
    calMonthLabel.textContent = new Date(year, month, 1).toLocaleDateString('en-US', { month: 'long', year: 'numeric' });

    const firstDay = new Date(year, month, 1).getDay();
    const daysInMonth = new Date(year, month + 1, 0).getDate();
    const todayIso = new Date().toISOString().slice(0, 10);

    let cells = '';
    for (let i = 0; i < firstDay; i++) {
      cells += `<div class="h-12 sm:h-20 rounded-xl bg-slate-50 border border-slate-100"></div>`;
    }

    for (let d = 1; d <= daysInMonth; d++) {
      const iso = `${year}-${String(month + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
      const dayItems = itemsByDate[iso] || [];
      const isSelected = iso === selectedIso;
      const isToday = iso === todayIso;

      const dotsHtml = dayItems.slice(0, 4).map((it) => {
        const col = it.status === 'Completed' ? '#059669'
          : (it.deadline_flag === 'Overdue' ? '#DC2626'
          : (it.deadline_flag === 'Due Soon' ? '#D97706' : '#1D4ED8'));
        return `<span class="w-2 h-2 rounded-full" style="background-color:${col}"></span>`;
      }).join('');

      cells += `
        <button type="button" data-cal-iso="${iso}"
          class="h-12 sm:h-20 p-1 sm:p-1.5 rounded-xl border text-left flex flex-col justify-between transition ${isSelected ? 'bg-blue-700 border-blue-700 text-white shadow-md' : (isToday ? 'bg-blue-50 border-blue-400 text-blue-900' : 'bg-white border-slate-200 hover:border-blue-400 hover:bg-blue-50/40 text-slate-800')}">
          <div class="flex items-center justify-between w-full">
            <span class="text-[11px] sm:text-xs font-extrabold">${d}</span>
            ${dayItems.length ? `<span class="text-[9px] sm:text-[10px] font-bold px-1 sm:px-1.5 rounded-full ${isSelected ? 'bg-white text-blue-800' : 'bg-blue-100 text-blue-800'}">${dayItems.length}</span>` : ''}
          </div>
          <div class="flex items-center gap-0.5 sm:gap-1 flex-wrap">${dotsHtml}</div>
        </button>
      `;
    }

    calGrid.innerHTML = cells;
  }

  calGrid?.addEventListener('click', (e) => {
    const btn = e.target.closest('button[data-cal-iso]');
    if (btn) selectDay(btn.dataset.calIso);
  });

  document.getElementById('cal-prev')?.addEventListener('click', () => {
    viewDate = new Date(viewDate.getFullYear(), viewDate.getMonth() - 1, 1);
    renderCalendar();
  });
  document.getElementById('cal-next')?.addEventListener('click', () => {
    viewDate = new Date(viewDate.getFullYear(), viewDate.getMonth() + 1, 1);
    renderCalendar();
  });
  document.getElementById('cal-today')?.addEventListener('click', () => {
    const now = new Date();
    viewDate = new Date(now.getFullYear(), now.getMonth(), 1);
    selectDay(now.toISOString().slice(0, 10));
  });

  selectDay(selectedIso);

  // 4. Edit Meeting Info Modal
  const modal = document.getElementById('meeting-modal');
  const openBtn = document.getElementById('edit-meeting-btn');
  const closeBtn = document.getElementById('close-meeting-modal');
  const cancelBtn = document.getElementById('cancel-meeting-modal');
  const form = document.getElementById('meeting-form');

  const openModal = () => {
    modal?.classList.remove('hidden');
    modal?.classList.add('flex');
    OPCOM.initDatePickers(modal);
  };
  const closeModal = () => {
    modal?.classList.add('hidden');
    modal?.classList.remove('flex');
  };

  openBtn?.addEventListener('click', openModal);
  closeBtn?.addEventListener('click', closeModal);
  cancelBtn?.addEventListener('click', closeModal);
  modal?.addEventListener('click', (e) => { if (e.target === modal) closeModal(); });

  form?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const body = Object.fromEntries(new FormData(form).entries());
    try {
      await OPCOM.api('settings.php', { method: 'POST', body });
      OPCOM.toast('Meeting details updated.', 'success');
      closeModal();
      setTimeout(() => window.location.reload(), 300);
    } catch (err) {
      OPCOM.toast(err.message, 'error');
    }
  });
});
