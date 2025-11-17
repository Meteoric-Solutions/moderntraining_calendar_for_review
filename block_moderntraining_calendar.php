<?php
defined('MOODLE_INTERNAL') || die();

class block_moderntraining_calendar extends block_base {
    public function init() {
        $this->title = get_string('pluginname', 'block_moderntraining_calendar');
    }

    public function get_content() {
        global $PAGE, $OUTPUT;

        if ($this->content !== null) {
            return $this->content;
        }

        $this->content = new stdClass();


        // Pass config as a global variable first
        $PAGE->requires->js_init_code('
            window.modernTrainingConfig = {
                ajaxurl: "' . new moodle_url('/blocks/moderntraining_calendar/ajax.php') . '",
                sesskey: "' . sesskey() . '"
            };
            ');

        // Include the JS file after the config
        $PAGE->requires->js('/blocks/moderntraining_calendar/javascript/calendar.js', true);


        $PAGE->requires->css('/blocks/moderntraining_calendar/styles.css');

        $data = new stdClass();
        $data->id = 'block_moderntraining_calendar_' . $this->instance->id;
        $data->title = format_string($this->title);

        $this->content->text = $OUTPUT->render_from_template('block_moderntraining_calendar/block_moderntraining_calendar', $data);
        $this->content->footer = '';

        return $this->content;
    }
}
