/**
 * OPCOM Dashboard: KPIs, Interactive Charts, Multi-Meeting Switcher & Drawer,
 * Working Next Meeting Scheduler, and Meetings + Deadlines Calendar
 */
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.kpi-counter').forEach((el) => {
    OPCOM.animateCounter(el, el.dataset.target || 0);
  });

  const data = window.OPCOM_DASHBOARD_DATA || {};
  const calendarItems = data.calendar_items || [];
  const allMeetings = data.meetings || [];
  const activeMeeting = data.active_meeting || {};

  // 1. Meeting Switcher Dropdown
  const switcher = document.getElementById('meeting-switcher');
  switcher?.addEventListener('change', () => {
    const scope = data.scope || 'all';
    window.location.href = `${OPCOM.getBaseUrl()}/pages/dashboard.php?meeting_id=${encodeURIComponent(switcher.value)}&scope=${encodeURIComponent(scope)}`;
  });

  // 2. Interactive Status & Priority Charts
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

  // 3. Interactive Meetings & Deadline Calendar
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

  const meetingsByDate = {};
  allMeetings.forEach((m) => {
    if (!m.meeting_date) return;
    if (!meetingsByDate[m.meeting_date]) meetingsByDate[m.meeting_date] = [];
    meetingsByDate[m.meeting_date].push(m);
  });

  const initialDateStr = data.meeting_date || OPCOM.phTodayIso();
  let viewDate = new Date(initialDateStr + 'T00:00:00');
  if (Number.isNaN(viewDate.getTime())) viewDate = new Date(OPCOM.phTodayIso() + 'T00:00:00');
  let selectedIso = initialDateStr;

  function formatTime12(t) {
    if (!t) return '';
    const [hh, mm] = t.split(':').map(Number);
    if (Number.isNaN(hh)) return t;
    const ampm = hh >= 12 ? 'PM' : 'AM';
    const h12 = (hh % 12) || 12;
    return `${h12}:${String(mm || 0).padStart(2, '0')} ${ampm}`;
  }

  function selectDay(iso) {
    selectedIso = iso;
    const list = itemsByDate[iso] || [];
    const dayMeetings = meetingsByDate[iso] || [];
    calSelectedTitle.textContent = OPCOM.formatDate(iso);
    calSelectedCount.textContent = list.length + dayMeetings.length;

    let html = '';
    if (dayMeetings.length) {
      html += dayMeetings.map((m) => `
        <a href="?meeting_id=${m.id}&scope=${encodeURIComponent(data.scope || 'all')}"
           class="block p-3 rounded-xl text-white transition hover:opacity-95" style="background-color: #0B2545;">
          <div class="flex items-center justify-between gap-2">
            <span class="px-2 py-0.5 rounded text-[10px] font-extrabold uppercase bg-blue-600 text-white">OPCOM Meeting</span>
            <span class="text-[11px] font-bold text-blue-200">${OPCOM.escapeHtml(formatTime12(m.meeting_time))}</span>
          </div>
          <div class="text-xs font-extrabold mt-1">${OPCOM.escapeHtml(m.meeting_title)}</div>
          <div class="text-[11px] text-blue-200 mt-0.5">${OPCOM.escapeHtml(m.location || 'Location TBD')} · ${(m.attendees || []).length} attendees</div>
        </a>
      `).join('');
    }

    if (list.length) {
      html += list.map((item) => `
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

    if (!html) {
      html = `
        <div class="p-6 text-center text-xs text-slate-400">
          No meetings or action deadlines on this date.<br/>
          <button type="button" data-quick-schedule="${iso}" class="inline-block mt-2 text-blue-700 font-bold hover:underline">+ Schedule meeting on this date</button>
        </div>
      `;
    }

    calDayList.innerHTML = html;
    renderCalendar();
  }

  function renderCalendar() {
    if (!calGrid) return;
    const year = viewDate.getFullYear();
    const month = viewDate.getMonth();
    calMonthLabel.textContent = new Date(year, month, 1).toLocaleDateString('en-US', { month: 'long', year: 'numeric' });

    const firstDay = new Date(year, month, 1).getDay();
    const daysInMonth = new Date(year, month + 1, 0).getDate();
    const todayIso = OPCOM.phTodayIso();

    let cells = '';
    for (let i = 0; i < firstDay; i++) {
      cells += `<div class="h-12 sm:h-20 rounded-xl bg-slate-50 border border-slate-100"></div>`;
    }

    for (let d = 1; d <= daysInMonth; d++) {
      const iso = `${year}-${String(month + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
      const dayItems = itemsByDate[iso] || [];
      const dayMeetings = meetingsByDate[iso] || [];
      const totalCount = dayItems.length + dayMeetings.length;
      const isSelected = iso === selectedIso;
      const isToday = iso === todayIso;

      let dotsHtml = dayMeetings.map(() => `<span class="w-2.5 h-2.5 rounded-sm" style="background-color:${isSelected ? '#FFFFFF' : '#0B2545'}"></span>`).join('');
      dotsHtml += dayItems.slice(0, 4).map((it) => {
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
            ${totalCount ? `<span class="text-[9px] sm:text-[10px] font-bold px-1 sm:px-1.5 rounded-full ${isSelected ? 'bg-white text-blue-800' : 'bg-blue-100 text-blue-800'}">${totalCount}</span>` : ''}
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

  calDayList?.addEventListener('click', (e) => {
    const btn = e.target.closest('button[data-quick-schedule]');
    if (btn) {
      openMeetingDrawer('new', { meeting_date: btn.dataset.quickSchedule });
    }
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
    const todayStr = OPCOM.phTodayIso();
    const now = new Date(todayStr + 'T00:00:00');
    viewDate = new Date(now.getFullYear(), now.getMonth(), 1);
    selectDay(todayStr);
  });

  selectDay(selectedIso);

  // 4. Attendees View Modal
  const attModal = document.getElementById('attendees-modal');
  document.getElementById('view-attendees-btn')?.addEventListener('click', () => {
    attModal?.classList.remove('hidden');
    attModal?.classList.add('flex');
  });
  document.getElementById('close-attendees-modal')?.addEventListener('click', () => {
    attModal?.classList.add('hidden');
    attModal?.classList.remove('flex');
  });
  attModal?.addEventListener('click', (e) => {
    if (e.target === attModal) {
      attModal.classList.add('hidden');
      attModal.classList.remove('flex');
    }
  });

  // 5. Add / Edit / Schedule Next Meeting Slide-Over Drawer
  const modal = document.getElementById('meeting-modal');
  const form = document.getElementById('meeting-form');
  const drawerTitle = document.getElementById('meeting-drawer-title');
  const mfId = document.getElementById('mf-id');
  const mfTitle = document.getElementById('mf-title');
  const mfSubtitle = document.getElementById('mf-subtitle');
  const mfDate = document.getElementById('mf-date');
  const mfTime = document.getElementById('mf-time');
  const mfStatus = document.getElementById('mf-status');
  const mfLocation = document.getElementById('mf-location');
  const mfChair = document.getElementById('mf-chair');
  const mfPrep = document.getElementById('mf-prep');
  const mfNextDate = document.getElementById('mf-next-date');
  const mfNextTime = document.getElementById('mf-next-time');
  const mfNextLoc = document.getElementById('mf-next-location');
  const mfScheduleNext = document.getElementById('mf-schedule-next');
  const mfNotes = document.getElementById('mf-notes');
  const delBtn = document.getElementById('delete-meeting-btn');
  const attBox = document.getElementById('mf-attendees-box');
  const customAttInp = document.getElementById('mf-custom-attendee');

  function setAttendeesCheckboxes(selectedList = []) {
    const set = new Set(selectedList);
    // Add any custom attendees not already in checkboxes
    set.forEach((name) => {
      const exists = Array.from(attBox.querySelectorAll('.att-check')).some((c) => c.value === name);
      if (!exists) addGuestChip(name, true);
    });
    attBox.querySelectorAll('.att-check').forEach((chk) => {
      chk.checked = set.has(chk.value);
    });
  }

  function addGuestChip(name, checked = true) {
    const lbl = document.createElement('label');
    lbl.className = 'att-chip inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border border-blue-300 bg-blue-50 text-xs font-semibold text-blue-900 cursor-pointer';
    lbl.innerHTML = `<input type="checkbox" class="att-check rounded border-slate-300 text-blue-700" value="${OPCOM.escapeHtml(name)}" ${checked ? 'checked' : ''} /><span>${OPCOM.escapeHtml(name)}</span>`;
    attBox.appendChild(lbl);
  }

  document.getElementById('mf-add-guest-btn')?.addEventListener('click', () => {
    const val = customAttInp.value.trim();
    if (!val) return;
    const exists = Array.from(attBox.querySelectorAll('.att-check')).some((c) => c.value.toLowerCase() === val.toLowerCase());
    if (!exists) addGuestChip(val, true);
    customAttInp.value = '';
  });

  document.getElementById('att-select-all')?.addEventListener('click', () => {
    attBox.querySelectorAll('.att-check').forEach((c) => { c.checked = true; });
  });
  document.getElementById('att-clear')?.addEventListener('click', () => {
    attBox.querySelectorAll('.att-check').forEach((c) => { c.checked = false; });
  });

  function openMeetingDrawer(mode = 'edit', prefill = {}) {
    OPCOM.initDatePickers(modal);

    if (mode === 'edit') {
      const m = prefill.id ? (allMeetings.find((x) => Number(x.id) === Number(prefill.id)) || activeMeeting) : activeMeeting;
      drawerTitle.textContent = 'Edit OPCOM Meeting';
      mfId.value = m.id || '';
      mfTitle.value = m.meeting_title || 'OPCOM | MEETING ACTION DASHBOARD';
      mfSubtitle.value = m.meeting_subtitle || '';
      if (mfDate._flatpickr) mfDate._flatpickr.setDate(m.meeting_date || '', false);
      else mfDate.value = m.meeting_date || '';
      mfTime.value = m.meeting_time || '09:00';
      mfStatus.value = m.status || 'Scheduled';
      mfLocation.value = m.location || '';
      mfChair.value = m.meeting_chair || 'OPCOM';
      mfPrep.value = m.prepared_by || 'JM';
      if (mfNextDate._flatpickr) {
        if (m.next_meeting_date) mfNextDate._flatpickr.setDate(m.next_meeting_date, false);
        else mfNextDate._flatpickr.clear();
      } else {
        mfNextDate.value = m.next_meeting_date || '';
      }
      mfNextTime.value = m.next_meeting_time || '';
      mfNextLoc.value = m.next_meeting_location || '';
      mfNotes.value = m.executive_notes || '';
      setAttendeesCheckboxes(m.attendees || []);
      delBtn.classList.toggle('hidden', allMeetings.length <= 1);
    } else {
      drawerTitle.textContent = mode === 'next' ? 'Schedule Next OPCOM Meeting' : 'Add New OPCOM Meeting';
      mfId.value = '';
      mfTitle.value = prefill.meeting_title || activeMeeting.meeting_title || 'OPCOM | MEETING ACTION DASHBOARD';
      mfSubtitle.value = activeMeeting.meeting_subtitle || 'Management minutes, commitments, accountability and results monitoring';
      const defaultDate = prefill.meeting_date || activeMeeting.next_meeting_date || OPCOM.phTodayIso();
      if (mfDate._flatpickr) {
        if (defaultDate) mfDate._flatpickr.setDate(defaultDate, false);
        else mfDate._flatpickr.clear();
      } else {
        mfDate.value = defaultDate;
      }
      mfTime.value = prefill.meeting_time || activeMeeting.next_meeting_time || activeMeeting.meeting_time || '09:00';
      mfStatus.value = 'Scheduled';
      mfLocation.value = prefill.location || activeMeeting.next_meeting_location || activeMeeting.location || '';
      mfChair.value = activeMeeting.meeting_chair || 'OPCOM';
      mfPrep.value = activeMeeting.prepared_by || 'JM';
      if (mfNextDate._flatpickr) mfNextDate._flatpickr.clear();
      else mfNextDate.value = '';
      mfNextTime.value = '';
      mfNextLoc.value = '';
      mfNotes.value = '';
      setAttendeesCheckboxes(activeMeeting.attendees || []);
      delBtn.classList.add('hidden');
    }

    modal?.classList.remove('hidden');
    modal?.classList.add('flex');
  }

  function closeModal() {
    modal?.classList.add('hidden');
    modal?.classList.remove('flex');
  }

  document.getElementById('add-meeting-btn')?.addEventListener('click', () => openMeetingDrawer('new'));
  document.getElementById('add-meeting-btn-2')?.addEventListener('click', () => openMeetingDrawer('new'));
  document.getElementById('edit-meeting-btn')?.addEventListener('click', () => openMeetingDrawer('edit'));
  document.getElementById('schedule-next-btn')?.addEventListener('click', () => openMeetingDrawer('next'));
  document.querySelectorAll('[data-edit-meeting-id]').forEach((btn) => {
    btn.addEventListener('click', () => openMeetingDrawer('edit', { id: btn.dataset.editMeetingId }));
  });

  document.getElementById('close-meeting-modal')?.addEventListener('click', closeModal);
  document.getElementById('cancel-meeting-modal')?.addEventListener('click', closeModal);
  modal?.addEventListener('click', (e) => { if (e.target === modal) closeModal(); });

  delBtn?.addEventListener('click', async () => {
    const id = mfId.value;
    if (!id) return;
    try {
      const res = await OPCOM.api(`meetings.php?id=${id}`, { method: 'DELETE' });
      OPCOM.toast(res.message, 'info');
      window.location.href = `${OPCOM.getBaseUrl()}/pages/dashboard.php`;
    } catch (err) {
      OPCOM.toast(err.message, 'error');
    }
  });

  form?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const body = Object.fromEntries(new FormData(form).entries());
    body.attendees = Array.from(attBox.querySelectorAll('.att-check:checked')).map((c) => c.value);
    body.schedule_next_meeting = mfScheduleNext.checked;

    const btn = document.getElementById('save-meeting-btn');
    btn.disabled = true;
    btn.textContent = 'Saving...';

    try {
      const isEdit = Boolean(body.id);
      const res = await OPCOM.api(isEdit ? `meetings.php?id=${body.id}` : 'meetings.php', {
        method: isEdit ? 'PUT' : 'POST',
        body,
      });
      OPCOM.toast(res.message, 'success');
      closeModal();
      const targetId = res.meeting?.id || activeMeeting.id;
      window.location.href = `${OPCOM.getBaseUrl()}/pages/dashboard.php?meeting_id=${targetId}&scope=${encodeURIComponent(data.scope || 'all')}`;
    } catch (err) {
      OPCOM.toast(err.message, 'error');
      btn.disabled = false;
      btn.textContent = 'Save Meeting';
    }
  });
});
