<div style="margin-bottom: 1rem; display:flex; justify-content:space-between; flex-wrap:wrap; gap:0.5rem;">
    <a class="btn btn-outline btn-sm" href="<?= e(url('admin/request-detail', ['id' => $req['id']])) ?>">← Request Details</a>
    <span class="badge badge-info">Algorithm: 40% Specialty + 30% Availability + 20% Location + 10% Workload</span>
</div>

<section class="panel">
    <div class="panel-header">
        <h2>Request Summary: <?= e($req['reference_code']) ?> — <?= e($req['service_name']) ?></h2>
        <span class="badge <?= e(priority_badge_class($req['priority'])) ?>"><?= e(ucfirst($req['priority'])) ?> Priority</span>
    </div>
    <p style="margin:0 0 0.75rem;">
        <strong>Customer:</strong> <?= e($req['customer_name']) ?> •
        <strong>Property City:</strong> <?= e($req['property_city']) ?> (<?= e($req['property_label']) ?>) •
        <strong>Duration:</strong> ~<?= (int) $req['estimated_duration_min'] ?> min •
        <strong>Catalog Base:</strong> <?= e(format_currency($req['base_price'])) ?>
    </p>

    <form method="get" action="index.php" class="filter-bar" id="matching-criteria-form" data-request-id="<?= (int) $req['id'] ?>" data-duration="<?= (int) $req['estimated_duration_min'] ?>">
        <input type="hidden" name="route" value="admin/matching">
        <input type="hidden" name="id" value="<?= (int) $req['id'] ?>">

        <div class="form-group" style="margin-bottom:0;">
            <label for="match-date">Target Date</label>
            <input id="match-date" name="date" type="date" min="<?= e(date('Y-m-d')) ?>" class="form-control" value="<?= e($targetDate) ?>" required>
        </div>
        <div class="form-group" style="margin-bottom:0;">
            <label for="match-period">Target Period</label>
            <select id="match-period" name="period" class="form-control">
                <option value="morning" <?= $targetPeriod === 'morning' ? 'selected' : '' ?>>Morning (08:30 – 12:30)</option>
                <option value="afternoon" <?= $targetPeriod === 'afternoon' ? 'selected' : '' ?>>Afternoon (13:30 – 17:30)</option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary" id="recalculate-match-btn">Recalculate Ranking</button>
        <span id="matching-loading" class="loading-note" hidden>Updating ranking via fetch()...</span>
    </form>
</section>

<div class="grid-2" style="align-items:start;">
    <section class="panel">
        <div class="panel-header">
            <h2>Recommended Technicians</h2>
            <span class="muted text-sm" id="eligible-count"><?= count($ranking['eligible']) ?> eligible</span>
        </div>

        <div id="matching-results-container">
            <?php if (empty($ranking['eligible'])): ?>
                <div class="empty-state">
                    <p>No technicians meet all eligibility criteria for <?= e($targetDate) ?> (<?= e($targetPeriod) ?>). Try another slot or manually override on the right.</p>
                </div>
            <?php else: ?>
                <?php foreach ($ranking['eligible'] as $idx => $t): ?>
                    <article class="match-card <?= $idx === 0 ? 'top-match' : '' ?>">
                        <div>
                            <div style="display:flex; align-items:center; gap:0.5rem; flex-wrap:wrap;">
                                <span class="badge <?= $idx === 0 ? 'badge-success' : 'badge-info' ?>">
                                    #<?= $idx + 1 ?><?= $idx === 0 ? ' Recommended' : '' ?>
                                </span>
                                <strong><?= e($t['full_name']) ?></strong>
                                <span class="muted text-sm">(<?= e($t['specialty']) ?>)</span>
                            </div>

                            <div class="muted text-sm" style="margin-top:0.35rem;">
                                <?= e(implode(' • ', $t['reasons'])) ?>
                            </div>

                            <div class="score-bars">
                                <div class="score-metric">
                                    <div>Specialty (40%): <strong><?= (int) round($t['scores']['S'] * 100) ?>%</strong></div>
                                    <div class="score-bar-track"><div class="score-bar-fill" style="width:<?= (int) round($t['scores']['S'] * 100) ?>%;"></div></div>
                                </div>
                                <div class="score-metric">
                                    <div>Availability (30%): <strong><?= (int) round($t['scores']['A'] * 100) ?>%</strong></div>
                                    <div class="score-bar-track"><div class="score-bar-fill" style="width:<?= (int) round($t['scores']['A'] * 100) ?>%;"></div></div>
                                </div>
                                <div class="score-metric">
                                    <div>Location (20%): <strong><?= (int) round($t['scores']['L'] * 100) ?>%</strong></div>
                                    <div class="score-bar-track"><div class="score-bar-fill" style="width:<?= (int) round($t['scores']['L'] * 100) ?>%;"></div></div>
                                </div>
                                <div class="score-metric">
                                    <div>Workload (10%): <strong><?= (int) round($t['scores']['W'] * 100) ?>%</strong></div>
                                    <div class="score-bar-track"><div class="score-bar-fill" style="width:<?= (int) round($t['scores']['W'] * 100) ?>%;"></div></div>
                                </div>
                            </div>
                        </div>

                        <div style="text-align:right;">
                            <div class="score-pill"><?= e(number_format($t['match_percentage'], 1)) ?>%</div>
                            <button type="button" class="btn btn-teal btn-sm" style="margin-top:0.5rem;"
                                    data-select-technician="<?= (int) $t['technician_id'] ?>">
                                Select &amp; Check Slots
                            </button>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <details style="margin-top:1rem;" open>
            <summary style="cursor:pointer; font-weight:700; color:var(--navy-900);">
                Excluded Technicians (<?= count($ranking['excluded']) ?> filtered out)
            </summary>
            <div id="excluded-results-container" style="margin-top:0.65rem; display:grid; gap:0.45rem;">
                <?php foreach ($ranking['excluded'] as $ex): ?>
                    <div class="text-sm" style="padding:0.5rem 0.75rem; background:var(--bg-muted); border-radius:var(--radius-sm);">
                        <strong><?= e($ex['full_name']) ?></strong> (<?= e($ex['specialty']) ?>):
                        <span class="muted"><?= e($ex['reason']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </details>
    </section>

    <section class="panel">
        <div class="panel-header">
            <h2>Confirm Assignment &amp; Schedule Slot</h2>
        </div>

        <form method="post" action="<?= e(url('admin/requests/assign')) ?>" novalidate id="assign-schedule-form">
            <?= csrf_field() ?>
            <input type="hidden" name="request_id" value="<?= (int) $req['id'] ?>">

            <?php $defaultTechId = $ranking['eligible'][0]['technician_id'] ?? ($req['assigned_technician_id'] ?? ''); ?>

            <div class="form-group">
                <label for="assign-tech">Technician (Recommended or Manual Override)</label>
                <select id="assign-tech" name="technician_id" class="form-control" required>
                    <option value="">Choose technician...</option>
                    <?php foreach ($allTechnicians as $tech): ?>
                        <option value="<?= (int) $tech['id'] ?>" <?= (string) $defaultTechId === (string) $tech['id'] ? 'selected' : '' ?>>
                            <?= e($tech['full_name']) ?> — <?= e($tech['specialty']) ?> (<?= e($tech['primary_city']) ?>, <?= e(status_label($tech['availability_status'])) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label for="assign-date">Appointment Date</label>
                    <input id="assign-date" name="scheduled_date" type="date" min="<?= e(date('Y-m-d')) ?>" class="form-control" value="<?= e($targetDate) ?>" required>
                </div>
                <div class="form-group">
                    <label for="assign-period">Time Period</label>
                    <select id="assign-period" name="time_period" class="form-control" required>
                        <option value="morning" <?= $targetPeriod === 'morning' ? 'selected' : '' ?>>Morning (08:30 – 12:30)</option>
                        <option value="afternoon" <?= $targetPeriod === 'afternoon' ? 'selected' : '' ?>>Afternoon (13:30 – 17:30)</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <div style="display:flex; justify-content:space-between; align-items:center;">
                    <label style="margin:0;">Live Technician Slot Availability (Fetch Check)</label>
                    <button type="button" class="btn btn-outline btn-sm" id="check-slots-btn">Check Slots</button>
                </div>
                <div id="live-slots-box" class="slot-grid">
                    <div class="slot-box muted">Select a technician and date to check live slot availability.</div>
                </div>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label for="assign-start">Start Time (Optional override)</label>
                    <input id="assign-start" name="start_time" type="time" class="form-control" value="<?= e(substr($ranking['criteria']['slot_start'], 0, 5)) ?>">
                </div>
                <div class="form-group">
                    <label for="assign-end">End Time (Optional override)</label>
                    <input id="assign-end" name="end_time" type="time" class="form-control" value="<?= e(substr($ranking['criteria']['slot_end'], 0, 5)) ?>">
                </div>
            </div>

            <div class="form-group">
                <label for="assign-quote">Estimated Quotation (TND)</label>
                <input id="assign-quote" name="estimated_cost" type="number" step="0.01" min="0" class="form-control"
                       value="<?= e($req['estimated_cost'] ?? $req['base_price']) ?>">
            </div>

            <div class="form-group">
                <label for="assign-notes">Scheduling Notes</label>
                <textarea id="assign-notes" name="notes" rows="2" class="form-control" placeholder="Instructions for technician and customer..."></textarea>
            </div>

            <button type="submit" class="btn btn-teal" style="width:100%;">Confirm Assignment &amp; Book Appointment</button>
        </form>
    </section>
</div>
