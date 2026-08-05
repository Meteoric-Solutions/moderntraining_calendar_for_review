<?php
// File: blocks/moderntraining_calendar/ajax.php
require_once(__DIR__ . '/../../config.php');
require_login();

global $DB, $USER, $CFG;

$context = context_system::instance();
// optional capability check:
// require_capability('block/moderntraining_calendar:managetrainings', $context);

$userid = $USER->id;
$trainingid = optional_param('trainingid', 0, PARAM_INT);

// --- Handle Single Event Detail Request ---
if ($trainingid > 0) {
    // This query fetches detailed data for a single training event
    $sql_detail = "
        SELECT 
            tt.id, tt.name, tt.start_time, tt.end_time, ba.completed, tt.room AS roomid, 
            r.room_name, r.address
        FROM {tms_trainings} tt
        JOIN {booking_options} bo ON tt.optionid = bo.id
        JOIN {booking_answers} ba ON bo.id = ba.optionid
        LEFT JOIN {rooms} r ON tt.room = r.id
        WHERE tt.id = :trainingid AND ba.userid = :userid
    ";

    $detail_record = $DB->get_record_sql($sql_detail, ['trainingid' => $trainingid, 'userid' => $userid]);

    if ($detail_record) {
        $status = 'N/A';
        if ($detail_record->start_time > time()) {
            $status = 'Upcoming';
        } else {
            $status = (empty($detail_record->completed) || $detail_record->completed != 1) ? 'Absent' : 'Attended';
        }

        $response = new stdClass();
        $response->title = format_string($detail_record->name);
        $response->time = userdate($detail_record->start_time, get_string('strftimetime')). ' - ' . userdate($detail_record->end_time, get_string('strftimetime'));
        $response->date = userdate($detail_record->start_time, get_string('strftimedate'));
        $response->status = $status;
        $response->location = !empty($detail_record->room_name) ? $detail_record->room_name : 'No Room Assigned';
        $response->address = $detail_record->address ?? '';
        $response->courseurl = new moodle_url('/local/tms/view.php', ['id' => $trainingid]); // Assuming a TMS view page

        // This is the data used to render the new modal content
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($response);
        exit;
    } else {
        header('HTTP/1.0 404 Not Found');
        echo json_encode(['error' => 'Event not found or unauthorized.']);
        exit;
    }
}

// --- Handle Full Calendar Event Feed Request (Existing Logic) ---
$currenttime = time();
$currentyear = (int) date('Y');
// Portable year filter (MySQL + PostgreSQL): compare unix timestamps, not MySQL date functions.
$yearstart = make_timestamp($currentyear, 1, 1, 0, 0, 0);
$yearend = make_timestamp($currentyear + 1, 1, 1, 0, 0, 0) - 1;

$sql_feed = "
    SELECT tt.id, tt.name, tt.start_time, ba.completed
    FROM {booking_answers} ba
    JOIN {booking_options} bo ON ba.optionid = bo.id
    JOIN {tms_trainings} tt ON bo.id = tt.optionid
    WHERE ba.userid = :userid
      AND tt.start_time >= :yearstart
      AND tt.start_time <= :yearend
";

$params = [
    'userid' => $userid,
    'yearstart' => $yearstart,
    'yearend' => $yearend,
];

$records = $DB->get_records_sql($sql_feed, $params);
$events = [];
foreach ($records as $r) {
    $date = date('Y-m-d', $r->start_time);
    $time = date('H:i', $r->start_time);

    // Determine color based on status
    if ($r->start_time > $currenttime) {
        $status = 'upcoming';
        $color = '#007bff'; // Blue for Scheduled
    } else {
        if (!empty($r->completed) && $r->completed == 1) {
            $status = 'attended';
            $color = '#28a745'; // Green for Attended
        } else {
            $status = 'absent';
            $color = '#dc3545'; // Red for Absent
        }
    }

    $ev = new stdClass();
    $ev->id = $r->id; // Important: FullCalendar needs an ID for unique events
    $ev->title = format_string($r->name);
    if (!empty($time) && $time !== '00:00') {
        $ev->start = $date . 'T' . $time;
    } else {
        $ev->start = $date;
    }
    $ev->allDay = false;
    $ev->backgroundColor = $color; // Apply color
    $ev->extendedProps = [
        'status' => $status,
        'time' => $time,
        'trainingid' => $r->id // Pass the training ID for the modal fetch
    ];

    $events[] = $ev;
}

header('Content-Type: application/json; charset=utf-8');
echo json_encode(array_values($events));
exit;