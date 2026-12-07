/**
 * HomeCare Admin Interactions
 * - Fetch + JSON: Dynamic technician matching & live slot conflict checks
 * - Hand-written SVG charts: Monthly requests bar chart & Top services horizontal chart
 */
(function () {
    'use strict';

    const esc = window.HomeCare.escapeHtml;

    // -------------------------------------------------------------------------
    // 1. Live Slot Availability Fetch (Matching page & Appointments page)
    // -------------------------------------------------------------------------
    async function fetchAndRenderSlots(techId, date, duration, targetContainer, autoFillTimes) {
        if (!targetContainer || !techId || !date) return;
        targetContainer.innerHTML = '<div class="slot-box muted">Checking technician schedule...</div>';

        try {
            const url = 'index.php?route=api/available-slots&technician_id=' + encodeURIComponent(techId)
                + '&date=' + encodeURIComponent(date)
                + '&duration=' + encodeURIComponent(duration || 90);
            const res = await fetch(url);
            const data = await res.json();

            if (!res.ok || !data.success) {
                targetContainer.innerHTML = '<div class="slot-box slot-busy">' + esc(data.error || 'Could not load slots.') + '</div>';
                return;
            }

            const slots = data.schedule.slots || [];
            targetContainer.innerHTML = slots.map(function (slot) {
                const cls = slot.available ? 'slot-free' : 'slot-busy';
                const statusText = slot.available
                    ? 'Available (' + esc(slot.start_time) + '–' + esc(slot.end_time) + ')'
                    : 'Conflict: ' + esc(slot.conflict);

                return '<div class="slot-box ' + cls + '">'
                    + '<strong>' + esc(slot.label) + '</strong><br>'
                    + '<span>' + statusText + '</span>'
                    + '</div>';
            }).join('');

            if (autoFillTimes) {
                const periodSel = document.getElementById('assign-period');
                const startInput = document.getElementById('assign-start');
                const endInput = document.getElementById('assign-end');
                if (periodSel && startInput && endInput) {
                    const matchSlot = slots.find(function (s) { return s.period === periodSel.value; });
                    if (matchSlot) {
                        startInput.value = matchSlot.start_time;
                        endInput.value = matchSlot.end_time;
                    }
                }
            }
        } catch (err) {
            targetContainer.innerHTML = '<div class="slot-box slot-busy">Network error checking schedule.</div>';
        }
    }

    // Matching page slot wiring
    const assignTech = document.getElementById('assign-tech');
    const assignDate = document.getElementById('assign-date');
    const assignPeriod = document.getElementById('assign-period');
    const liveSlotsBox = document.getElementById('live-slots-box');
    const checkSlotsBtn = document.getElementById('check-slots-btn');
    const matchForm = document.getElementById('matching-criteria-form');
    const reqDuration = matchForm ? parseInt(matchForm.getAttribute('data-duration') || '90', 10) : 90;

    function triggerMatchingSlots(autoFill) {
        if (assignTech && assignDate && liveSlotsBox && assignTech.value) {
            fetchAndRenderSlots(assignTech.value, assignDate.value, reqDuration, liveSlotsBox, autoFill);
        }
    }

    if (checkSlotsBtn) {
        checkSlotsBtn.addEventListener('click', function () { triggerMatchingSlots(true); });
    }
    if (assignTech) {
        assignTech.addEventListener('change', function () { triggerMatchingSlots(true); });
    }
    if (assignDate) {
        assignDate.addEventListener('change', function () { triggerMatchingSlots(true); });
    }
    if (assignPeriod) {
        assignPeriod.addEventListener('change', function () { triggerMatchingSlots(true); });
    }

    // Delegate Select & Check Slots buttons (also works after fetch re-render)
    const resultsContainer = document.getElementById('matching-results-container');
    if (resultsContainer) {
        resultsContainer.addEventListener('click', function (e) {
            const btn = e.target.closest('[data-select-technician]');
            if (!btn || !assignTech) return;
            assignTech.value = btn.getAttribute('data-select-technician') || '';
            if (assignDate && document.getElementById('match-date')) {
                assignDate.value = document.getElementById('match-date').value;
            }
            if (assignPeriod && document.getElementById('match-period')) {
                assignPeriod.value = document.getElementById('match-period').value;
            }
            triggerMatchingSlots(true);
            assignTech.scrollIntoView({ behavior: 'smooth', block: 'center' });
        });
    }

    // Trigger initial slot check on matching page if a top candidate is preselected
    if (assignTech && assignTech.value && liveSlotsBox) {
        triggerMatchingSlots(false);
    }

    // -------------------------------------------------------------------------
    // 2. Dynamic Technician Matching Recalculation via Fetch + JSON
    // -------------------------------------------------------------------------
    if (matchForm && resultsContainer) {
        matchForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            const requestId = matchForm.getAttribute('data-request-id');
            const date = (document.getElementById('match-date') || {}).value;
            const period = (document.getElementById('match-period') || {}).value;
            const loading = document.getElementById('matching-loading');
            const eligibleCount = document.getElementById('eligible-count');
            const excludedBox = document.getElementById('excluded-results-container');

            if (loading) loading.hidden = false;

            try {
                const url = 'index.php?route=api/technician-matching&request_id=' + encodeURIComponent(requestId)
                    + '&date=' + encodeURIComponent(date)
                    + '&period=' + encodeURIComponent(period);
                const res = await fetch(url);
                const data = await res.json();

                if (!res.ok || !data.success) {
                    window.alert(data.error || 'Could not recalculate matching.');
                    return;
                }

                const eligible = data.ranking.eligible || [];
                const excluded = data.ranking.excluded || [];

                if (eligibleCount) {
                    eligibleCount.textContent = eligible.length + ' eligible';
                }

                if (eligible.length === 0) {
                    resultsContainer.innerHTML = '<div class="empty-state"><p>No technicians meet all eligibility criteria for '
                        + esc(date) + ' (' + esc(period) + ').</p></div>';
                } else {
                    resultsContainer.innerHTML = eligible.map(function (t, idx) {
                        const sPct = Math.round(t.scores.S * 100);
                        const aPct = Math.round(t.scores.A * 100);
                        const lPct = Math.round(t.scores.L * 100);
                        const wPct = Math.round(t.scores.W * 100);
                        return '<article class="match-card ' + (idx === 0 ? 'top-match' : '') + '">'
                            + '<div>'
                            + '  <div style="display:flex; align-items:center; gap:0.5rem; flex-wrap:wrap;">'
                            + '    <span class="badge ' + (idx === 0 ? 'badge-success' : 'badge-info') + '">#' + (idx + 1) + (idx === 0 ? ' Recommended' : '') + '</span>'
                            + '    <strong>' + esc(t.full_name) + '</strong>'
                            + '    <span class="muted text-sm">(' + esc(t.specialty) + ')</span>'
                            + '  </div>'
                            + '  <div class="muted text-sm" style="margin-top:0.35rem;">' + esc((t.reasons || []).join(' • ')) + '</div>'
                            + '  <div class="score-bars">'
                            + '    <div class="score-metric"><div>Specialty (40%): <strong>' + sPct + '%</strong></div><div class="score-bar-track"><div class="score-bar-fill" style="width:' + sPct + '%;"></div></div></div>'
                            + '    <div class="score-metric"><div>Availability (30%): <strong>' + aPct + '%</strong></div><div class="score-bar-track"><div class="score-bar-fill" style="width:' + aPct + '%;"></div></div></div>'
                            + '    <div class="score-metric"><div>Location (20%): <strong>' + lPct + '%</strong></div><div class="score-bar-track"><div class="score-bar-fill" style="width:' + lPct + '%;"></div></div></div>'
                            + '    <div class="score-metric"><div>Workload (10%): <strong>' + wPct + '%</strong></div><div class="score-bar-track"><div class="score-bar-fill" style="width:' + wPct + '%;"></div></div></div>'
                            + '  </div>'
                            + '</div>'
                            + '<div style="text-align:right;">'
                            + '  <div class="score-pill">' + Number(t.match_percentage).toFixed(1) + '%</div>'
                            + '  <button type="button" class="btn btn-teal btn-sm" style="margin-top:0.5rem;" data-select-technician="' + parseInt(t.technician_id, 10) + '">Select &amp; Check Slots</button>'
                            + '</div>'
                            + '</article>';
                    }).join('');

                    if (assignTech && eligible[0]) {
                        assignTech.value = eligible[0].technician_id;
                    }
                }

                if (excludedBox) {
                    excludedBox.innerHTML = excluded.map(function (ex) {
                        return '<div class="text-sm" style="padding:0.5rem 0.75rem; background:var(--bg-muted); border-radius:var(--radius-sm);">'
                            + '<strong>' + esc(ex.full_name) + '</strong> (' + esc(ex.specialty) + '): '
                            + '<span class="muted">' + esc(ex.reason) + '</span>'
                            + '</div>';
                    }).join('');
                }

                if (assignDate) assignDate.value = date;
                if (assignPeriod) assignPeriod.value = period;
                triggerMatchingSlots(true);
            } catch (err) {
                window.alert('Network error recalculating technician matching.');
            } finally {
                if (loading) loading.hidden = true;
            }
        });
    }

    // Appointments page technician slot inspector
    const schedTech = document.getElementById('sched-check-tech');
    const schedDate = document.getElementById('sched-check-date');
    const schedBtn = document.getElementById('sched-check-btn');
    const schedOut = document.getElementById('sched-check-output');

    if (schedBtn && schedTech && schedDate && schedOut) {
        schedBtn.addEventListener('click', function () {
            fetchAndRenderSlots(schedTech.value, schedDate.value, 90, schedOut, false);
        });
        fetchAndRenderSlots(schedTech.value, schedDate.value, 90, schedOut, false);
    }

    // -------------------------------------------------------------------------
    // 3. Hand-Written SVG Charts (Zero External Charting Libraries)
    // -------------------------------------------------------------------------
    const monthlyHost = document.getElementById('admin-monthly-chart');
    if (monthlyHost) {
        const rows = JSON.parse(monthlyHost.getAttribute('data-monthly') || '[]');
        if (!rows.length) {
            monthlyHost.innerHTML = '<p class="muted">No monthly request data available yet.</p>';
        } else {
            const width = 560;
            const height = 240;
            const padLeft = 36;
            const padBottom = 38;
            const padTop = 26;
            const chartW = width - padLeft - 20;
            const chartH = height - padTop - padBottom;
            const maxVal = Math.max(1, ...rows.map(function (r) { return parseInt(r.total_count, 10) || 0; }));
            const groupW = chartW / rows.length;
            const barW = Math.min(24, Math.max(12, groupW * 0.28));

            let svgParts = [];
            svgParts.push('<svg class="chart-svg" viewBox="0 0 ' + width + ' ' + height + '" role="img" aria-labelledby="monthly-svg-title">');
            svgParts.push('<title id="monthly-svg-title">Monthly Maintenance Requests vs Completed</title>');

            // Horizontal gridlines
            for (let g = 0; g <= 4; g++) {
                const y = padTop + chartH - (chartH * g / 4);
                const val = Math.round(maxVal * g / 4);
                svgParts.push('<line x1="' + padLeft + '" y1="' + y + '" x2="' + (width - 15) + '" y2="' + y + '" stroke="#e2e8f0" stroke-width="1" />');
                svgParts.push('<text x="' + (padLeft - 6) + '" y="' + (y + 4) + '" text-anchor="end" font-size="11" fill="#64748b">' + val + '</text>');
            }

            rows.forEach(function (r, idx) {
                const total = parseInt(r.total_count, 10) || 0;
                const done = parseInt(r.completed_count, 10) || 0;
                const cx = padLeft + idx * groupW + groupW / 2;

                const hTotal = (total / maxVal) * chartH;
                const hDone = (done / maxVal) * chartH;
                const yTotal = padTop + chartH - hTotal;
                const yDone = padTop + chartH - hDone;

                svgParts.push('<rect x="' + (cx - barW - 2) + '" y="' + yTotal + '" width="' + barW + '" height="' + hTotal + '" rx="3" fill="#0f2744"><title>' + esc(r.label) + ' Total: ' + total + '</title></rect>');
                svgParts.push('<rect x="' + (cx + 2) + '" y="' + yDone + '" width="' + barW + '" height="' + hDone + '" rx="3" fill="#0d9488"><title>' + esc(r.label) + ' Completed: ' + done + '</title></rect>');
                svgParts.push('<text x="' + (cx - barW / 2 - 2) + '" y="' + (yTotal - 4) + '" text-anchor="middle" font-size="10" fill="#0f2744" font-weight="700">' + total + '</text>');
                svgParts.push('<text x="' + cx + '" y="' + (height - 14) + '" text-anchor="middle" font-size="11" fill="#4a596c">' + esc(r.label) + '</text>');
            });

            // Legend
            svgParts.push('<rect x="' + padLeft + '" y="4" width="12" height="12" rx="2" fill="#0f2744" />');
            svgParts.push('<text x="' + (padLeft + 16) + '" y="14" font-size="11" fill="#142030">Total Requests</text>');
            svgParts.push('<rect x="' + (padLeft + 115) + '" y="4" width="12" height="12" rx="2" fill="#0d9488" />');
            svgParts.push('<text x="' + (padLeft + 131) + '" y="14" font-size="11" fill="#142030">Completed</text>');
            svgParts.push('</svg>');

            monthlyHost.innerHTML = svgParts.join('');
        }
    }

    const servicesHost = document.getElementById('admin-services-chart');
    if (servicesHost) {
        const rows = JSON.parse(servicesHost.getAttribute('data-services') || '[]');
        if (!rows.length) {
            servicesHost.innerHTML = '<p class="muted">No service request data available.</p>';
        } else {
            const width = 560;
            const rowH = 36;
            const height = 24 + rows.length * rowH;
            const labelW = 210;
            const barMaxW = width - labelW - 55;
            const maxCnt = Math.max(1, ...rows.map(function (r) { return parseInt(r.request_count, 10) || 0; }));

            let svg = [];
            svg.push('<svg class="chart-svg" viewBox="0 0 ' + width + ' ' + height + '" role="img" aria-labelledby="services-svg-title">');
            svg.push('<title id="services-svg-title">Most Requested Maintenance Services</title>');

            rows.forEach(function (r, i) {
                const cnt = parseInt(r.request_count, 10) || 0;
                const y = 14 + i * rowH;
                const w = Math.max(4, (cnt / maxCnt) * barMaxW);
                const label = String(r.service_name || '').slice(0, 28);

                svg.push('<text x="' + (labelW - 8) + '" y="' + (y + 16) + '" text-anchor="end" font-size="11" fill="#142030">' + esc(label) + '</text>');
                svg.push('<rect x="' + labelW + '" y="' + (y + 4) + '" width="' + w + '" height="18" rx="4" fill="#0d9488"><title>' + esc(r.service_name) + ': ' + cnt + ' requests</title></rect>');
                svg.push('<text x="' + (labelW + w + 8) + '" y="' + (y + 17) + '" font-size="11" font-weight="700" fill="#0f2744">' + cnt + '</text>');
            });

            svg.push('</svg>');
            servicesHost.innerHTML = svg.join('');
        }
    }
})();
