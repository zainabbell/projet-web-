<?php
declare(strict_types=1);

class CustomerController
{
    public function dashboard(): void
    {
        $customerId = (int) current_user()['id'];
        $stats = RequestModel::getCustomerStats($customerId);
        $upcomingAppointments = Appointment::getUpcomingForCustomer($customerId);
        $recentRequests = array_slice(RequestModel::getByCustomer($customerId), 0, 5);
        $properties = Property::getByUser($customerId);
        $plans = MaintenancePlan::getByCustomer($customerId);

        $today = date('Y-m-d');
        $overduePlans = array_filter($plans, static fn(array $p): bool => $p['status'] === 'active' && $p['next_due_date'] < $today);
        $upcomingPlans = array_filter($plans, static fn(array $p): bool => $p['status'] === 'active' && $p['next_due_date'] >= $today);

        View::render('customer/dashboard', [
            'pageTitle'            => 'Customer Dashboard — HomeCare',
            'stats'                => $stats,
            'upcomingAppointments' => $upcomingAppointments,
            'recentRequests'       => $recentRequests,
            'propertyCount'        => count($properties),
            'overduePlans'         => array_values($overduePlans),
            'upcomingPlans'        => array_slice(array_values($upcomingPlans), 0, 3),
        ], 'dashboard');
    }

    public function properties(): void
    {
        $customerId = (int) current_user()['id'];
        $editProperty = null;
        if (isset($_GET['edit']) && ctype_digit((string) $_GET['edit'])) {
            $editProperty = Property::findByIdAndUser((int) $_GET['edit'], $customerId);
        }

        View::render('customer/properties', [
            'pageTitle'    => 'My Properties — HomeCare',
            'properties'   => Property::getByUser($customerId),
            'editProperty' => $editProperty,
            'errors'       => [],
            'old'          => [],
        ], 'dashboard');
    }

    public function storeProperty(): void
    {
        $customerId = (int) current_user()['id'];
        $v = new Validator($_POST);
        $v->required('label', 'Property name')->minLength('label', 2, 'Property name')->maxLength('label', 100, 'Property name')
          ->required('property_type', 'Property type')->inList('property_type', array_keys(property_types()), 'property type')
          ->required('address', 'Address')->minLength('address', 4, 'Address')->maxLength('address', 255, 'Address')
          ->required('city', 'City')->inList('city', allowed_cities(), 'city')
          ->maxLength('notes', 1000, 'Notes');

        if (!$v->passes()) {
            View::render('customer/properties', [
                'pageTitle'    => 'My Properties — HomeCare',
                'properties'   => Property::getByUser($customerId),
                'editProperty' => null,
                'errors'       => $v->errors(),
                'old'          => $_POST,
            ], 'dashboard');
            return;
        }

        Property::create($customerId, [
            'label'         => $v->value('label'),
            'property_type' => $v->value('property_type'),
            'address'       => $v->value('address'),
            'city'          => $v->value('city'),
            'notes'         => $v->value('notes'),
        ]);

        set_flash('success', 'Property added to your portfolio.');
        redirect('customer/properties');
    }

    public function updateProperty(): void
    {
        $customerId = (int) current_user()['id'];
        $id = (int) ($_POST['property_id'] ?? 0);
        $property = Property::findByIdAndUser($id, $customerId);
        if (!$property) {
            set_flash('error', 'Property not found or access denied.');
            redirect('customer/properties');
        }

        $v = new Validator($_POST);
        $v->required('label', 'Property name')->minLength('label', 2, 'Property name')->maxLength('label', 100, 'Property name')
          ->required('property_type', 'Property type')->inList('property_type', array_keys(property_types()), 'property type')
          ->required('address', 'Address')->minLength('address', 4, 'Address')->maxLength('address', 255, 'Address')
          ->required('city', 'City')->inList('city', allowed_cities(), 'city')
          ->maxLength('notes', 1000, 'Notes');

        if (!$v->passes()) {
            View::render('customer/properties', [
                'pageTitle'    => 'My Properties — HomeCare',
                'properties'   => Property::getByUser($customerId),
                'editProperty' => array_merge($property, $_POST),
                'errors'       => $v->errors(),
                'old'          => $_POST,
            ], 'dashboard');
            return;
        }

        Property::updateForUser($id, $customerId, [
            'label'         => $v->value('label'),
            'property_type' => $v->value('property_type'),
            'address'       => $v->value('address'),
            'city'          => $v->value('city'),
            'notes'         => $v->value('notes'),
        ]);

        set_flash('success', 'Property updated successfully.');
        redirect('customer/properties');
    }

    public function deleteProperty(): void
    {
        $customerId = (int) current_user()['id'];
        $id = (int) ($_POST['property_id'] ?? 0);
        $property = Property::findByIdAndUser($id, $customerId);

        if (!$property) {
            set_flash('error', 'Property not found or access denied.');
            redirect('customer/properties');
        }

        if (Property::hasDependentRecords($id)) {
            set_flash('error', 'Cannot delete this property because it is linked to existing maintenance requests or preventive plans.');
            redirect('customer/properties');
        }

        Property::deleteForUser($id, $customerId);
        set_flash('success', 'Property deleted.');
        redirect('customer/properties');
    }

    public function createRequest(): void
    {
        $customerId = (int) current_user()['id'];
        $properties = Property::getByUser($customerId);
        $categories = Service::getAllCategories();
        $services = Service::getAllWithCategories(true);

        $preselectedServiceId = isset($_GET['service_id']) && ctype_digit((string) $_GET['service_id'])
            ? (int) $_GET['service_id']
            : null;
        $preselectedCategoryId = null;
        if ($preselectedServiceId) {
            $svc = Service::findById($preselectedServiceId);
            if ($svc) {
                $preselectedCategoryId = (int) $svc['category_id'];
            }
        }

        View::render('customer/create-request', [
            'pageTitle'  => 'Submit Maintenance Request — HomeCare',
            'properties' => $properties,
            'categories' => $categories,
            'services'   => $services,
            'errors'     => [],
            'old'        => [
                'category_id' => $preselectedCategoryId,
                'service_id'  => $preselectedServiceId,
                'property_id' => $_GET['property_id'] ?? '',
                'priority'    => 'normal',
                'preferred_period' => 'morning',
            ],
        ], 'dashboard');
    }

    public function storeRequest(): void
    {
        $customerId = (int) current_user()['id'];
        $properties = Property::getByUser($customerId);
        $categories = Service::getAllCategories();
        $services = Service::getAllWithCategories(true);

        $v = new Validator($_POST);
        $v->required('property_id', 'Property')->positiveInt('property_id', 'Property')
          ->required('category_id', 'Service category')->positiveInt('category_id', 'Service category')
          ->required('service_id', 'Service')->positiveInt('service_id', 'Service')
          ->required('description', 'Problem description')->minLength('description', 10, 'Problem description')->maxLength('description', 2000, 'Problem description')
          ->required('priority', 'Priority')->inList('priority', ['low', 'normal', 'high', 'urgent'], 'priority')
          ->required('preferred_date', 'Preferred date')->date('preferred_date', 'Preferred date')->futureOrToday('preferred_date', 'Preferred date')
          ->required('preferred_period', 'Preferred time period')->inList('preferred_period', ['morning', 'afternoon'], 'preferred time period')
          ->maxLength('additional_notes', 1000, 'Additional notes');

        // Ownership & integrity checks
        $propId = (int) $v->value('property_id');
        if ($propId > 0 && !Property::findByIdAndUser($propId, $customerId)) {
            $v->addError('property_id', 'Please select one of your registered properties.');
        }

        $serviceId = (int) $v->value('service_id');
        $catId = (int) $v->value('category_id');
        $svc = $serviceId > 0 ? Service::findById($serviceId) : null;
        if (!$svc || (int) $svc['is_available'] !== 1) {
            $v->addError('service_id', 'Please select an available maintenance service.');
        } elseif ($catId > 0 && (int) $svc['category_id'] !== $catId) {
            $v->addError('service_id', 'Selected service does not belong to the chosen category.');
        }

        if (!$v->passes()) {
            View::render('customer/create-request', [
                'pageTitle'  => 'Submit Maintenance Request — HomeCare',
                'properties' => $properties,
                'categories' => $categories,
                'services'   => $services,
                'errors'     => $v->errors(),
                'old'        => $_POST,
            ], 'dashboard');
            return;
        }

        $created = RequestModel::create($customerId, [
            'property_id'      => $propId,
            'service_id'       => $serviceId,
            'description'      => $v->value('description'),
            'additional_notes' => $v->value('additional_notes'),
            'priority'         => $v->value('priority'),
            'preferred_date'   => $v->value('preferred_date'),
            'preferred_period' => $v->value('preferred_period'),
        ]);

        set_flash('success', 'Request ' . $created['reference_code'] . ' submitted! Our team will review and match a technician shortly.');
        redirect('customer/request-detail', ['id' => $created['id']]);
    }

    public function requests(): void
    {
        $customerId = (int) current_user()['id'];
        $status = trim((string) ($_GET['status'] ?? 'all'));
        $search = trim((string) ($_GET['q'] ?? ''));

        $requests = RequestModel::getByCustomer($customerId, $status, $search);

        View::render('customer/requests', [
            'pageTitle'      => 'My Maintenance Requests — HomeCare',
            'requests'       => $requests,
            'statusFilter'   => $status,
            'searchQuery'    => $search,
        ], 'dashboard');
    }

    public function requestDetail(): void
    {
        $customerId = (int) current_user()['id'];
        $id = isset($_GET['id']) && ctype_digit((string) $_GET['id']) ? (int) $_GET['id'] : 0;

        $req = $id > 0 ? RequestModel::findDetailedForCustomer($id, $customerId) : null;
        if (!$req) {
            set_flash('error', 'Maintenance request not found or access denied.');
            redirect('customer/requests');
        }

        $appointments = Appointment::getByRequest($id);

        View::render('customer/request-detail', [
            'pageTitle'    => 'Request ' . $req['reference_code'] . ' — HomeCare',
            'req'          => $req,
            'appointments' => $appointments,
            'errors'       => [],
        ], 'dashboard');
    }

    public function cancelRequest(): void
    {
        $customerId = (int) current_user()['id'];
        $id = (int) ($_POST['request_id'] ?? 0);
        $req = $id > 0 ? RequestModel::findDetailedForCustomer($id, $customerId) : null;

        if (!$req) {
            set_flash('error', 'Request not found or access denied.');
            redirect('customer/requests');
        }

        if (!in_array($req['status'], ['pending', 'under_review', 'assigned'], true)) {
            set_flash('error', 'This request can no longer be cancelled because work is confirmed or already underway.');
            redirect('customer/request-detail', ['id' => $id]);
        }

        RequestModel::updateStatus($id, 'cancelled');
        Appointment::cancelActiveByRequest($id);
        set_flash('success', 'Request ' . $req['reference_code'] . ' has been cancelled.');
        redirect('customer/request-detail', ['id' => $id]);
    }

    public function submitReview(): void
    {
        $customerId = (int) current_user()['id'];
        $id = (int) ($_POST['request_id'] ?? 0);
        $req = $id > 0 ? RequestModel::findDetailedForCustomer($id, $customerId) : null;

        if (!$req) {
            set_flash('error', 'Request not found or access denied.');
            redirect('customer/requests');
        }

        if ($req['status'] !== 'completed' || empty($req['assigned_technician_id'])) {
            set_flash('error', 'Only completed interventions with an assigned technician can be reviewed.');
            redirect('customer/request-detail', ['id' => $id]);
        }

        if (Review::findByRequest($id)) {
            set_flash('warning', 'You have already submitted a review for this intervention.');
            redirect('customer/request-detail', ['id' => $id]);
        }

        $v = new Validator($_POST);
        $v->required('rating', 'Rating')->intRange('rating', 1, 5, 'Rating')
          ->required('comment', 'Review comment')->minLength('comment', 5, 'Review comment')->maxLength('comment', 1000, 'Review comment');

        if (!$v->passes()) {
            View::render('customer/request-detail', [
                'pageTitle'    => 'Request ' . $req['reference_code'] . ' — HomeCare',
                'req'          => $req,
                'appointments' => Appointment::getByRequest($id),
                'errors'       => $v->errors(),
            ], 'dashboard');
            return;
        }

        Review::create($id, $customerId, (int) $req['assigned_technician_id'], (int) $v->value('rating'), $v->value('comment'));
        set_flash('success', 'Thank you for your feedback! Your review has been recorded.');
        redirect('customer/request-detail', ['id' => $id]);
    }

    public function appointments(): void
    {
        $customerId = (int) current_user()['id'];
        View::render('customer/appointments', [
            'pageTitle'    => 'My Appointments — HomeCare',
            'appointments' => Appointment::getByCustomer($customerId),
        ], 'dashboard');
    }

    public function confirmAppointment(): void
    {
        $customerId = (int) current_user()['id'];
        $apptId = (int) ($_POST['appointment_id'] ?? 0);
        $appt = $apptId > 0 ? Appointment::findByIdAndCustomer($apptId, $customerId) : null;

        if (!$appt) {
            set_flash('error', 'Appointment not found or access denied.');
            redirect('customer/appointments');
        }

        if (!in_array($appt['status'], ['proposed', 'reschedule_requested'], true)) {
            set_flash('warning', 'This appointment cannot be confirmed in its current state.');
            redirect('customer/appointments');
        }

        Appointment::customerConfirm($apptId, (int) $appt['request_id']);
        set_flash('success', 'Appointment confirmed! Your technician is scheduled for ' . format_date($appt['scheduled_date']) . '.');
        redirect('customer/appointments');
    }

    public function rescheduleAppointment(): void
    {
        $customerId = (int) current_user()['id'];
        $apptId = (int) ($_POST['appointment_id'] ?? 0);
        $appt = $apptId > 0 ? Appointment::findByIdAndCustomer($apptId, $customerId) : null;

        if (!$appt) {
            set_flash('error', 'Appointment not found or access denied.');
            redirect('customer/appointments');
        }

        $note = trim((string) ($_POST['reschedule_note'] ?? ''));
        if (mb_strlen($note) < 5) {
            set_flash('error', 'Please explain your preferred new date or time window.');
            redirect('customer/appointments');
        }

        Appointment::customerRequestReschedule($apptId, $note);
        set_flash('success', 'Reschedule request sent to our coordination team.');
        redirect('customer/appointments');
    }

    public function history(): void
    {
        $customerId = (int) current_user()['id'];
        $completed = Database::fetchAll(
            'SELECT r.id, r.reference_code, r.description, r.final_cost, r.status,
                    p.label AS property_label, p.city AS property_city,
                    s.name AS service_name,
                    tu.full_name AS technician_name,
                    ir.completion_date, ir.work_performed,
                    rv.rating
             FROM requests r
             INNER JOIN properties p ON p.id = r.property_id
             INNER JOIN services s ON s.id = r.service_id
             LEFT JOIN technicians t ON t.id = r.assigned_technician_id
             LEFT JOIN users tu ON tu.id = t.user_id
             LEFT JOIN intervention_reports ir ON ir.request_id = r.id
             LEFT JOIN reviews rv ON rv.request_id = r.id
             WHERE r.customer_id = :customer_id AND r.status = "completed"
             ORDER BY COALESCE(ir.completion_date, r.updated_at) DESC',
            ['customer_id' => $customerId]
        );

        View::render('customer/history', [
            'pageTitle' => 'Maintenance History — HomeCare',
            'history'   => $completed,
        ], 'dashboard');
    }

    public function maintenancePlans(): void
    {
        $customerId = (int) current_user()['id'];
        View::render('customer/maintenance-plans', [
            'pageTitle'  => 'Preventive Maintenance Plans — HomeCare',
            'plans'      => MaintenancePlan::getByCustomer($customerId),
            'properties' => Property::getByUser($customerId),
            'services'   => Service::getAllWithCategories(true),
            'errors'     => [],
            'old'        => ['interval_months' => 6, 'last_done_date' => date('Y-m-d')],
        ], 'dashboard');
    }

    public function storeMaintenancePlan(): void
    {
        $customerId = (int) current_user()['id'];
        $v = new Validator($_POST);
        $v->required('property_id', 'Property')->positiveInt('property_id', 'Property')
          ->required('service_id', 'Service')->positiveInt('service_id', 'Service')
          ->required('title', 'Plan title')->minLength('title', 3, 'Plan title')->maxLength('title', 120, 'Plan title')
          ->required('interval_months', 'Interval')->intRange('interval_months', 1, 36, 'Interval (months)')
          ->required('last_done_date', 'Last maintenance date')->date('last_done_date', 'Last maintenance date');

        $propId = (int) $v->value('property_id');
        if ($propId > 0 && !Property::findByIdAndUser($propId, $customerId)) {
            $v->addError('property_id', 'Please select one of your own properties.');
        }

        $serviceId = (int) $v->value('service_id');
        if ($serviceId > 0 && !Service::findById($serviceId)) {
            $v->addError('service_id', 'Please select a valid service.');
        }

        if (!$v->passes()) {
            View::render('customer/maintenance-plans', [
                'pageTitle'  => 'Preventive Maintenance Plans — HomeCare',
                'plans'      => MaintenancePlan::getByCustomer($customerId),
                'properties' => Property::getByUser($customerId),
                'services'   => Service::getAllWithCategories(true),
                'errors'     => $v->errors(),
                'old'        => $_POST,
            ], 'dashboard');
            return;
        }

        MaintenancePlan::create($customerId, [
            'property_id'     => $propId,
            'service_id'      => $serviceId,
            'title'           => $v->value('title'),
            'interval_months' => (int) $v->value('interval_months'),
            'last_done_date'  => $v->value('last_done_date'),
            'notes'           => $v->value('notes'),
        ]);

        set_flash('success', 'Preventive maintenance plan created and next due date calculated.');
        redirect('customer/maintenance-plans');
    }

    public function completeMaintenanceCycle(): void
    {
        $customerId = (int) current_user()['id'];
        $id = (int) ($_POST['plan_id'] ?? 0);
        if (!MaintenancePlan::findByIdAndCustomer($id, $customerId)) {
            set_flash('error', 'Maintenance plan not found.');
            redirect('customer/maintenance-plans');
        }
        MaintenancePlan::markCompletedCycle($id, $customerId);
        set_flash('success', 'Maintenance cycle marked complete and next due date updated.');
        redirect('customer/maintenance-plans');
    }

    public function deleteMaintenancePlan(): void
    {
        $customerId = (int) current_user()['id'];
        $id = (int) ($_POST['plan_id'] ?? 0);
        if (!MaintenancePlan::findByIdAndCustomer($id, $customerId)) {
            set_flash('error', 'Maintenance plan not found.');
            redirect('customer/maintenance-plans');
        }
        MaintenancePlan::deleteForCustomer($id, $customerId);
        set_flash('success', 'Preventive maintenance plan removed.');
        redirect('customer/maintenance-plans');
    }
}
