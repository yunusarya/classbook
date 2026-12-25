<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Pencarian JSON untuk pemilih (taruna dan dosen) pada form booking admin. */
class Lookup extends Admin_Controller
{
    private function q(): string
    {
        return mb_substr((string) $this->input->get('q', true), 0, 60);
    }

    private function json(array $items)
    {
        $this->output->set_content_type('application/json', 'utf-8')->set_output(json_encode(['items' => $items], JSON_UNESCAPED_UNICODE));
    }

    public function taruna()
    {
        $this->throttle(240);
        $items = array();
        foreach ((new TarunaModel())->lookup($this->q(), 10) as $t) {
            $items[] = array(
                'id' => (int) $t['id'], 'name' => $t['name'],
                'label' => $t['name'] . ' (' . $t['nim'] . ') · ' . ($t['program_name'] ?: '-') . ' Sem. ' . (int) $t['semester'] . ($t['class_group'] ? ' ' . $t['class_group'] : '') . ($t['is_active'] ? '' : ' · nonaktif'),
            );
        }
        $this->json($items);
    }

    public function lecturers()
    {
        $this->throttle(240);
        $found = (new LecturerModel())->search($this->q(), 10);
        $date = (string) $this->input->get('date', true);
        $start = substr((string) $this->input->get('start', true), 0, 5);
        $end = substr((string) $this->input->get('end', true), 0, 5);
        $busy = array();
        if (valid_date($date) && preg_match('/^\d{2}:\d{2}$/', $start) && preg_match('/^\d{2}:\d{2}$/', $end)) {
            $busy = (new MeetingModel())->busy($found, $date, $start, $end, (int) $this->input->get('except'));
        }
        $items = array();
        foreach ($found as $l) {
            $why = $busy[(int) $l['id']] ?? '';
            $items[] = array('id' => (int) $l['id'], 'name' => $l['name'], 'label' => $l['name'] . ($why !== '' ? ' — ' . $why : ''), 'busy' => $why !== '');
        }
        $this->json($items);
    }
}
