<?php
declare(strict_types=1);

class TechnicianController
{
    private function currentTechnician(): array
    {
        $tech = Technician::findByUserId((int) current_user()['id']);
        if (!$tech) {
            http_response_code(403);
            View::render('errors/error', [
                'pageTitle' => 'Technician Profile Missing',
                'code'      => 403,
                'title'     => 'Technician profile not found',
                'message'   => 'Your account does not have an active technician profile. Please contact an administrator.',
            ], 'dashboard');
            exit;
        }
        return $tech;
    }

    public function dashboard(): void
    {
        $tech = $this->currentTechnician();
        $techId = (int) $tech['id'];

        $stats = RequestModel::getTechnicianStats($techId);
        $assignments = RequestModel::getByTechnician($techId);
        $appointments = Appointment::getByTechnician($techId);
        $upcoming = array_values(array_filter(
            $appointments,
            static fn(array $a): bool => in_array($a['status'], ['proposed', 'confirmed'], true) && $a['scheduled_date'] >= date('Y-m-d')
        ));

        View::render('technician/dashboard', [
            'pageTitle'    => 'Technician Dashboard — HomeCare',
            'technician'   => $tech,
            'stats'        => $stats,
            'assignments'  => array_slice($assignments, 0, 6),
            'upcoming'     => array_slice($upcoming, 0, 5),
        ], 'dashboard');
    }

    public function profile(): void
    {
        $tech = $this->currentTechnician();
        $services = Technician::getServicesForTechnician((int) $tech['id']);
        $ratingRow = Database::fetchOne(
            'SELECT ROUND(AVG(rating), 1) AS avg_rating, COUNT(*) AS cnt FROM reviews WHERE technician_id = :tid',
            ['tid' => (int) $tech['id']]
        );

        View::render('technician/profile', [
            'pageTitle'  => 'Technician Profile — HomeCare',
            'technician' => $tech,
            'services'   => $services,
            'rating'     => $ratingRow,
        ], 'dashboard');
    }

    public function assignments(): void
    {
        $tech = $this->currentTechnician();
        $status = trim((string) ($_GET['status'] ?? 'all'));
        $assignments = RequestModel::getByTechnician((int) $tech['id'], $status);

        View::render('technician/assignments', [
            'pageTitle'    => 'Assigned Interventions — HomeCare',
            'technician'   => $tech,
            'assignments'  => $assignments,
            'statusFilter' => $status,
        ], 'dashboard');
    }

    public function assignmentDetail(): void
    {
        $tech = $this->currentTechnician();
        $reqId = isset($_GET['id']) && ctype_digit((string) $_GET['id']) ? (int) $_GET['id'] : 0;

        $req = $reqId > 0 ? RequestModel::findDetailedForTechnician($reqId, (int) $tech['id']) : null;
        if (!$req) {
            set_flash('error', 'Intervention not found or not assigned to you.');
            redirect('technician/assignments');
        }

        View::render('technician/assignment-detail', [
            'pageTitle'    => 'Intervention ' . $req['reference_code'] . ' — HomeCare',
            'technician'   => $tech,
            'req'          => $req,
            'appointments' => Appointment::getByRequest($reqId),
            'errors'       => [],
        ], 'dashboard');
    }

    public function updateStatus(): void
    {
        $tech = $this->currentTechnician();
        $techId = (int) $tech['id'];
        $reqId = (int) ($_POST['request_id'] ?? 0);
        $action = trim((string) ($_POST['action'] ?? ''));

        $req = $reqId > 0 ? RequestModel::findDetailedForTechnician($reqId, $techId) : null;
        if (!$req) {
            set_flash('error', 'Intervention not found or not assigned to you.');
            redirect('technician/assignments');
        }

        $currentStatus = $req['status'];

        if ($action === 'accept' && $currentStatus === 'assigned') {
            RequestModel::updateStatus($reqId, 'confirmed');
            Database::execute(
                'UPDATE appointments SET status = "confirmed" WHERE request_id = :req_id AND technician_id = :tech_id AND status = "proposed"',
                ['req_id' => $reqId, 'tech_id' => $techId]
            );
            set_flash('success', 'Assignment accepted and confirmed.');
        } elseif ($action === 'reject' && $currentStatus === 'assigned') {
            RequestModel::clearAssignment($reqId, 'under_review');
            Appointment::cancelActiveByRequest($reqId);
            set_flash('warning', 'Assignment declined. The request has been returned to the admin queue.');
            redirect('technician/assignments');
        } elseif ($action === 'start' && $currentStatus === 'confirmed') {
            RequestModel::updateStatus($reqId, 'in_progress');
            set_flash('success', 'Intervention marked as In Progress.');
        } else {
            set_flash('error', 'Invalid status transition from "' . status_label($currentStatus) . '".');
        }

        redirect('technician/assignment-detail', ['id' => $reqId]);
    }

    public function submitReport(): void
    {
        $tech = $this->currentTechnician();
        $techId = (int) $tech['id'];
        $reqId = (int) ($_POST['request_id'] ?? 0);

        $req = $reqId > 0 ? RequestModel::findDetailedForTechnician($reqId, $techId) : null;
        if (!$req) {
            set_flash('error', 'Intervention not found or not assigned to you.');
            redirect('technician/assignments');
        }

        if (!in_array($req['status'], ['confirmed', 'in_progress', 'completed'], true)) {
            set_flash('error', 'You must accept/confirm the intervention before submitting a completion report.');
            redirect('technician/assignment-detail', ['id' => $reqId]);
        }

        $v = new Validator($_POST);
        $v->required('work_performed', 'Work performed')->minLength('work_performed', 10, 'Work performed')
          ->required('final_cost', 'Final cost')->nonNegativeNumber('final_cost', 'Final cost')
          ->required('completion_date', 'Completion date')->date('completion_date', 'Completion date')
          ->maxLength('materials_used', 1000, 'Materials used')
          ->maxLength('observations', 1000, 'Observations');

        if (!$v->passes()) {
            View::render('technician/assignment-detail', [
                'pageTitle'    => 'Intervention ' . $req['reference_code'] . ' — HomeCare',
                'technician'   => $tech,
                'req'          => $req,
                'appointments' => Appointment::getByRequest($reqId),
                'errors'       => $v->errors(),
            ], 'dashboard');
            return;
        }

        InterventionReport::upsertAndCompleteRequest($reqId, $techId, [
            'work_performed'  => $v->value('work_performed'),
            'materials_used'  => $v->value('materials_used'),
            'final_cost'      => $v->value('final_cost'),
            'completion_date' => $v->value('completion_date'),
            'observations'    => $v->value('observations'),
        ]);

        set_flash('success', 'Intervention report saved and request marked as Completed.');
        redirect('technician/assignment-detail', ['id' => $reqId]);
    }

    public function schedule(): void
    {
        $tech = $this->currentTechnician();
        $appointments = Appointment::getByTechnician((int) $tech['id']);

        View::render('technician/schedule', [
            'pageTitle'    => 'My Schedule — HomeCare',
            'technician'   => $tech,
            'appointments' => $appointments,
        ], 'dashboard');
    }

    public function availability(): void
    {
        $tech = $this->currentTechnician();
        $stats = RequestModel::getTechnicianStats((int) $tech['id']);

        View::render('technician/availability', [
            'pageTitle'  => 'Availability & Workload — HomeCare',
            'technician' => $tech,
            'stats'      => $stats,
            'errors'     => [],
        ], 'dashboard');
    }

    public function saveAvailability(): void
    {
        $tech = $this->currentTechnician();
        $v = new Validator($_POST);
        $v->required('availability_status', 'Availability status')->inList('availability_status', ['available', 'busy', 'unavailable'], 'availability status')
          ->required('available_periods', 'Preferred periods')->inList('available_periods', ['morning', 'afternoon', 'both'], 'preferred periods')
          ->required('max_daily_jobs', 'Max daily jobs')->intRange('max_daily_jobs', 1, 8, 'Max daily jobs');

        $days = $_POST['available_days'] ?? [];
        $validDays = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
        $cleanDays = array_values(array_intersect($validDays, is_array($days) ? $days : []));
        if (empty($cleanDays)) {
            $v->addError('available_days', 'Select at least one working day.');
        }

        if (!$v->passes()) {
            View::render('technician/availability', [
                'pageTitle'  => 'Availability & Workload — HomeCare',
                'technician' => $tech,
                'stats'      => RequestModel::getTechnicianStats((int) $tech['id']),
                'errors'     => $v->errors(),
            ], 'dashboard');
            return;
        }

        Technician::updateAvailability(
            (int) $tech['id'],
            $v->value('availability_status'),
            implode(',', $cleanDays),
            $v->value('available_periods'),
            (int) $v->value('max_daily_jobs')
        );

        set_flash('success', 'Availability and daily capacity updated.');
        redirect('technician/availability');
    }
}
