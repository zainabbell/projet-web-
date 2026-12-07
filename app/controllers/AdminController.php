<?php
declare(strict_types=1);

class AdminController
{
    public function dashboard(): void
    {
        $stats = RequestModel::getAdminStats();
        $pendingRequests = RequestModel::getAllFiltered('pending');
        $underReview = RequestModel::getAllFiltered('under_review');
        $queue = array_slice(array_merge($pendingRequests, $underReview), 0, 6);
        $monthly = RequestModel::getMonthlyCounts(6);
        $topServices = RequestModel::getTopRequestedServices(5);

        View::render('admin/dashboard', [
            'pageTitle'   => 'Admin Dashboard — HomeCare',
            'stats'       => $stats,
            'queue'       => $queue,
            'monthly'     => $monthly,
            'topServices' => $topServices,
        ], 'dashboard');
    }

    public function customers(): void
    {
        $search = trim((string) ($_GET['q'] ?? ''));
        $status = trim((string) ($_GET['status'] ?? 'all'));
        $customers = User::getCustomersFiltered($search, $status);

        $viewCustomer = null;
        $customerProps = [];
        $customerReqs = [];
        if (isset($_GET['view']) && ctype_digit((string) $_GET['view'])) {
            $cid = (int) $_GET['view'];
            $u = User::findById($cid);
            if ($u && $u['role'] === 'customer') {
                $viewCustomer = $u;
                $customerProps = Property::getByUser($cid);
                $customerReqs = RequestModel::getByCustomer($cid);
            }
        }

        View::render('admin/customers', [
            'pageTitle'     => 'Customer Management — HomeCare',
            'customers'     => $customers,
            'searchQuery'   => $search,
            'statusFilter'  => $status,
            'viewCustomer'  => $viewCustomer,
            'customerProps' => $customerProps,
            'customerReqs'  => $customerReqs,
        ], 'dashboard');
    }

    public function toggleUserActive(): void
    {
        $userId = (int) ($_POST['user_id'] ?? 0);
        $active = (int) ($_POST['is_active'] ?? 0);
        $returnRoute = (string) ($_POST['return_route'] ?? 'admin/customers');

        if ($userId === (int) current_user()['id']) {
            set_flash('error', 'You cannot deactivate your own administrator account.');
            redirect($returnRoute);
        }

        $user = User::findById($userId);
        if (!$user) {
            set_flash('error', 'User not found.');
            redirect($returnRoute);
        }

        User::setActiveStatus($userId, $active);
        set_flash('success', $user['full_name'] . ' has been ' . ($active ? 'activated' : 'deactivated') . '.');
        redirect($returnRoute);
    }

    public function technicians(): void
    {
        $technicians = Technician::getAllWithUsers();
        $services = Service::getAllWithCategories(false);
        $editTech = null;
        $editServiceMap = [];

        if (isset($_GET['edit']) && ctype_digit((string) $_GET['edit'])) {
            $editTech = Technician::findById((int) $_GET['edit']);
            if ($editTech) {
                foreach (Technician::getServicesForTechnician((int) $editTech['id']) as $s) {
                    $editServiceMap[(int) $s['id']] = $s['skill_level'];
                }
            }
        }

        View::render('admin/technicians', [
            'pageTitle'      => 'Technician Management — HomeCare',
            'technicians'    => $technicians,
            'services'       => $services,
            'editTech'       => $editTech,
            'editServiceMap' => $editServiceMap,
            'errors'         => [],
            'old'            => [],
        ], 'dashboard');
    }

    public function storeTechnician(): void
    {
        $v = new Validator($_POST);
        $v->required('full_name', 'Full name')->minLength('full_name', 3, 'Full name')
          ->required('email', 'Email')->email('email')
          ->required('phone', 'Phone')->phone('phone')
          ->required('password', 'Initial password')->minLength('password', 8, 'Initial password')
          ->required('specialty', 'Specialty')->minLength('specialty', 3, 'Specialty')
          ->required('primary_city', 'Primary city')->inList('primary_city', allowed_cities(), 'primary city')
          ->required('available_periods', 'Available periods')->inList('available_periods', ['morning', 'afternoon', 'both'], 'available periods')
          ->required('max_daily_jobs', 'Max daily jobs')->intRange('max_daily_jobs', 1, 8, 'Max daily jobs');

        $email = $v->value('email');
        if ($email !== '' && User::findByEmail($email)) {
            $v->addError('email', 'An account with this email already exists.');
        }

        $primaryServices = $_POST['primary_services'] ?? [];
        $secondaryServices = $_POST['secondary_services'] ?? [];
        if (empty($primaryServices) && empty($secondaryServices)) {
            $v->addError('primary_services', 'Assign at least one service to this technician.');
        }

        $cities = $_POST['service_cities'] ?? [];
        if (empty($cities) || !is_array($cities)) {
            $cities = [$v->value('primary_city')];
        } else {
            $cities = array_values(array_unique(array_merge([$v->value('primary_city')], array_intersect(allowed_cities(), $cities))));
        }

        if (!$v->passes()) {
            View::render('admin/technicians', [
                'pageTitle'      => 'Technician Management — HomeCare',
                'technicians'    => Technician::getAllWithUsers(),
                'services'       => Service::getAllWithCategories(false),
                'editTech'       => null,
                'editServiceMap' => [],
                'errors'         => $v->errors(),
                'old'            => $_POST,
            ], 'dashboard');
            return;
        }

        $pdo = Database::getConnection();
        $pdo->beginTransaction();
        try {
            $userId = User::createWithRole(
                $v->value('full_name'),
                $email,
                (string) ($_POST['password'] ?? ''),
                $v->value('phone'),
                'technician'
            );

            $techId = Technician::create($userId, [
                'specialty'           => $v->value('specialty'),
                'bio'                 => $v->value('bio'),
                'primary_city'        => $v->value('primary_city'),
                'service_cities'      => implode(',', $cities),
                'availability_status' => 'available',
                'available_days'      => 'Mon,Tue,Wed,Thu,Fri,Sat',
                'available_periods'   => $v->value('available_periods'),
                'max_daily_jobs'      => (int) $v->value('max_daily_jobs'),
            ]);

            Technician::syncServices(
                $techId,
                is_array($primaryServices) ? $primaryServices : [],
                is_array($secondaryServices) ? $secondaryServices : []
            );
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        set_flash('success', 'Technician account and skill profile created.');
        redirect('admin/technicians');
    }

    public function updateTechnician(): void
    {
        $techId = (int) ($_POST['technician_id'] ?? 0);
        $tech = Technician::findById($techId);
        if (!$tech) {
            set_flash('error', 'Technician not found.');
            redirect('admin/technicians');
        }

        $v = new Validator($_POST);
        $v->required('full_name', 'Full name')->minLength('full_name', 3, 'Full name')
          ->required('phone', 'Phone')->phone('phone')
          ->required('specialty', 'Specialty')->minLength('specialty', 3, 'Specialty')
          ->required('primary_city', 'Primary city')->inList('primary_city', allowed_cities(), 'primary city')
          ->required('availability_status', 'Availability')->inList('availability_status', ['available', 'busy', 'unavailable'], 'availability status')
          ->required('available_periods', 'Periods')->inList('available_periods', ['morning', 'afternoon', 'both'], 'available periods')
          ->required('max_daily_jobs', 'Max daily jobs')->intRange('max_daily_jobs', 1, 8, 'Max daily jobs');

        $primaryServices = $_POST['primary_services'] ?? [];
        $secondaryServices = $_POST['secondary_services'] ?? [];
        if (empty($primaryServices) && empty($secondaryServices)) {
            $v->addError('primary_services', 'Assign at least one service to this technician.');
        }

        $cities = $_POST['service_cities'] ?? [];
        $cities = array_values(array_unique(array_merge([$v->value('primary_city')], array_intersect(allowed_cities(), is_array($cities) ? $cities : []))));

        if (!$v->passes()) {
            $editServiceMap = [];
            foreach (Technician::getServicesForTechnician($techId) as $s) {
                $editServiceMap[(int) $s['id']] = $s['skill_level'];
            }
            View::render('admin/technicians', [
                'pageTitle'      => 'Technician Management — HomeCare',
                'technicians'    => Technician::getAllWithUsers(),
                'services'       => Service::getAllWithCategories(false),
                'editTech'       => $tech,
                'editServiceMap' => $editServiceMap,
                'errors'         => $v->errors(),
                'old'            => $_POST,
            ], 'dashboard');
            return;
        }

        User::updateProfile((int) $tech['user_id'], $v->value('full_name'), $v->value('phone'));
        Technician::update($techId, [
            'specialty'           => $v->value('specialty'),
            'bio'                 => $v->value('bio'),
            'primary_city'        => $v->value('primary_city'),
            'service_cities'      => implode(',', $cities),
            'availability_status' => $v->value('availability_status'),
            'available_days'      => $tech['available_days'],
            'available_periods'   => $v->value('available_periods'),
            'max_daily_jobs'      => (int) $v->value('max_daily_jobs'),
        ]);
        Technician::syncServices(
            $techId,
            is_array($primaryServices) ? $primaryServices : [],
            is_array($secondaryServices) ? $secondaryServices : []
        );

        set_flash('success', 'Technician profile updated.');
        redirect('admin/technicians');
    }

    public function services(): void
    {
        $editService = null;
        if (isset($_GET['edit']) && ctype_digit((string) $_GET['edit'])) {
            $editService = Service::findById((int) $_GET['edit']);
        }

        View::render('admin/services', [
            'pageTitle'   => 'Service Management — HomeCare',
            'services'    => Service::getAllWithCategories(false),
            'categories'  => Service::getAllCategories(),
            'editService' => $editService,
            'errors'      => [],
            'old'         => [],
        ], 'dashboard');
    }

    public function storeService(): void
    {
        $v = new Validator($_POST);
        $v->required('category_id', 'Category')->positiveInt('category_id', 'Category')
          ->required('name', 'Service name')->minLength('name', 3, 'Service name')->maxLength('name', 120, 'Service name')
          ->required('description', 'Description')->minLength('description', 10, 'Description')
          ->required('base_price', 'Starting price')->nonNegativeNumber('base_price', 'Starting price')
          ->required('estimated_duration_min', 'Duration')->intRange('estimated_duration_min', 15, 480, 'Duration (min)');

        if (!$v->passes()) {
            View::render('admin/services', [
                'pageTitle'   => 'Service Management — HomeCare',
                'services'    => Service::getAllWithCategories(false),
                'categories'  => Service::getAllCategories(),
                'editService' => null,
                'errors'      => $v->errors(),
                'old'         => $_POST,
            ], 'dashboard');
            return;
        }

        Service::create([
            'category_id'            => $v->value('category_id'),
            'name'                   => $v->value('name'),
            'description'            => $v->value('description'),
            'base_price'             => $v->value('base_price'),
            'estimated_duration_min' => $v->value('estimated_duration_min'),
            'is_available'           => isset($_POST['is_available']),
        ]);

        set_flash('success', 'Service added to catalog.');
        redirect('admin/services');
    }

    public function updateService(): void
    {
        $id = (int) ($_POST['service_id'] ?? 0);
        $svc = Service::findById($id);
        if (!$svc) {
            set_flash('error', 'Service not found.');
            redirect('admin/services');
        }

        $v = new Validator($_POST);
        $v->required('category_id', 'Category')->positiveInt('category_id', 'Category')
          ->required('name', 'Service name')->minLength('name', 3, 'Service name')->maxLength('name', 120, 'Service name')
          ->required('description', 'Description')->minLength('description', 10, 'Description')
          ->required('base_price', 'Starting price')->nonNegativeNumber('base_price', 'Starting price')
          ->required('estimated_duration_min', 'Duration')->intRange('estimated_duration_min', 15, 480, 'Duration (min)');

        if (!$v->passes()) {
            View::render('admin/services', [
                'pageTitle'   => 'Service Management — HomeCare',
                'services'    => Service::getAllWithCategories(false),
                'categories'  => Service::getAllCategories(),
                'editService' => array_merge($svc, $_POST),
                'errors'      => $v->errors(),
                'old'         => $_POST,
            ], 'dashboard');
            return;
        }

        Service::update($id, [
            'category_id'            => $v->value('category_id'),
            'name'                   => $v->value('name'),
            'description'            => $v->value('description'),
            'base_price'             => $v->value('base_price'),
            'estimated_duration_min' => $v->value('estimated_duration_min'),
            'is_available'           => isset($_POST['is_available']),
        ]);

        set_flash('success', 'Service updated.');
        redirect('admin/services');
    }

    public function deleteService(): void
    {
        $id = (int) ($_POST['service_id'] ?? 0);
        $svc = Service::findById($id);
        if (!$svc) {
            set_flash('error', 'Service not found.');
            redirect('admin/services');
        }

        $outcome = Service::deleteOrDeactivate($id);
        if ($outcome === 'deactivated') {
            set_flash('warning', 'Service has existing requests, so it was marked Unavailable instead of deleted.');
        } else {
            set_flash('success', 'Service permanently deleted.');
        }
        redirect('admin/services');
    }

    public function requests(): void
    {
        $status = trim((string) ($_GET['status'] ?? 'all'));
        $priority = trim((string) ($_GET['priority'] ?? 'all'));
        $search = trim((string) ($_GET['q'] ?? ''));

        View::render('admin/requests', [
            'pageTitle'      => 'Maintenance Requests — HomeCare',
            'requests'       => RequestModel::getAllFiltered($status, $search, $priority),
            'statusFilter'   => $status,
            'priorityFilter' => $priority,
            'searchQuery'    => $search,
        ], 'dashboard');
    }

    public function requestDetail(): void
    {
        $id = isset($_GET['id']) && ctype_digit((string) $_GET['id']) ? (int) $_GET['id'] : 0;
        $req = $id > 0 ? RequestModel::findDetailedById($id) : null;
        if (!$req) {
            set_flash('error', 'Maintenance request not found.');
            redirect('admin/requests');
        }

        View::render('admin/request-detail', [
            'pageTitle'    => 'Manage ' . $req['reference_code'] . ' — HomeCare',
            'req'          => $req,
            'appointments' => Appointment::getByRequest($id),
            'errors'       => [],
        ], 'dashboard');
    }

    public function updateRequest(): void
    {
        $id = (int) ($_POST['request_id'] ?? 0);
        $req = $id > 0 ? RequestModel::findDetailedById($id) : null;
        if (!$req) {
            set_flash('error', 'Request not found.');
            redirect('admin/requests');
        }

        $v = new Validator($_POST);
        $v->required('status', 'Status')->inList('status', array_keys(request_statuses()), 'status')
          ->nonNegativeNumber('estimated_cost', 'Estimated cost')
          ->nonNegativeNumber('final_cost', 'Final cost')
          ->maxLength('admin_notes', 2000, 'Admin notes');

        if (!$v->passes()) {
            View::render('admin/request-detail', [
                'pageTitle'    => 'Manage ' . $req['reference_code'] . ' — HomeCare',
                'req'          => $req,
                'appointments' => Appointment::getByRequest($id),
                'errors'       => $v->errors(),
            ], 'dashboard');
            return;
        }

        $est = $v->value('estimated_cost') !== '' ? (float) $v->value('estimated_cost') : null;
        $fin = $v->value('final_cost') !== '' ? (float) $v->value('final_cost') : null;
        $newStatus = $v->value('status');

        RequestModel::updateAdminFields($id, $newStatus, $est, $fin, $v->value('admin_notes'));
        if (in_array($newStatus, ['rejected', 'cancelled'], true)) {
            Appointment::cancelActiveByRequest($id);
        }

        set_flash('success', 'Request status and quotation updated.');
        redirect('admin/request-detail', ['id' => $id]);
    }

    public function matching(): void
    {
        $id = isset($_GET['id']) && ctype_digit((string) $_GET['id']) ? (int) $_GET['id'] : 0;
        $req = $id > 0 ? RequestModel::findDetailedById($id) : null;
        if (!$req) {
            set_flash('error', 'Select a maintenance request to run technician matching.');
            redirect('admin/requests');
        }

        $targetDate = trim((string) ($_GET['date'] ?? $req['preferred_date']));
        if ($targetDate < date('Y-m-d')) {
            $targetDate = date('Y-m-d');
        }
        $targetPeriod = in_array(($_GET['period'] ?? ''), ['morning', 'afternoon'], true)
            ? (string) $_GET['period']
            : (string) $req['preferred_period'];

        $ranking = MatchingService::rankForRequest($req, $targetDate, $targetPeriod);
        $allTechnicians = Technician::getAllWithUsers();

        View::render('admin/matching', [
            'pageTitle'      => 'Technician Matching — ' . $req['reference_code'],
            'req'            => $req,
            'ranking'        => $ranking,
            'allTechnicians' => $allTechnicians,
            'targetDate'     => $targetDate,
            'targetPeriod'   => $targetPeriod,
        ], 'dashboard');
    }

    public function assignTechnician(): void
    {
        $requestId = (int) ($_POST['request_id'] ?? 0);
        $req = $requestId > 0 ? RequestModel::findDetailedById($requestId) : null;
        if (!$req) {
            set_flash('error', 'Request not found.');
            redirect('admin/requests');
        }

        $v = new Validator($_POST);
        $v->required('technician_id', 'Technician')->positiveInt('technician_id', 'Technician')
          ->required('scheduled_date', 'Appointment date')->date('scheduled_date', 'Appointment date')->futureOrToday('scheduled_date', 'Appointment date')
          ->required('time_period', 'Time period')->inList('time_period', ['morning', 'afternoon'], 'time period')
          ->nonNegativeNumber('estimated_cost', 'Quotation');

        if (!$v->passes()) {
            set_flash('error', implode(' ', $v->errors()));
            redirect('admin/matching', ['id' => $requestId]);
        }

        $techId = (int) $v->value('technician_id');
        $date = $v->value('scheduled_date');
        $period = $v->value('time_period');
        $duration = (int) ($req['estimated_duration_min'] ?? 90);
        [$defaultStart, $defaultEnd] = SchedulingService::periodWindow($period, $duration);

        $startTime = trim((string) ($_POST['start_time'] ?? ''));
        $endTime = trim((string) ($_POST['end_time'] ?? ''));
        if ($startTime === '' || $endTime === '') {
            $startTime = $defaultStart;
            $endTime = $defaultEnd;
        } else {
            if (strlen($startTime) === 5) {
                $startTime .= ':00';
            }
            if (strlen($endTime) === 5) {
                $endTime .= ':00';
            }
        }

        $est = $v->value('estimated_cost') !== '' ? (float) $v->value('estimated_cost') : null;
        $notes = trim((string) ($_POST['notes'] ?? ''));

        $result = SchedulingService::scheduleAssignment($requestId, $techId, $date, $period, $startTime, $endTime, $notes, $est);
        if (!$result['ok']) {
            set_flash('error', $result['error']);
            redirect('admin/matching', ['id' => $requestId, 'date' => $date, 'period' => $period]);
        }

        set_flash('success', 'Technician assigned and appointment scheduled for ' . format_date($date) . ' (' . substr($startTime, 0, 5) . '–' . substr($endTime, 0, 5) . ').');
        redirect('admin/request-detail', ['id' => $requestId]);
    }

    public function appointments(): void
    {
        View::render('admin/appointments', [
            'pageTitle'    => 'Appointments & Schedules — HomeCare',
            'appointments' => Appointment::getAllDetailed(),
            'technicians'  => Technician::getAllWithUsers(),
        ], 'dashboard');
    }

    public function updateAppointmentStatus(): void
    {
        $apptId = (int) ($_POST['appointment_id'] ?? 0);
        $action = trim((string) ($_POST['action'] ?? ''));
        $appt = $apptId > 0 ? Appointment::findById($apptId) : null;

        if (!$appt) {
            set_flash('error', 'Appointment not found.');
            redirect('admin/appointments');
        }

        if ($action === 'confirm') {
            $conflict = SchedulingService::detectConflict(
                (int) $appt['technician_id'],
                $appt['scheduled_date'],
                $appt['start_time'],
                $appt['end_time'],
                $apptId
            );
            if ($conflict) {
                set_flash('error', 'Cannot confirm: conflicts with ' . $conflict['reference_code'] . '.');
                redirect('admin/appointments');
            }
            Appointment::customerConfirm($apptId, (int) $appt['request_id']);
            set_flash('success', 'Appointment confirmed.');
        } elseif ($action === 'cancel') {
            Appointment::updateStatus($apptId, 'cancelled');
            set_flash('warning', 'Appointment cancelled.');
        } elseif ($action === 'reschedule') {
            $newDate = trim((string) ($_POST['scheduled_date'] ?? ''));
            $newPeriod = trim((string) ($_POST['time_period'] ?? 'morning'));
            if ($newDate === '' || $newDate < date('Y-m-d') || !in_array($newPeriod, ['morning', 'afternoon'], true)) {
                set_flash('error', 'Please provide a valid future date and period.');
                redirect('admin/appointments');
            }
            [$s, $e] = SchedulingService::periodWindow($newPeriod, 90);
            $conflict = SchedulingService::detectConflict((int) $appt['technician_id'], $newDate, $s, $e, $apptId);
            if ($conflict) {
                set_flash('error', 'Scheduling conflict with ' . $conflict['reference_code'] . ' (' . substr($conflict['start_time'], 0, 5) . '–' . substr($conflict['end_time'], 0, 5) . ').');
                redirect('admin/appointments');
            }
            Database::execute(
                'UPDATE appointments SET scheduled_date = :d, time_period = :p, start_time = :s, end_time = :e, status = "proposed", customer_confirmed = 0 WHERE id = :id',
                ['id' => $apptId, 'd' => $newDate, 'p' => $newPeriod, 's' => $s, 'e' => $e]
            );
            set_flash('success', 'Appointment rescheduled to ' . format_date($newDate) . ' (' . $newPeriod . ').');
        }

        redirect('admin/appointments');
    }

    public function reports(): void
    {
        $stats = RequestModel::getAdminStats();
        $monthly = RequestModel::getMonthlyCounts(6);
        $topServices = RequestModel::getTopRequestedServices(6);
        $techWorkload = Technician::getAllWithUsers();

        View::render('admin/reports', [
            'pageTitle'    => 'Business Reports & Analytics — HomeCare',
            'stats'        => $stats,
            'monthly'      => $monthly,
            'topServices'  => $topServices,
            'techWorkload' => $techWorkload,
        ], 'dashboard');
    }
}
