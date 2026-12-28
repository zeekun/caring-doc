<?php
/** Availability engine (ported from the tested Node logic). */

class AvailabilityError extends RuntimeException {
    public string $errorCode;
    public int $status;
    public function __construct(string $code, string $message, int $status = 400) {
        parent::__construct($message);
        $this->errorCode = $code;
        $this->status = $status;
    }
}

/** Hidden placeholder doctor used when a service is booked without choosing a doctor. */
const CD_CLINIC_DOCTOR_SLUG = 'clinic-assignment';
const CD_CLINIC_DOCTOR_NAME = 'Clinic will assign a doctor';

function map_service(?array $row): ?array {
    if (!$row) return null;
    $includes = json_decode((string)($row['includes_json'] ?? '[]'), true);
    return [
        'id' => (int)$row['id'], 'slug' => $row['slug'], 'title' => $row['title'], 'category' => $row['category'],
        'catLabel' => $row['cat_label'], 'icon' => $row['icon'], 'tint' => $row['tint'], 'durationMin' => (int)$row['duration_min'],
        'summary' => $row['summary'], 'description' => $row['description'] ?? '',
        'includes' => is_array($includes) ? $includes : [], 'note' => $row['note'] ?: null,
        'featured' => (bool)$row['featured'], 'isActive' => (bool)$row['is_active'], 'sortOrder' => (int)$row['sort_order'],
        'seoTitle' => $row['seo_title'] ?: null, 'seoDescription' => $row['seo_description'] ?: null,
        'createdAt' => $row['created_at'], 'updatedAt' => $row['updated_at'],
    ];
}

function map_doctor(?array $row): ?array {
    if (!$row) return null;
    return [
        'id' => (int)$row['id'], 'slug' => $row['slug'], 'name' => $row['name'], 'role' => $row['role'],
        'focus' => $row['focus'] ?? '', 'credentials' => $row['credentials'] ?? '', 'languages' => $row['languages'] ?? '',
        'bio' => $row['bio'] ?? '', 'img' => $row['img'] ?? '', 'isActive' => (bool)$row['is_active'],
        'isSample' => (bool)$row['is_sample'], 'sortOrder' => (int)$row['sort_order'],
        'createdAt' => $row['created_at'], 'updatedAt' => $row['updated_at'],
    ];
}

function get_service_by_slug(PDO $pdo, string $slug, bool $includeInactive = false): ?array {
    $stmt = $pdo->prepare('SELECT * FROM services WHERE slug = ?');
    $stmt->execute([$slug]);
    $row = $stmt->fetch();
    if (!$row) return null;
    if (!$includeInactive && !$row['is_active']) return null;
    return map_service($row);
}

function get_service_by_id(PDO $pdo, int $id): ?array {
    $stmt = $pdo->prepare('SELECT * FROM services WHERE id = ?');
    $stmt->execute([$id]);
    return map_service($stmt->fetch() ?: null);
}

function list_services(PDO $pdo, bool $featuredOnly = false, bool $includeInactive = false): array {
    $where = [];
    if (!$includeInactive) $where[] = 'is_active = 1';
    if ($featuredOnly) $where[] = 'featured = 1';
    $sql = 'SELECT * FROM services' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY sort_order ASC, id ASC';
    return array_map('map_service', $pdo->query($sql)->fetchAll());
}

function get_doctor_by_slug(PDO $pdo, string $slug, bool $includeInactive = false): ?array {
    $stmt = $pdo->prepare('SELECT * FROM doctors WHERE slug = ?');
    $stmt->execute([$slug]);
    $row = $stmt->fetch();
    if (!$row) return null;
    if (!$includeInactive && !$row['is_active']) return null;
    return map_doctor($row);
}

function get_doctor_by_id(PDO $pdo, int $id, bool $includeInactive = true): ?array {
    $stmt = $pdo->prepare('SELECT * FROM doctors WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) return null;
    if (!$includeInactive && !$row['is_active']) return null;
    return map_doctor($row);
}

function list_doctors(PDO $pdo, bool $includeInactive = false): array {
    $sql = 'SELECT * FROM doctors WHERE slug <> ?' . ($includeInactive ? '' : ' AND is_active = 1') . ' ORDER BY sort_order ASC, id ASC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([CD_CLINIC_DOCTOR_SLUG]);
    return array_map('map_doctor', $stmt->fetchAll());
}

/**
 * Return the hidden placeholder doctor used for bookings made without a doctor.
 * Created on demand so existing databases need no schema change; it is hidden
 * from every doctor listing and is never bookable as a named doctor.
 */
function get_clinic_assignment_doctor(PDO $pdo): array {
    static $cache = [];
    $key = spl_object_id($pdo);
    if (isset($cache[$key])) return $cache[$key];
    $stmt = $pdo->prepare('SELECT * FROM doctors WHERE slug = ?');
    $stmt->execute([CD_CLINIC_DOCTOR_SLUG]);
    $row = $stmt->fetch();
    if (!$row) {
        $now = now_iso();
        try {
            $pdo->prepare('INSERT INTO doctors (slug, name, role, focus, credentials, languages, bio, img, is_active, is_sample, sort_order, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, 0, 9999, ?, ?)')
                ->execute([CD_CLINIC_DOCTOR_SLUG, CD_CLINIC_DOCTOR_NAME, 'Unassigned booking', 'Doctor to be assigned', '', '', 'System placeholder used when a patient books a service without choosing a doctor.', '', $now, $now]);
        } catch (Throwable $e) {
            // A concurrent request may have created it first.
        }
        $stmt = $pdo->prepare('SELECT * FROM doctors WHERE slug = ?');
        $stmt->execute([CD_CLINIC_DOCTOR_SLUG]);
        $row = $stmt->fetch();
        if (!$row) throw new RuntimeException('Could not prepare the clinic assignment placeholder.');
    }
    $cache[$key] = map_doctor($row);
    return $cache[$key];
}

function get_doctor_services(PDO $pdo, int $doctorId): array {
    $stmt = $pdo->prepare('SELECT ds.service_id, ds.in_clinic, ds.telehealth, s.slug, s.title, s.duration_min, s.is_active FROM doctor_services ds JOIN services s ON s.id = ds.service_id WHERE ds.doctor_id = ? ORDER BY s.sort_order ASC, s.id ASC');
    $stmt->execute([$doctorId]);
    $out = [];
    foreach ($stmt->fetchAll() as $r) {
        $out[] = [
            'serviceId' => (int)$r['service_id'], 'slug' => $r['slug'], 'title' => $r['title'], 'durationMin' => (int)$r['duration_min'],
            'inClinic' => (bool)$r['in_clinic'], 'telehealth' => (bool)$r['telehealth'], 'isActive' => (bool)$r['is_active'],
        ];
    }
    return $out;
}

function list_eligible_doctors(PDO $pdo, int $serviceId, string $mode): array {
    $col = $mode === 'telehealth' ? 'ds.telehealth' : 'ds.in_clinic';
    $stmt = $pdo->prepare("SELECT d.* FROM doctors d JOIN doctor_services ds ON ds.doctor_id = d.id WHERE ds.service_id = ? AND {$col} = 1 AND d.is_active = 1 ORDER BY d.sort_order ASC, d.id ASC");
    $stmt->execute([$serviceId]);
    return array_map('map_doctor', $stmt->fetchAll());
}

function get_doctors_for_service(PDO $pdo, string $serviceSlug, ?string $mode = null): ?array {
    $service = get_service_by_slug($pdo, $serviceSlug);
    if (!$service) return null;
    if ($mode) {
        $doctors = list_eligible_doctors($pdo, $service['id'], $mode);
    } else {
        $stmt = $pdo->prepare('SELECT DISTINCT d.* FROM doctors d JOIN doctor_services ds ON ds.doctor_id = d.id WHERE ds.service_id = ? AND d.is_active = 1 ORDER BY d.sort_order ASC, d.id ASC');
        $stmt->execute([$service['id']]);
        $doctors = array_map('map_doctor', $stmt->fetchAll());
    }
    return ['service' => $service, 'doctors' => $doctors];
}

function get_time_off_rows(PDO $pdo, int $doctorId): array {
    $stmt = $pdo->prepare('SELECT id, doctor_id, start_date, end_date, reason, created_at FROM time_off WHERE doctor_id = ? ORDER BY start_date ASC, id ASC');
    $stmt->execute([$doctorId]);
    $out = [];
    foreach ($stmt->fetchAll() as $r) {
        $out[] = ['id' => (int)$r['id'], 'doctorId' => (int)$r['doctor_id'], 'startDate' => $r['start_date'], 'endDate' => $r['end_date'], 'reason' => $r['reason'] ?? '', 'createdAt' => $r['created_at']];
    }
    return $out;
}

function get_schedule_rows(PDO $pdo, int $doctorId): array {
    $stmt = $pdo->prepare('SELECT id, doctor_id, weekday, start_time, end_time FROM schedules WHERE doctor_id = ? ORDER BY weekday ASC, start_time ASC');
    $stmt->execute([$doctorId]);
    $out = [];
    foreach ($stmt->fetchAll() as $r) {
        $out[] = ['id' => (int)$r['id'], 'doctorId' => (int)$r['doctor_id'], 'weekday' => (int)$r['weekday'], 'startTime' => $r['start_time'], 'endTime' => $r['end_time']];
    }
    return $out;
}

/** Generate slots for one or more time windows, excluding overlapping busy rows. */
function compute_slots_for_schedules(array $daySchedules, array $busyRows, int $duration, int $step, int $earliest): array {
    if ($duration <= 0) return [];
    $busy = [];
    foreach ($busyRows as $b) {
        $bs = minutes_from_time($b['start_time']);
        $be = minutes_from_time($b['end_time']);
        if ($bs !== null && $be !== null) $busy[] = [$bs, $be];
    }

    $slots = [];
    $seen = [];
    foreach ($daySchedules as $win) {
        $winStart = minutes_from_time($win['start_time']);
        $winEnd = minutes_from_time($win['end_time']);
        if ($winStart === null || $winEnd === null || $winEnd <= $winStart) continue;
        for ($start = $winStart; $start + $duration <= $winEnd; $start += $step) {
            if ($start < $earliest) continue;
            $end = $start + $duration;
            $conflict = false;
            foreach ($busy as [$bStart, $bEnd]) {
                if ($bStart < $end && $bEnd > $start) { $conflict = true; break; }
            }
            if ($conflict) continue;
            $label = time_from_minutes($start);
            if (isset($seen[$label])) continue;
            $seen[$label] = true;
            $slots[] = ['start' => $label, 'end' => time_from_minutes($end), 'startMinutes' => $start];
        }
    }
    usort($slots, static fn($a, $b) => $a['startMinutes'] <=> $b['startMinutes']);
    return array_map(static fn($s) => ['start' => $s['start'], 'end' => $s['end']], $slots);
}

/**
 * Compute bookable start times for one doctor, service and date.
 * $context may contain preloaded maps to avoid N+1 queries.
 */
function compute_doctor_slots(PDO $pdo, array $config, int $doctorId, array $service, string $mode, string $date, ?int $nowTs = null, ?array $context = null): array {
    $nowTs = $nowTs ?? time();
    $today = today_dubai($nowTs);
    if (empty($service['isActive'])) return [];
    if (!is_valid_date($date)) return [];
    $diff = diff_days($today, $date);
    if ($diff === null || $diff < 0 || $diff > (int)$config['booking']['window_days']) return [];

    $weekday = weekday_of($date);
    if ($context !== null) {
        $daySchedules = array_values(array_filter($context['schedules'][$doctorId] ?? [], static fn($s) => (int)$s['weekday'] === $weekday));
        $offRows = $context['time_off'][$doctorId] ?? [];
        $busyRows = $context['busy'][$doctorId . '|' . $date] ?? [];
    } else {
        $stmt = $pdo->prepare('SELECT weekday, start_time, end_time FROM schedules WHERE doctor_id = ? AND weekday = ?');
        $stmt->execute([$doctorId, $weekday]);
        $daySchedules = $stmt->fetchAll();
        $stmt = $pdo->prepare('SELECT start_date, end_date FROM time_off WHERE doctor_id = ?');
        $stmt->execute([$doctorId]);
        $offRows = $stmt->fetchAll();
        $stmt = $pdo->prepare("SELECT start_time, end_time FROM appointments WHERE doctor_id = ? AND date = ? AND status IN ('confirmed','completed')");
        $stmt->execute([$doctorId, $date]);
        $busyRows = $stmt->fetchAll();
    }

    if (!$daySchedules) return [];
    foreach ($offRows as $off) {
        if ($date >= $off['start_date'] && $date <= $off['end_date']) return [];
    }

    $duration = (int)$service['durationMin'];
    $step = max(5, (int)($config['booking']['slot_step_minutes'] ?? 15));
    $earliest = $date === $today ? minutes_now_dubai($nowTs) + (int)($config['booking']['lead_minutes'] ?? 0) : 0;
    return compute_slots_for_schedules($daySchedules, $busyRows, $duration, $step, $earliest);
}

function clinic_hours_key_for_weekday(int $weekday): string {
    $map = [0 => 'sunday', 1 => 'monday', 2 => 'tuesday', 3 => 'wednesday', 4 => 'thursday', 5 => 'friday', 6 => 'saturday'];
    return $map[$weekday] ?? 'monday';
}

/**
 * Clinic-level slots used when a service is booked without a doctor (no doctor
 * assigned to the service, or the patient chooses "no doctor"). Uses the public
 * opening hours from Admin → Clinic settings and blocks other unassigned bookings.
 */
function compute_clinic_slots(PDO $pdo, array $config, array $service, string $mode, string $date, ?int $nowTs = null, ?array $busyRows = null): array {
    $nowTs = $nowTs ?? time();
    $today = today_dubai($nowTs);
    if (empty($service['isActive'])) return [];
    if (!is_valid_date($date)) return [];
    $diff = diff_days($today, $date);
    if ($diff === null || $diff < 0 || $diff > (int)$config['booking']['window_days']) return [];

    $weekday = weekday_of($date);
    if ($weekday === null) return [];
    $hours = $config['clinic']['hours_detail'] ?? [];
    $key = clinic_hours_key_for_weekday($weekday);
    $dayHours = (is_array($hours) && isset($hours[$key]) && is_array($hours[$key])) ? $hours[$key] : null;
    if (!$dayHours || !empty($dayHours['closed']) || empty($dayHours['open']) || empty($dayHours['close'])) return [];

    if ($busyRows === null) {
        $placeholder = get_clinic_assignment_doctor($pdo);
        $stmt = $pdo->prepare("SELECT start_time, end_time FROM appointments WHERE doctor_id = ? AND date = ? AND status IN ('confirmed','completed')");
        $stmt->execute([(int)$placeholder['id'], $date]);
        $busyRows = $stmt->fetchAll();
    }

    $duration = (int)$service['durationMin'];
    $step = max(5, (int)($config['booking']['slot_step_minutes'] ?? 15));
    $earliest = $date === $today ? minutes_now_dubai($nowTs) + (int)($config['booking']['lead_minutes'] ?? 0) : 0;
    return compute_slots_for_schedules(
        [['start_time' => $dayHours['open'], 'end_time' => $dayHours['close']]],
        $busyRows,
        $duration,
        $step,
        $earliest
    );
}

function build_availability_context(PDO $pdo, array $doctorIds, string $from, string $to): array {
    $context = ['schedules' => [], 'time_off' => [], 'busy' => []];
    if (!$doctorIds) return $context;
    $in = implode(',', array_fill(0, count($doctorIds), '?'));
    $stmt = $pdo->prepare("SELECT doctor_id, weekday, start_time, end_time FROM schedules WHERE doctor_id IN ({$in})");
    $stmt->execute($doctorIds);
    foreach ($stmt->fetchAll() as $r) $context['schedules'][(int)$r['doctor_id']][] = $r;

    $stmt = $pdo->prepare("SELECT doctor_id, start_date, end_date FROM time_off WHERE doctor_id IN ({$in})");
    $stmt->execute($doctorIds);
    foreach ($stmt->fetchAll() as $r) $context['time_off'][(int)$r['doctor_id']][] = $r;

    $stmt = $pdo->prepare("SELECT doctor_id, date, start_time, end_time FROM appointments WHERE doctor_id IN ({$in}) AND date BETWEEN ? AND ? AND status IN ('confirmed','completed')");
    $stmt->execute(array_merge($doctorIds, [$from, $to]));
    foreach ($stmt->fetchAll() as $r) $context['busy'][(int)$r['doctor_id'] . '|' . $r['date']][] = $r;
    return $context;
}

function build_availability(PDO $pdo, array $config, array $params): array {
    $serviceSlug = (string)($params['service'] ?? '');
    $doctorSlug = (string)($params['doctor'] ?? 'first');
    $mode = (string)($params['mode'] ?? 'in_clinic');
    $days = max(1, min(31, (int)($params['days'] ?? $config['booking']['display_days'])));
    $fromDate = (string)($params['from'] ?? '');
    $nowTs = $params['now'] ?? time();

    if (!in_array($mode, ['in_clinic', 'telehealth'], true)) throw new AvailabilityError('INVALID_MODE', 'Please choose a valid visit type.');
    $service = get_service_by_slug($pdo, $serviceSlug);
    if (!$service) throw new AvailabilityError('SERVICE_NOT_FOUND', 'The selected service could not be found.', 404);

    $showDoctors = !empty($config['clinic']['show_doctors']);
    $eligible = list_eligible_doctors($pdo, $service['id'], $mode);
    $explicitClinic = in_array($doctorSlug, ['clinic', 'none', 'unassigned'], true);
    if (!$showDoctors && $doctorSlug !== '' && $doctorSlug !== 'first' && !$explicitClinic) {
        throw new AvailabilityError('DOCTOR_UNAVAILABLE', 'Please choose a service and time; the clinic will assign your doctor.', 400);
    }
    $selectedDoctor = null;
    $candidates = $eligible;
    $unassigned = false;
    if ($explicitClinic) {
        // Booking without a doctor: use clinic opening hours.
        $unassigned = true;
        $candidates = [];
    } elseif ($doctorSlug !== '' && $doctorSlug !== 'first') {
        foreach ($eligible as $d) if ($d['slug'] === $doctorSlug) $selectedDoctor = $d;
        if (!$selectedDoctor) throw new AvailabilityError('DOCTOR_UNAVAILABLE', 'That doctor is not available for this service and visit type. Please choose another doctor.', 400);
        $candidates = [$selectedDoctor];
    } elseif (!$eligible) {
        // No doctor is assigned to this service/mode yet: fall back to the clinic diary.
        $unassigned = true;
        $candidates = [];
    }

    $today = today_dubai($nowTs);
    $maxDate = add_days($today, (int)$config['booking']['window_days']);
    $from = is_valid_date($fromDate) ? $fromDate : $today;
    if ($from < $today) $from = $today;
    $to = add_days($from, $days - 1);
    $cappedTo = $to > $maxDate ? $maxDate : $to;

    $context = $unassigned ? ['schedules' => [], 'time_off' => [], 'busy' => []] : build_availability_context($pdo, array_map(static fn($d) => $d['id'], $candidates), $from, $cappedTo);
    $clinicBusy = [];
    if ($unassigned && $cappedTo >= $from) {
        $placeholder = get_clinic_assignment_doctor($pdo);
        $stmt = $pdo->prepare("SELECT date, start_time, end_time FROM appointments WHERE doctor_id = ? AND date BETWEEN ? AND ? AND status IN ('confirmed','completed')");
        $stmt->execute([(int)$placeholder['id'], $from, $cappedTo]);
        foreach ($stmt->fetchAll() as $r) $clinicBusy[$r['date']][] = $r;
    }

    $outDays = [];
    for ($i = 0; $i < $days; $i++) {
        $date = add_days($from, $i);
        $dt = cd_parse_date($date);
        $day = [
            'date' => $date, 'weekday' => weekday_name($date), 'weekdayShort' => $dt->format('D'),
            'dayNum' => (int)$dt->format('j'), 'month' => $dt->format('M'), 'label' => format_date_medium($date), 'slots' => [],
        ];
        if ($date <= $cappedTo && $date <= $maxDate) {
            if ($unassigned) {
                foreach (compute_clinic_slots($pdo, $config, $service, $mode, $date, $nowTs, $clinicBusy[$date] ?? []) as $slot) {
                    $day['slots'][] = [
                        'start' => $slot['start'], 'end' => $slot['end'],
                        'doctorId' => 0, 'doctorSlug' => CD_CLINIC_DOCTOR_SLUG, 'doctorName' => CD_CLINIC_DOCTOR_NAME,
                    ];
                }
            } elseif ($selectedDoctor) {
                foreach (compute_doctor_slots($pdo, $config, $selectedDoctor['id'], $service, $mode, $date, $nowTs, $context) as $slot) {
                    $day['slots'][] = ['start' => $slot['start'], 'end' => $slot['end'], 'doctorId' => $selectedDoctor['id'], 'doctorSlug' => $selectedDoctor['slug'], 'doctorName' => $selectedDoctor['name']];
                }
            } else {
                $byStart = [];
                foreach ($candidates as $doctor) {
                    foreach (compute_doctor_slots($pdo, $config, $doctor['id'], $service, $mode, $date, $nowTs, $context) as $slot) {
                        if (!isset($byStart[$slot['start']])) {
                            // When doctors are hidden publicly, never expose doctor ids or names in slots.
                            $byStart[$slot['start']] = [
                                'start' => $slot['start'], 'end' => $slot['end'],
                                'doctorId' => $showDoctors ? (int)$doctor['id'] : 0,
                                'doctorSlug' => $showDoctors ? $doctor['slug'] : '',
                                'doctorName' => $showDoctors ? $doctor['name'] : 'Assigned by clinic',
                            ];
                        }
                    }
                }
                $slots = array_values($byStart);
                usort($slots, static fn($a, $b) => minutes_from_time($a['start']) <=> minutes_from_time($b['start']));
                $day['slots'] = $slots;
            }
        }
        $outDays[] = $day;
    }

    return [
        'service' => ['id' => $service['id'], 'slug' => $service['slug'], 'title' => $service['title'], 'durationMin' => $service['durationMin']],
        'mode' => $mode,
        'doctor' => ($selectedDoctor && $showDoctors) ? ['id' => $selectedDoctor['id'], 'slug' => $selectedDoctor['slug'], 'name' => $selectedDoctor['name'], 'img' => $selectedDoctor['img']] : null,
        'clinicFallback' => $unassigned,
        'doctorsHidden' => !$showDoctors,
        'timezone' => 'Asia/Dubai',
        'leadMinutes' => (int)$config['booking']['lead_minutes'],
        'from' => $from,
        'to' => $cappedTo,
        'days' => $outDays,
    ];
}
