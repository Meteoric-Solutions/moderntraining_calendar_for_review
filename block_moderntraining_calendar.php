<?php
defined('MOODLE_INTERNAL') || die();
/**
 * Check if Google Calendar sync plugin is available and user is authorized
 * 
 * This function checks:
 * 1. If local_googlecalendar plugin is installed and enabled
 * 2. If the user is authenticated via OAuth2 (required for Google Calendar sync)
 * 3. If the user has authorized Google Calendar access
 * 
 * @param int|null $userid User ID to check (defaults to current user)
 * @return array Returns array with status flags
 */
function block_moderntraining_calendar_check_google_calendar_status($userid = null) {
    global $USER, $DB, $CFG;
    
    $result = [
        'plugin_available' => false,
        'is_authorized' => false,
        'authorize_url' => null
    ];
    
    // 1. Check if plugin is installed and enabled
    $pluginpath = $CFG->dirroot . '/local/googlecalendar/version.php';
    if (!file_exists($pluginpath) || !get_config('local_googlecalendar', 'enabled')) {
        return $result;
    }
    
    // Use current user if not specified
    if ($userid === null) {
        $user = $USER;
    } else {
        $user = $DB->get_record('user', ['id' => $userid], 'id, auth');
    }

    if (!$user) {
        return $result;
    }

    // 2. ONLY show for users signed in with Google (oauth2)
    // Functional check: logic only works if user has a linked Google account
    if ($user->auth !== 'oauth2') {
        return $result; 
    }
    
    $result['plugin_available'] = true;
    
    // 3. Check for OAuth2 linked login to verify they have a Google link
    $linkedlogin = $DB->get_record('auth_oauth2_linked_login', ['userid' => $user->id]);
    if (!$linkedlogin) {
        // User is oauth2 but maybe not for Google or link is missing
        $result['authorize_url'] = new moodle_url('/local/googlecalendar/authorize.php');
        return $result;
    }
    
    // 4. Check if user has refresh token for calendar sync
    $token = $DB->get_record_sql(
        "SELECT * FROM {oauth2_refresh_token} 
         WHERE userid = ? AND issuerid = ? 
         ORDER BY timemodified DESC 
         LIMIT 1",
        [$user->id, $linkedlogin->issuerid]
    );
    
    if (!empty($token) && !empty($token->token)) {
        $result['is_authorized'] = true;
    } else {
        $result['authorize_url'] = new moodle_url('/local/googlecalendar/authorize.php');
    }
    
    return $result;
}

class block_moderntraining_calendar extends block_base {
    public function init() {
        $this->title = get_string('pluginname', 'block_moderntraining_calendar');
    }

    public function get_content() {
        global $PAGE, $OUTPUT, $USER;

        if ($this->content !== null) {
            return $this->content;
        }

        $this->content = new stdClass();

        $module_name = 'block_moderntraining_calendar/calendar';

        // Define the configuration object to pass to the JavaScript 'init' function.
        $config = [
            // Use the string casting method (->out(false)) to get the actual URL string
            'ajaxurl' => (new moodle_url('/blocks/moderntraining_calendar/ajax.php'))->out(false),
            'sesskey' => sesskey(),
        ];

        // Require the AMD module and call its exported 'init' function, passing the config.
        $PAGE->requires->js_call_amd(
            $module_name, // block_moderntraining_calendar/calendar
            'init',      // The name of the function exported by the module
            [
                (object) $config
            ]
        );

        $PAGE->requires->css('/blocks/moderntraining_calendar/css/styles.css');
        
        // Check Google Calendar sync status
        $googlecalstatus = block_moderntraining_calendar_check_google_calendar_status($USER->id);
        
        $data = new stdClass();
        $data->id = 'block_moderntraining_calendar_' . $this->instance->id;
        $data->title = format_string($this->title);
        
        // Google Calendar sync data
        $data->show_google_calendar = $googlecalstatus['plugin_available'];
        $data->google_calendar_authorized = $googlecalstatus['is_authorized'];
        if ($googlecalstatus['authorize_url']) {
            $data->google_calendar_authorize_url = $googlecalstatus['authorize_url']->out(false);
        } else {
            $data->google_calendar_authorize_url = '';
        }

        $this->content->text = $OUTPUT->render_from_template('block_moderntraining_calendar/block_moderntraining_calendar', $data);
        $this->content->footer = '';

        return $this->content;
    }
}
