/**
 * Internity — OJT Async Fetch Workflows, Client Validation, & Chart.js Dashboards
 */
import { apiFetch, escapeHtml, showAppToast } from './app.js';

const LOG_BADGES = {
    draft: 'bg-secondary',
    submitted: 'bg-warning text-dark',
    under_review: 'bg-info text-dark',
    approved: 'bg-success',
    revision_requested: 'bg-danger',
};

function formatStatusLabel(status) {
    return (status || '').replace(/_/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase());
}

/**
 * 1. Student Attendance Clock-In / Clock-Out (AJAX + Live Elapsed Timer)
 */
function initStudentAttendanceClock() {
    const clockInBtn = document.getElementById('clockInBtn');
    const clockOutBtn = document.getElementById('clockOutBtn');
    const timerEl = document.getElementById('liveSessionTimer');

    if (timerEl && timerEl.dataset.clockIn) {
        const start = new Date(timerEl.dataset.clockIn).getTime();
        const updateTimer = () => {
            const elapsedSec = Math.max(0, Math.floor((Date.now() - start) / 1000));
            const h = String(Math.floor(elapsedSec / 3600)).padStart(2, '0');
            const m = String(Math.floor((elapsedSec % 3600) / 60)).padStart(2, '0');
            const s = String(elapsedSec % 60).padStart(2, '0');
            timerEl.textContent = `${h}:${m}:${s}`;
        };
        updateTimer();
        window.setInterval(updateTimer, 1000);
    }

    clockInBtn?.addEventListener('click', async () => {
        clockInBtn.disabled = true;
        try {
            const data = await apiFetch(clockInBtn.dataset.url, { method: 'POST' });
            showAppToast(data.message || 'Clocked in!');
            window.setTimeout(() => window.location.reload(), 650);
        } catch (error) {
            showAppToast(error.message || 'Could not clock in.', true);
            clockInBtn.disabled = false;
        }
    });

    clockOutBtn?.addEventListener('click', async () => {
        clockOutBtn.disabled = true;
        try {
            const data = await apiFetch(clockOutBtn.dataset.url, { method: 'POST' });
            showAppToast(data.message || 'Clocked out!');
            window.setTimeout(() => window.location.reload(), 650);
        } catch (error) {
            showAppToast(error.message || 'Could not clock out.', true);
            clockOutBtn.disabled = false;
        }
    });
}

/**
 * 2. Supervisor Attendance Approve & Reject Modal (AJAX)
 */
function initAttendanceReview() {
    document.querySelectorAll('.btn-approve-session').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const row = btn.closest('tr');
            btn.disabled = true;
            try {
                const payload = await apiFetch(btn.dataset.url, { method: 'PATCH' });
                if (row) {
                    const statusCell = row.querySelector('.session-status-cell');
                    const actionsCell = row.querySelector('.session-actions-cell');
                    if (statusCell) {
                        statusCell.innerHTML = '<span class="badge bg-success">Approved</span>';
                    }
                    if (actionsCell) {
                        actionsCell.innerHTML = `<small class="text-secondary">Approved by ${escapeHtml(payload.approver || 'You')}</small>`;
                    }
                }
                showAppToast(payload.message || 'Attendance approved.');
            } catch (error) {
                showAppToast(error.message || 'Approval failed.', true);
                btn.disabled = false;
            }
        });
    });

    const rejectForm = document.getElementById('rejectSessionForm');
    const rejectReason = document.getElementById('rejectSessionReason');
    const rejectSummary = document.getElementById('rejectSessionSummary');
    let activeRejectRow = null;

    document.querySelectorAll('.btn-open-reject-modal').forEach((btn) => {
        btn.addEventListener('click', () => {
            activeRejectRow = btn.closest('tr');
            if (rejectForm) {
                rejectForm.dataset.url = btn.dataset.url || '';
            }
            if (rejectSummary) {
                rejectSummary.textContent = btn.dataset.summary || '';
            }
            if (rejectReason) {
                rejectReason.value = '';
            }
        });
    });

    rejectForm?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const url = rejectForm.dataset.url;
        const reason = rejectReason?.value.trim() || '';
        if (reason.length < 5) {
            showAppToast('Please enter a rejection reason (at least 5 characters).', true);
            return;
        }

        const submitBtn = rejectForm.querySelector('button[type="submit"]');
        if (submitBtn) submitBtn.disabled = true;

        try {
            const payload = await apiFetch(url, {
                method: 'PATCH',
                body: JSON.stringify({ rejection_reason: reason }),
            });

            if (activeRejectRow) {
                const statusCell = activeRejectRow.querySelector('.session-status-cell');
                const actionsCell = activeRejectRow.querySelector('.session-actions-cell');
                if (statusCell) {
                    statusCell.innerHTML = `<span class="badge bg-danger">Rejected</span><div class="small text-danger mt-1">${escapeHtml(reason)}</div>`;
                }
                if (actionsCell) {
                    actionsCell.innerHTML = `<small class="text-secondary">Rejected by ${escapeHtml(payload.approver || 'You')}</small>`;
                }
            }

            const modalEl = document.getElementById('rejectSessionModal');
            if (modalEl && window.bootstrap) {
                window.bootstrap.Modal.getInstance(modalEl)?.hide();
            }
            showAppToast(payload.message || 'Attendance session rejected.');
        } catch (error) {
            showAppToast(error.message || 'Rejection failed.', true);
        } finally {
            if (submitBtn) submitBtn.disabled = false;
        }
    });
}

/**
 * 3. Supervisor Daily Log AJAX Filter + Review Modal
 */
function initDailyLogReview() {
    const filterForm = document.getElementById('dailyLogFilterForm');
    const tbody = document.getElementById('dailyLogsTableBody');
    const countEl = document.getElementById('dailyLogCount');
    const reviewForm = document.getElementById('dailyLogReviewForm');

    const bindModalTriggers = () => {
        document.querySelectorAll('.btn-review-log').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (!reviewForm) return;
                reviewForm.dataset.url = btn.dataset.url || '';
                reviewForm.dataset.logId = btn.dataset.logId || '';
                document.getElementById('modalLogMeta').textContent = `${btn.dataset.student || ''} (${btn.dataset.date || ''})`;
                document.getElementById('modalLogTasks').textContent = btn.dataset.tasks || '';
                document.getElementById('modalLogChallenges').textContent = btn.dataset.challenges || 'None noted.';
                document.getElementById('modalLogLearnings').textContent = btn.dataset.learnings || 'None noted.';
                const feedbackInput = document.getElementById('modalLogFeedback');
                if (feedbackInput) feedbackInput.value = btn.dataset.feedback || '';
            });
        });
    };

    bindModalTriggers();

    if (filterForm && tbody) {
        const searchUrl = filterForm.dataset.searchUrl;
        const studentSelect = document.getElementById('logFilterStudent');
        const statusSelect = document.getElementById('logFilterStatus');
        const dateInput = document.getElementById('logFilterDate');
        const resetBtn = document.getElementById('logFilterReset');

        const runFilter = async () => {
            const params = new URLSearchParams();
            if (studentSelect?.value) params.set('student_id', studentSelect.value);
            if (statusSelect?.value) params.set('status', statusSelect.value);
            if (dateInput?.value) params.set('date', dateInput.value);

            const url = params.toString() ? `${searchUrl}?${params.toString()}` : searchUrl;
            try {
                const payload = await apiFetch(url, { method: 'GET' });
                const rows = payload.data ?? [];
                if (countEl) countEl.textContent = String(payload.count ?? rows.length);

                if (!rows.length) {
                    tbody.innerHTML = '<tr><td colspan="5" class="text-center py-5 text-secondary">No daily logs match your filter.</td></tr>';
                    return;
                }

                tbody.innerHTML = rows.map((log) => {
                    const badge = LOG_BADGES[log.status] ?? 'bg-secondary';
                    const snippet = log.tasks_completed.length > 90
                        ? `${log.tasks_completed.slice(0, 90)}...`
                        : log.tasks_completed;
                    return `
                        <tr data-log-row="${escapeHtml(String(log.id))}">
                            <td class="ps-4">
                                <div class="fw-semibold">${escapeHtml(log.student_name)}</div>
                                <small class="text-secondary font-monospace">${escapeHtml(log.student_number)}</small>
                            </td>
                            <td class="text-nowrap">${escapeHtml(log.log_date)}</td>
                            <td>
                                <div class="small">${escapeHtml(snippet)}</div>
                                ${log.feedback ? `<small class="text-info d-block mt-1">Feedback: ${escapeHtml(log.feedback)}</small>` : ''}
                            </td>
                            <td class="log-status-cell">
                                <span class="badge ${badge}">${escapeHtml(formatStatusLabel(log.status))}</span>
                            </td>
                            <td class="text-end pe-4">
                                <button type="button"
                                        class="btn btn-sm btn-outline-secondary btn-review-log"
                                        data-bs-toggle="modal"
                                        data-bs-target="#dailyLogReviewModal"
                                        data-log-id="${escapeHtml(String(log.id))}"
                                        data-url="${escapeHtml(log.review_url)}"
                                        data-student="${escapeHtml(log.student_name)}"
                                        data-date="${escapeHtml(log.log_date)}"
                                        data-tasks="${escapeHtml(log.tasks_completed)}"
                                        data-challenges="${escapeHtml(log.challenges)}"
                                        data-learnings="${escapeHtml(log.learnings)}"
                                        data-feedback="${escapeHtml(log.feedback)}">
                                    <i class="bi bi-journal-check me-1"></i> Review
                                </button>
                            </td>
                        </tr>
                    `;
                }).join('');

                bindModalTriggers();
            } catch (error) {
                showAppToast(error.message || 'Failed to filter daily logs.', true);
            }
        };

        filterForm.addEventListener('submit', (e) => {
            e.preventDefault();
            runFilter();
        });
        studentSelect?.addEventListener('change', runFilter);
        statusSelect?.addEventListener('change', runFilter);
        dateInput?.addEventListener('change', runFilter);
        resetBtn?.addEventListener('click', () => {
            if (studentSelect) studentSelect.value = '';
            if (statusSelect) statusSelect.value = '';
            if (dateInput) dateInput.value = '';
            runFilter();
        });
    }

    reviewForm?.querySelectorAll('button[data-review-status]').forEach((actionBtn) => {
        actionBtn.addEventListener('click', async () => {
            const status = actionBtn.dataset.reviewStatus;
            const feedback = document.getElementById('modalLogFeedback')?.value.trim() || '';
            if (status === 'revision_requested' && !feedback) {
                showAppToast('Please provide feedback when requesting revisions.', true);
                return;
            }

            actionBtn.disabled = true;
            try {
                const payload = await apiFetch(reviewForm.dataset.url, {
                    method: 'PATCH',
                    body: JSON.stringify({ status, feedback }),
                });

                const row = document.querySelector(`tr[data-log-row="${reviewForm.dataset.logId}"]`);
                if (row) {
                    const statusCell = row.querySelector('.log-status-cell');
                    if (statusCell) {
                        const badge = LOG_BADGES[payload.status] ?? 'bg-secondary';
                        statusCell.innerHTML = `<span class="badge ${badge}">${escapeHtml(formatStatusLabel(payload.status))}</span>`;
                    }
                }

                const modalEl = document.getElementById('dailyLogReviewModal');
                if (modalEl && window.bootstrap) {
                    window.bootstrap.Modal.getInstance(modalEl)?.hide();
                }
                showAppToast(payload.message || 'Daily log updated.');
            } catch (error) {
                showAppToast(error.message || 'Unable to save review.', true);
            } finally {
                actionBtn.disabled = false;
            }
        });
    });
}

/**
 * 4. Student Risk Monitoring AJAX Table Filter (Faculty Advisor)
 */
function initRiskMonitoringTable() {
    const form = document.getElementById('riskFilterForm');
    const tbody = document.getElementById('riskTableBody');
    const riskSelect = document.getElementById('riskLevelFilter');
    const searchInput = document.getElementById('riskSearchInput');
    const resetBtn = document.getElementById('riskFilterReset');
    const countEl = document.getElementById('riskResultCount');

    if (!form || !tbody || !riskSelect || !searchInput) {
        return;
    }

    const dataUrl = form.dataset.url;
    let timer = null;

    const render = (items) => {
        if (!items.length) {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center py-5 text-secondary">No students match the selected risk filter.</td></tr>';
            return;
        }

        tbody.innerHTML = items.map((item) => {
            const r = item.risk;
            const reasonsHtml = (r.reasons || []).map((txt) => `<li>${escapeHtml(txt)}</li>`).join('');
            return `
                <tr>
                    <td class="ps-4">
                        <div class="fw-semibold">${escapeHtml(item.student_name)}</div>
                        <small class="text-secondary font-monospace">${escapeHtml(item.student_number)} &middot; ${escapeHtml(item.company_name)}</small>
                    </td>
                    <td>
                        <span class="badge ${escapeHtml(r.badge_class)}">${escapeHtml(r.label)}</span>
                    </td>
                    <td>
                        <div class="small fw-semibold">${escapeHtml(String(r.approved_hours))} / ${escapeHtml(String(item.required_hours))} hrs (${escapeHtml(String(r.completion_percentage))}%)</div>
                        <div class="progress mt-1" style="height: 6px;">
                            <div class="progress-bar bg-warning" style="width: ${Number(r.completion_percentage)}%"></div>
                        </div>
                    </td>
                    <td class="small">
                        <div>Missing reports: <strong>${escapeHtml(String(r.missing_reports))}</strong></div>
                        <div>Overdue milestones: <strong>${escapeHtml(String(r.overdue_milestones))}</strong></div>
                    </td>
                    <td>
                        <ul class="small mb-0 ps-3 text-secondary">${reasonsHtml}</ul>
                    </td>
                    <td class="text-end pe-4 text-nowrap">
                        <a href="${escapeHtml(item.detail_url)}" class="btn btn-sm btn-outline-secondary">Profile</a>
                        <a href="${escapeHtml(item.pdf_url)}" class="btn btn-sm btn-outline-warning" title="Download PDF Summary"><i class="bi bi-file-earmark-pdf"></i></a>
                    </td>
                </tr>
            `;
        }).join('');
    };

    const run = async () => {
        const params = new URLSearchParams();
        if (riskSelect.value) params.set('risk', riskSelect.value);
        if (searchInput.value.trim()) params.set('search', searchInput.value.trim());

        const url = params.toString() ? `${dataUrl}?${params.toString()}` : dataUrl;
        try {
            const payload = await apiFetch(url, { method: 'GET' });
            render(payload.data ?? []);
            if (countEl) countEl.textContent = String(payload.count ?? 0);
        } catch (error) {
            showAppToast(error.message || 'Failed to load risk data.', true);
        }
    };

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        run();
    });
    riskSelect.addEventListener('change', run);
    searchInput.addEventListener('input', () => {
        window.clearTimeout(timer);
        timer = window.setTimeout(run, 250);
    });
    resetBtn?.addEventListener('click', () => {
        riskSelect.value = '';
        searchInput.value = '';
        run();
    });
}

/**
 * 5. Client-Side PDF Upload Validation (MIME & 5MB size check)
 */
function initPdfClientValidation() {
    document.querySelectorAll('input[type="file"][data-pdf-validate]').forEach((input) => {
        input.addEventListener('change', () => {
            const file = input.files?.[0];
            if (!file) return;

            const maxBytes = Number(input.dataset.maxBytes || 5242880);
            if (file.type !== 'application/pdf' && !file.name.toLowerCase().endsWith('.pdf')) {
                showAppToast('Only PDF (.pdf) documents are allowed.', true);
                input.value = '';
                return;
            }

            if (file.size > maxBytes) {
                showAppToast('File exceeds the 5 MB maximum upload limit.', true);
                input.value = '';
            }
        });
    });
}

/**
 * 6. Dashboard Chart.js Visualizations (Asynchronous JSON from /api/dashboard/charts)
 */
async function initDashboardCharts() {
    const primaryCanvas = document.getElementById('dashboardWeeklyHoursChart');
    const secondaryCanvas = document.getElementById('dashboardSecondaryChart');

    if ((!primaryCanvas && !secondaryCanvas) || !window.Chart) {
        return;
    }

    const endpoint = primaryCanvas?.dataset.url || secondaryCanvas?.dataset.url || '/api/dashboard/charts';

    try {
        const data = await apiFetch(endpoint, { method: 'GET' });
        const ChartLib = window.Chart;

        if (primaryCanvas && data.weekly_hours) {
            new ChartLib(primaryCanvas, {
                type: 'bar',
                data: {
                    labels: data.weekly_hours.labels,
                    datasets: [
                        {
                            label: 'Approved OJT Hours',
                            data: data.weekly_hours.hours,
                            backgroundColor: 'rgba(245, 158, 11, 0.82)',
                            borderColor: '#d97706',
                            borderWidth: 1,
                            borderRadius: 6,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        y: { beginAtZero: true, title: { display: true, text: 'Hours' } },
                    },
                },
            });
        }

        if (secondaryCanvas) {
            let labels = [];
            let values = [];
            let colors = [];

            if (data.role === 'student' && data.completion) {
                labels = ['Approved Hours', 'Pending Approval', 'Remaining Hours'];
                values = [data.completion.approved, data.completion.pending, data.completion.remaining];
                colors = ['#16a34a', '#f59e0b', '#cbd5e1'];
            } else if (data.risk_distribution) {
                labels = data.risk_distribution.labels;
                values = data.risk_distribution.values;
                colors = ['#16a34a', '#0284c7', '#f59e0b', '#dc2626'];
            } else if (data.users_by_role) {
                labels = data.users_by_role.labels;
                values = data.users_by_role.values;
                colors = ['#f59e0b', '#0284c7', '#16a34a', '#0e1011'];
            }

            new ChartLib(secondaryCanvas, {
                type: 'doughnut',
                data: {
                    labels,
                    datasets: [{ data: values, backgroundColor: colors, borderWidth: 0 }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '64%',
                    plugins: {
                        legend: { position: 'bottom' },
                    },
                },
            });
        }
    } catch (error) {
        // Non-fatal: dashboard remains usable even if chart endpoint fails
        console.error('Chart initialization failed:', error);
    }
}

document.addEventListener('DOMContentLoaded', () => {
    initStudentAttendanceClock();
    initAttendanceReview();
    initDailyLogReview();
    initRiskMonitoringTable();
    initPdfClientValidation();
    initDashboardCharts();
});
