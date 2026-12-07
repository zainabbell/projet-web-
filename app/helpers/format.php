<?php
declare(strict_types=1);

/**
 * Formatting, Domain Constants, and UI Badge Helpers
 */

function format_currency(float|int|string|null $amount): string
{
    if ($amount === null || $amount === '') {
        return '—';
    }
    return number_format((float) $amount, 2, '.', ' ') . ' TND';
}

function format_date(?string $date): string
{
    if (!$date) {
        return '—';
    }
    $ts = strtotime($date);
    return $ts ? date('d M Y', $ts) : $date;
}

function format_time(?string $time): string
{
    if (!$time) {
        return '—';
    }
    $ts = strtotime($time);
    return $ts ? date('H:i', $ts) : $time;
}

function allowed_cities(): array
{
    return ['Tunis', 'Ariana', 'La Marsa', 'Ben Arous', 'Sousse', 'Nabeul', 'Sfax'];
}

function property_types(): array
{
    return [
        'apartment' => 'Apartment',
        'house'     => 'House',
        'villa'     => 'Villa',
        'office'    => 'Office',
        'other'     => 'Other',
    ];
}

function request_statuses(): array
{
    return [
        'pending'      => 'Pending',
        'under_review' => 'Under Review',
        'assigned'     => 'Assigned',
        'confirmed'    => 'Confirmed',
        'in_progress'  => 'In Progress',
        'completed'    => 'Completed',
        'rejected'     => 'Rejected',
        'cancelled'    => 'Cancelled',
    ];
}

function status_label(string $status): string
{
    return match ($status) {
        'pending'              => 'Pending',
        'under_review'         => 'Under Review',
        'assigned'             => 'Assigned',
        'confirmed'            => 'Confirmed',
        'in_progress'          => 'In Progress',
        'completed'            => 'Completed',
        'rejected'             => 'Rejected',
        'cancelled'            => 'Cancelled',
        'proposed'             => 'Proposed',
        'reschedule_requested' => 'Reschedule Requested',
        'available'            => 'Available',
        'busy'                 => 'Busy',
        'unavailable'          => 'Unavailable',
        'active'               => 'Active',
        'paused'               => 'Paused',
        default                => ucfirst(str_replace('_', ' ', $status)),
    };
}

function status_badge_class(string $status): string
{
    return match ($status) {
        'completed', 'confirmed', 'available', 'active' => 'badge-success',
        'assigned', 'in_progress', 'under_review'       => 'badge-info',
        'pending', 'proposed', 'busy', 'reschedule_requested', 'paused' => 'badge-warning',
        'rejected', 'cancelled', 'unavailable'          => 'badge-danger',
        default                                         => 'badge-neutral',
    };
}

function priority_badge_class(string $priority): string
{
    return match ($priority) {
        'urgent' => 'badge-danger',
        'high'   => 'badge-warning',
        'normal' => 'badge-info',
        default  => 'badge-neutral',
    };
}

function period_label(string $period): string
{
    return match ($period) {
        'morning'   => 'Morning (08:30 – 12:30)',
        'afternoon' => 'Afternoon (13:30 – 17:30)',
        'both'      => 'Morning & Afternoon',
        default     => ucfirst($period),
    };
}
