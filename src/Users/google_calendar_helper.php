<?php

function canShowGoogleCalendarButton(array $event, ?string $applicationStatus = null): bool
{
    $eventStatus = $event['event_status'] ?? '';
    if (in_array($eventStatus, ['Cancelled', 'Completed'], true)) {
        return false;
    }

    if ($applicationStatus !== null && in_array($applicationStatus, ['Declined', 'Cancelled'], true)) {
        return false;
    }

    return true;
}

function isConfirmedForGoogleCalendar(array $event, ?string $applicationStatus = null): bool
{
    if ($applicationStatus === 'Approved') {
        return true;
    }

    $regMethod = $event['registration_method'] ?? '';
    if ($regMethod === 'Instant Registration' && !in_array($applicationStatus, ['Declined', 'Cancelled'], true)) {
        return true;
    }

    return false;
}

function buildGoogleCalendarUrl(array $event): string
{
    $tz = new DateTimeZone('Asia/Manila');
    $utc = new DateTimeZone('UTC');

    $datePart = $event['event_date'] ?? date('Y-m-d');
    $startPart = !empty($event['start_time']) ? $event['start_time'] : '08:00:00';

    $startDt = new DateTime($datePart . ' ' . $startPart, $tz);

    if (!empty($event['end_time'])) {
        $endDt = new DateTime($datePart . ' ' . $event['end_time'], $tz);
        if ($endDt <= $startDt) {
            $endDt = (clone $startDt)->modify('+1 hour');
        }
    } else {
        $endDt = (clone $startDt)->modify('+1 hour');
    }

    $startUtc = $startDt->setTimezone($utc)->format('Ymd\THis\Z');
    $endUtc = $endDt->setTimezone($utc)->format('Ymd\THis\Z');

    $title = trim((string) ($event['event_title'] ?? 'Barangay Milagroso Youth Event'));

    $descriptionParts = [];
    if (!empty($event['short_description'])) {
        $descriptionParts[] = trim((string) $event['short_description']);
    } elseif (!empty($event['event_description'])) {
        $descriptionParts[] = trim(strip_tags((string) $event['event_description']));
    }
    if (!empty($event['organizer_name'])) {
        $descriptionParts[] = 'Organizer: ' . trim((string) $event['organizer_name']);
    }
    if (!empty($event['dress_code'])) {
        $descriptionParts[] = 'Dress Code: ' . trim((string) $event['dress_code']);
    }
    if (!empty($event['what_to_bring'])) {
        $descriptionParts[] = 'What to Bring: ' . trim((string) $event['what_to_bring']);
    }
    $descriptionParts[] = 'Reminder: Event scheduled in Barangay Milagroso, Sogod, Southern Leyte.';

    $params = [
        'action' => 'TEMPLATE',
        'text' => $title,
        'dates' => $startUtc . '/' . $endUtc,
        'details' => implode("\n\n", $descriptionParts),
        'location' => trim((string) ($event['location'] ?? 'Barangay Milagroso')),
        'ctz' => 'Asia/Manila',
    ];

    return 'https://calendar.google.com/calendar/render?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
}