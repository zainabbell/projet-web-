<?php
declare(strict_types=1);

/**
 * MatchingService — Central Mechanism 1: Intelligent Technician Matching
 *
 * Implements weighted suitability ranking:
 *   Score = (0.40 * S) + (0.30 * A) + (0.20 * L) + (0.10 * W)
 * where S, A, L, W are each normalized in [0.0, 1.0].
 *
 * Eligibility filters exclude technicians before scoring if they:
 *  - have an inactive user account
 *  - are marked unavailable
 *  - do not cover the requested service
 *  - have a scheduling conflict or reached daily capacity for the requested slot
 */
class MatchingService
{
    public const WEIGHT_SPECIALTY    = 0.40;
    public const WEIGHT_AVAILABILITY = 0.30;
    public const WEIGHT_LOCATION     = 0.20;
    public const WEIGHT_WORKLOAD     = 0.10;

    public static function rankForRequest(array $request, ?string $targetDate = null, ?string $targetPeriod = null): array
    {
        $serviceId = (int) $request['service_id'];
        $propertyCity = trim((string) ($request['property_city'] ?? ''));
        $date = $targetDate ?: (string) $request['preferred_date'];
        $period = $targetPeriod ?: (string) $request['preferred_period'];

        $durationMin = (int) ($request['estimated_duration_min'] ?? 90);
        [$slotStart, $slotEnd] = SchedulingService::periodWindow($period, $durationMin);

        // Fetch all technicians with user details, skill level for this service (if any), and rating
        $candidates = Database::fetchAll(
            'SELECT t.*, u.full_name, u.phone, u.email, u.is_active,
                    ts.skill_level,
                    ROUND(AVG(rv.rating), 1) AS avg_rating,
                    COUNT(DISTINCT rv.id) AS review_count
             FROM technicians t
             INNER JOIN users u ON u.id = t.user_id
             LEFT JOIN technician_services ts ON ts.technician_id = t.id AND ts.service_id = :service_id
             LEFT JOIN reviews rv ON rv.technician_id = t.id
             GROUP BY t.id, ts.skill_level
             ORDER BY u.full_name ASC',
            ['service_id' => $serviceId]
        );

        $eligible = [];
        $excluded = [];
        $dayOfWeek = date('D', strtotime($date)); // e.g., Mon, Tue

        foreach ($candidates as $tech) {
            $techId = (int) $tech['id'];

            // 1. Eligibility exclusions
            if ((int) $tech['is_active'] !== 1) {
                $excluded[] = [
                    'technician_id' => $techId,
                    'full_name'     => $tech['full_name'],
                    'specialty'     => $tech['specialty'],
                    'reason'        => 'Account is inactive.',
                ];
                continue;
            }

            if (empty($tech['skill_level'])) {
                $excluded[] = [
                    'technician_id' => $techId,
                    'full_name'     => $tech['full_name'],
                    'specialty'     => $tech['specialty'],
                    'reason'        => 'Does not offer the requested service.',
                ];
                continue;
            }

            if ($tech['availability_status'] === 'unavailable') {
                $excluded[] = [
                    'technician_id' => $techId,
                    'full_name'     => $tech['full_name'],
                    'specialty'     => $tech['specialty'],
                    'reason'        => 'Marked as unavailable.',
                ];
                continue;
            }

            // Check scheduling conflict for the proposed date & period
            $conflict = SchedulingService::detectConflict($techId, $date, $slotStart, $slotEnd);
            if ($conflict !== null) {
                $excluded[] = [
                    'technician_id' => $techId,
                    'full_name'     => $tech['full_name'],
                    'specialty'     => $tech['specialty'],
                    'reason'        => 'Scheduling conflict on ' . $date . ' (' . $conflict['reference_code'] . ', ' . substr($conflict['start_time'], 0, 5) . '–' . substr($conflict['end_time'], 0, 5) . ').',
                ];
                continue;
            }

            $dailyJobs = SchedulingService::countJobsOnDate($techId, $date);
            $maxJobs = max(1, (int) $tech['max_daily_jobs']);
            if ($dailyJobs >= $maxJobs) {
                $excluded[] = [
                    'technician_id' => $techId,
                    'full_name'     => $tech['full_name'],
                    'specialty'     => $tech['specialty'],
                    'reason'        => "Reached daily capacity ({$dailyJobs}/{$maxJobs} jobs) on {$date}.",
                ];
                continue;
            }

            // 2. Compute normalized component scores [0.0 .. 1.0]
            $S = ($tech['skill_level'] === 'primary') ? 1.0 : 0.7;

            $A = ($tech['availability_status'] === 'available') ? 1.0 : 0.5;
            $availDays = array_map('trim', explode(',', (string) $tech['available_days']));
            if (!in_array($dayOfWeek, $availDays, true)) {
                $A -= 0.5;
            }
            if ($tech['available_periods'] !== 'both' && $tech['available_periods'] !== $period) {
                $A -= 0.3;
            }
            $A = max(0.0, min(1.0, $A));

            $serviceCities = array_map(
                static fn(string $c): string => strtolower(trim($c)),
                explode(',', (string) $tech['service_cities'])
            );
            $propCityNorm = strtolower($propertyCity);
            $primaryCityNorm = strtolower(trim((string) $tech['primary_city']));

            if ($primaryCityNorm === $propCityNorm) {
                $L = 1.0;
                $locLabel = "Based in {$tech['primary_city']} (exact city match)";
            } elseif (in_array($propCityNorm, $serviceCities, true)) {
                $L = 0.65;
                $locLabel = "Covers {$propertyCity} from {$tech['primary_city']}";
            } else {
                $L = 0.25;
                $locLabel = "Outside regular zone (based in {$tech['primary_city']})";
            }

            $W = max(0.0, min(1.0, 1.0 - ($dailyJobs / $maxJobs)));

            // 3. Weighted Score
            $rawScore = (self::WEIGHT_SPECIALTY * $S)
                      + (self::WEIGHT_AVAILABILITY * $A)
                      + (self::WEIGHT_LOCATION * $L)
                      + (self::WEIGHT_WORKLOAD * $W);

            $percentage = round($rawScore * 100, 1);

            $reasons = [
                $tech['skill_level'] === 'primary' ? 'Primary service specialist' : 'Secondary qualified skill',
                $locLabel,
                $tech['availability_status'] === 'available' ? 'Available status' : 'Busy status (reduced score)',
                "Workload: {$dailyJobs}/{$maxJobs} jobs on {$date}",
            ];

            $eligible[] = [
                'technician_id'    => $techId,
                'full_name'        => $tech['full_name'],
                'phone'            => $tech['phone'],
                'specialty'        => $tech['specialty'],
                'primary_city'     => $tech['primary_city'],
                'service_cities'   => $tech['service_cities'],
                'availability'     => $tech['availability_status'],
                'skill_level'      => $tech['skill_level'],
                'daily_jobs'       => $dailyJobs,
                'max_daily_jobs'   => $maxJobs,
                'avg_rating'       => $tech['avg_rating'],
                'review_count'     => (int) $tech['review_count'],
                'scores'           => [
                    'S' => round($S, 2),
                    'A' => round($A, 2),
                    'L' => round($L, 2),
                    'W' => round($W, 2),
                ],
                'match_percentage' => $percentage,
                'reasons'          => $reasons,
            ];
        }

        // Sort descending by match_percentage, then lower daily_jobs, then higher avg_rating
        usort($eligible, static function (array $a, array $b): int {
            if ($a['match_percentage'] !== $b['match_percentage']) {
                return $b['match_percentage'] <=> $a['match_percentage'];
            }
            if ($a['daily_jobs'] !== $b['daily_jobs']) {
                return $a['daily_jobs'] <=> $b['daily_jobs'];
            }
            return ($b['avg_rating'] ?? 0) <=> ($a['avg_rating'] ?? 0);
        });

        return [
            'eligible' => $eligible,
            'excluded' => $excluded,
            'criteria' => [
                'date'       => $date,
                'period'     => $period,
                'slot_start' => $slotStart,
                'slot_end'   => $slotEnd,
                'city'       => $propertyCity,
            ],
        ];
    }
}
