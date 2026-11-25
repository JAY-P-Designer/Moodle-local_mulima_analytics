<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Attendance list report export.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
\local_mulima_analytics\local\access::require_export('attendance');
$PAGE->set_context(context_system::instance());
require_sesskey();


$epoch   = required_param('epoch', PARAM_ALPHA);
$format  = required_param('format', PARAM_ALPHA);
\local_mulima_analytics\local\audit::export('attendance', 'presenca_export.php');
$preview = optional_param('preview', false, PARAM_BOOL);
$scope   = required_param('scope', PARAM_ALPHA);
$catid  = optional_param('cat', 0, PARAM_INT);
$courseid = optional_param('course', 0, PARAM_INT);
$groupid  = optional_param('group', 0, PARAM_INT);
$splitclasses = optional_param('splitclasses', true, PARAM_BOOL);

// Load plugin config.
$cfginst = \local_mulima_analytics\local\attendance_config::get('institution_name') ?: 'INSTITUTO SUPERIOR DE TRANSPORTES E COMUNICACOES';
$cfgthresholdpct = (int)(\local_mulima_analytics\local\attendance_config::get('exam_threshold_pct') ?: 50);
$cfgshowcode = (int)(\local_mulima_analytics\local\attendance_config::get('show_code') ?? 1);
$cfgshownota = (int)(\local_mulima_analytics\local\attendance_config::get('show_nota') ?? 1);
$cfgshowsign = (int)(\local_mulima_analytics\local\attendance_config::get('show_signature') ?? 1);
$cfgshowemail = (int)(\local_mulima_analytics\local\attendance_config::get('show_email') ?? 0);
$cfgshowobs = (int)(\local_mulima_analytics\local\attendance_config::get('show_obs') ?? 1);
$cfgshowdiscipline = (int)(\local_mulima_analytics\local\attendance_config::get('show_discipline') ?? 1);
$cfgshowperiod = (int)(\local_mulima_analytics\local\attendance_config::get('show_period') ?? 1);
$cfgshowteacher = (int)(\local_mulima_analytics\local\attendance_config::get('show_teacher') ?? 1);
$cfgshowcount = (int)(\local_mulima_analytics\local\attendance_config::get('show_count') ?? 1);
$cfgshowgroup = (int)(\local_mulima_analytics\local\attendance_config::get('show_group') ?? 1);
$cfgshowdate = (int)(\local_mulima_analytics\local\attendance_config::get('show_date') ?? 1);
$cfgincludefr = (int)(\local_mulima_analytics\local\attendance_config::get('include_fr') ?? 0);
$cfgperiodo = \local_mulima_analytics\local\attendance_config::get('periodo_lectivo') ?: '';
$cfgperíodo = get_config('local_listas_exame', 'período_lectivo') ?: '';
$exampointstext = (string)\local_mulima_analytics\local\attendance_config::exam_maximum();
$cfgfooternote = \local_mulima_analytics\local\attendance_config::get('footer_note') ?: '';

// Load uploaded logo for PDF.
$legacylogo = $CFG->dirroot . '/local/listas_exame/pix/logo.png';
$logopdfpath = file_exists($legacylogo) ? $legacylogo : '';
if ($format === 'pdf') {
    $fs = get_file_storage();
    $logofiles = $fs->get_area_files(context_system::instance()->id, 'local_mulima_analytics', 'logo_pdf', 0, 'id', false);
    if (empty($logofiles)) {
        $logofiles = $fs->get_area_files(context_system::instance()->id, 'local_listas_exame', 'logo_pdf', 0, 'id', false);
    }
    if (!empty($logofiles)) {
        $logofile = reset($logofiles);
        // Moodle removes this private temporary copy when the request finishes.
        $tmplogo = make_request_directory() . '/logo';
        $logofile->copy_content_to($tmplogo);
        $logopdfpath = $tmplogo;
    }
}

$epochlabels = [
    'normal' => get_string('exame_normal', 'local_mulima_analytics'),
    'recorrencia' => get_string('exame_recorrencia', 'local_mulima_analytics'),
    'especial' => get_string('exame_especial', 'local_mulima_analytics'),
];
$epochlabel = $epochlabels[$epoch] ?? get_string('exame', 'local_mulima_analytics');

$teacherrid = (int)($DB->get_field('role', 'id', ['shortname' => 'editingteacher']) ?: 3);


// Group name.
$groupname = '';
if ($groupid > 0) {
    $grp = $DB->get_record('groups', ['id' => $groupid], 'name');
    if ($grp) {
        $groupname = $grp->name;
    }
}

// Get courses.
$courses = [];
if (($scope === 'course' || $scope === 'group') && $courseid > 0) {
    $co = $DB->get_record('course', ['id' => $courseid, 'visible' => 1], 'id,fullname,shortname,category');
    if ($co) {
        $courses = [$co];
    }
} else if ($scope === 'category' && $catid > 0) {
    $expanded = [$catid];
    $subs = optional_param('descendants', false, PARAM_BOOL)
        ? $DB->get_fieldset_select('course_categories', 'id', "path LIKE :p", ['p' => '%/' . $catid . '/%']) : [];
    $expanded = array_unique(array_map('intval', array_merge($expanded, $subs)));
    [$insql, $inparams] = $DB->get_in_or_equal($expanded, SQL_PARAMS_NAMED, 'ec');
    $courses = $DB->get_records_select(
        'course',
        "category $insql AND id <> :s AND visible = 1",
        array_merge($inparams, ['s' => SITEID]),
        'fullname',
        'id,fullname,shortname,category'
    );
}

if (empty($courses)) {
    redirect(new moodle_url('/local/mulima_analytics/presenca.php'), get_string('no_courses_scope', 'local_mulima_analytics'));
}

// Build the lists with grouped queries for every selected course.
$alldata = \local_mulima_analytics\local\attendance_lists::build(
    array_values($courses),
    $scope,
    $groupid,
    $groupname,
    $epoch,
    (bool)$splitclasses,
    (bool)$cfgshowteacher,
    $teacherrid
);

if (empty($alldata)) {
    redirect(new moodle_url('/local/mulima_analytics/presenca.php'), get_string('no_students_found', 'local_mulima_analytics'));
}

// ═══════════════════════════════════════
// EXCEL
// ═══════════════════════════════════════
if ($format === 'excel') {
    require_once($CFG->libdir . '/excellib.class.php');

    $fname = get_string('attendance_filename', 'local_mulima_analytics') . '_' . preg_replace('/[^a-zA-Z0-9]/', '_', $epochlabel);
    if ($scope === 'category' && $catid > 0) {
        $catrec = $DB->get_record('course_categories', ['id' => $catid], 'name');
        if ($catrec) {
            $fname .= '_' . preg_replace('/[^a-zA-Z0-9]/', '_', $catrec->name);
        }
    } else if (count($alldata) === 1) {
        $fname .= '_' . preg_replace('/[^a-zA-Z0-9]/', '_', $alldata[0]['course']->shortname);
    }
    if ($groupname) {
        $fname .= '_' . preg_replace('/[^a-zA-Z0-9]/', '_', $groupname);
    }
    $fname .= '_' . date('Ymd');

    $workbook = new MoodleExcelWorkbook($fname);

    $ft = $workbook->add_format(['bold' => 1, 'size' => 13, 'align' => 'left', 'color' => '#0a1628']);
    $fe = $workbook->add_format(['bold' => 1, 'size' => 11, 'align' => 'center', 'color' => '#1e3d6f', 'bottom' => 2, 'bottom_color' => '#1e3d6f']);
    $fvl = $workbook->add_format(['size' => 10, 'color' => '#0f172a', 'align' => 'left']);
    $fh = $workbook->add_format(['bold' => 1, 'size' => 9, 'bg_color' => '#ffffff', 'color' => '#0a1628', 'border' => 1, 'align' => 'center', 'v_align' => 'center']);
    $fcd = $workbook->add_format(['size' => 10, 'border' => 1, 'align' => 'center', 'bold' => 1, 'color' => '#1e3d6f', 'v_align' => 'center']);
    $fnm = $workbook->add_format(['size' => 10, 'border' => 1, 'v_align' => 'center']);
    $fnt = $workbook->add_format(['size' => 10, 'border' => 1, 'align' => 'center', 'bg_color' => '#ffffff', 'v_align' => 'center']);
    $fsg = $workbook->add_format(['size' => 10, 'border' => 1, 'bg_color' => '#ffffff', 'v_align' => 'center']);
    $fpoints = $workbook->add_format(['bold' => 1, 'size' => 10, 'color' => '#b91c1c', 'align' => 'right']);
    $fsm = $workbook->add_format(['size' => 9, 'color' => '#475569']);
    $fline = $workbook->add_format(['bottom' => 1, 'bottom_color' => '#334155']);

    foreach ($alldata as $d) {
        $co = $d['course'];
        $gname = $d['group'] ?? '';
        $stag = $co->shortname ?: $co->fullname;
        if ($gname) {
            $stag .= ' ' . $gname;
        }
        $sname = mb_substr(preg_replace('/[^a-zA-Z0-9_ -]/', '_', $stag), 0, 31);
        // Ensure unique sheet name.
        if (!isset($usedsheets)) {
            $usedsheets = [];
        }
        $base = $sname;
        $idx = 2;
        while (in_array($sname, $usedsheets)) {
            $sname = mb_substr($base, 0, 28) . '_' . $idx;
            $idx++;
        }
        $usedsheets[] = $sname;
        $sh = $workbook->add_worksheet($sname);

        $columns = [['key' => 'number', 'label' => get_string('lp_numero', 'local_mulima_analytics'), 'width' => 6, 'format' => $fnt]];
        if ($cfgshowcode) {
            $columns[] = ['key' => 'code', 'label' => core_text::strtoupper(get_string('attendance_student_id', 'local_mulima_analytics')), 'width' => 18, 'format' => $fcd];
        }
        $columns[] = ['key' => 'name', 'label' => core_text::strtoupper(get_string('attendance_student_name', 'local_mulima_analytics')), 'width' => 42, 'format' => $fnm];
        if ($cfgshowemail) {
            $columns[] = ['key' => 'email', 'label' => core_text::strtoupper(get_string('email', 'local_mulima_analytics')), 'width' => 32, 'format' => $fnm];
        }
        if ($cfgshowsign) {
            $columns[] = ['key' => 'signature', 'label' => core_text::strtoupper(get_string('cfg_assinatura', 'local_mulima_analytics')), 'width' => 30, 'format' => $fsg];
        }
        if ($cfgshownota) {
            $columns[] = ['key' => 'grade', 'label' => core_text::strtoupper(get_string('nota', 'local_mulima_analytics')), 'width' => 12, 'format' => $fnt];
        }
        if ($cfgshowobs) {
            $columns[] = ['key' => 'notes', 'label' => core_text::strtoupper(get_string('cfg_observacoes', 'local_mulima_analytics')), 'width' => 24, 'format' => $fsg];
        }
        $lastcol = count($columns) - 1;
        foreach ($columns as $index => $column) {
            $sh->set_column($index, $index, $column['width']);
        }

        $r = 0;

        // Institution name.
        $sh->set_row($r, 22);
        $sh->write_string($r, 0, $cfginst, $ft);
        if ($lastcol > 0) {
            $sh->merge_cells($r, 0, $r, $lastcol);
        }
        $r += 2;

        // Info - same format as PDF.
        $gname = $d['group'] ?? '';
        $catroot = $d['ano'] ?? '';
        $periodocfgxl = !empty($cfgperiodo) ? $cfgperiodo : '';
        if ($catroot && $periodocfgxl) {
            $periodoxl = $catroot . ' > ' . $periodocfgxl;
        } else if ($catroot) {
            $periodoxl = $catroot;
        } else {
            $periodoxl = $periodocfgxl;
        }
        if ($cfgshowperiod && $periodoxl !== '') {
            $sh->write_string($r, 0, $periodoxl, $fvl);
            $sh->merge_cells($r, 0, $r, $lastcol);
            $r++;
        }
        $sh->set_row($r, 18);
        $sh->write_string($r, 0, get_string('attendance_exam_sheet', 'local_mulima_analytics'), $fe);
        $sh->merge_cells($r, 0, $r, $lastcol);
        $r += 2;

        $flbx = $workbook->add_format(['bold' => 1, 'size' => 9, 'color' => '#64748b']);

        $info = [];
        $inforight = [];
        if ($cfgshowgroup && $gname) {
            $info[] = [get_string('lp_turma', 'local_mulima_analytics') . ':', $gname];
        }
        if ($cfgshowdiscipline) {
            $info[] = [get_string('lp_disciplina', 'local_mulima_analytics') . ':', $co->fullname];
        }
        $info[] = [get_string('exame', 'local_mulima_analytics') . ':', $epochlabel];
        if ($cfgshowteacher) {
            $info[] = [
                get_string('lp_docente', 'local_mulima_analytics') . ':',
                ($d['teachers'] ? implode(
                    ', ',
                    $d['teachers'],
                ) : get_string('attendance_no_assigned_teacher', 'local_mulima_analytics')),
            ];
        }
        if ($cfgshowcount) {
            $inforight[] = [get_string('lp_inscritos', 'local_mulima_analytics') . ':', get_string('lp_inscritos_n', 'local_mulima_analytics', count($d['students']))];
        }
        if ($cfgshowdate) {
            $inforight[] = [get_string('attendance_date', 'local_mulima_analytics') . ':', null];
            $inforight[] = [get_string('attendance_time', 'local_mulima_analytics') . ':', null];
        }
        if ($lastcol >= 3) {
            $rightcol = intdiv($lastcol + 1, 2);
            for ($i = 0; $i < max(count($info), count($inforight)); $i++, $r++) {
                foreach ([[$info, 0, $rightcol - 1], [$inforight, $rightcol, $lastcol]] as [$fields, $start, $end]) {
                    if (!isset($fields[$i])) {
                        continue;
                    }
                    [$label, $value] = $fields[$i];
                    $sh->write_string($r, $start, $label, $flbx);
                    if ($end > $start + 1) {
                        $sh->merge_cells($r, $start + 1, $r, $end);
                    }
                    $sh->write_string($r, $start + 1, $value ?? '', $value === null ? $fline : $fvl);
                }
            }
        } else {
            foreach (array_merge($info, $inforight) as [$label, $value]) {
                if ($lastcol === 0) {
                    $sh->write_string($r, 0, $label . ' ' . $value, $fvl);
                } else {
                    $sh->write_string($r, 0, $label, $flbx);
                    if ($lastcol > 1) {
                        $sh->merge_cells($r, 1, $r, $lastcol);
                    }
                    $sh->write_string($r, 1, $value ?? '', $value === null ? $fline : $fvl);
                }
                $r++;
            }
        }

        $r += 2;

        // Table header.
        foreach ($columns as $index => $column) {
            $sh->write_string($r, $index, $column['label'], $fh);
        }
        $sh->set_row($r, 20);
        $r++;

        // Students.
        $n = 0;
        foreach ($d['students'] as $st) {
            $code = !empty($st->idnumber) ? $st->idnumber : $st->username;
            $isfr = ($cfgincludefr && isset($d['fr'][(int)$st->id]));
            $values = ['number' => (string)++$n, 'code' => $code, 'name' => $st->firstname . ' ' . $st->lastname,
                'email' => $st->email, 'grade' => $isfr ? get_string('fraud', 'local_mulima_analytics') : '', 'signature' => '', 'notes' => ''];
            foreach ($columns as $index => $column) {
                $sh->write_string($r, $index, $values[$column['key']], $column['format']);
            }
            $sh->set_row($r, 20);
            $r++;
        }

        $r++;
        $sh->write_string($r, 0, get_string('attendance_exam_points', 'local_mulima_analytics') . ': ' . $exampointstext, $fpoints);
        $sh->merge_cells($r, 0, $r, $lastcol);
        $r++;
        if ($cfgshowsign) {
            $sh->write_string($r, 0, get_string('attendance_supervised_by', 'local_mulima_analytics') . ':', $fsm);
            $sh->merge_cells($r, 0, $r, $lastcol);
            $r++;
            for ($line = 0; $line < 2; $line++) {
                $sh->set_row($r, 24);
                $sh->write_string($r, 0, '____________________________________', $fsm);
                $sh->merge_cells($r, 0, $r, $lastcol);
                $r++;
            }
        }
        if ($cfgfooternote !== '') {
            $sh->write_string($r++, 0, $cfgfooternote, $fsm);
            if ($lastcol > 0) {
                $sh->merge_cells($r - 1, 0, $r - 1, $lastcol);
            }
        }
    }

    $workbook->close();
    exit;
}

// ═══════════════════════════════════════
// PDF
// ═══════════════════════════════════════
if ($format === 'pdf') {
    require_once($CFG->libdir . '/pdflib.php');

    $pdf = new pdf('P', 'mm', 'A4', true, 'UTF-8');
    $pdf->SetCreator('ISUTC');
    $pdf->SetAuthor('ISUTC');
    $pdf->SetTitle(get_string('attendance_list', 'local_mulima_analytics') . ' - ' . $epochlabel);
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);
    $pdf->SetMargins(15, 15, 15);
    $pdf->SetAutoPageBreak(true, 20);

    // Dynamic columns (relative widths are normalised to the 180 mm content area).
    $pdfcols = [['key' => 'number', 'label' => get_string('lp_numero', 'local_mulima_analytics'), 'weight' => 11, 'align' => 'C']];
    if ($cfgshowcode) {
        $pdfcols[] = ['key' => 'code', 'label' => core_text::strtoupper(get_string('attendance_student_id', 'local_mulima_analytics')), 'weight' => 21, 'align' => 'C'];
    }
    $pdfcols[] = ['key' => 'name', 'label' => core_text::strtoupper(get_string('attendance_student_name', 'local_mulima_analytics')), 'weight' => 100, 'align' => 'L'];
    if ($cfgshowemail) {
        $pdfcols[] = ['key' => 'email', 'label' => core_text::strtoupper(get_string('email', 'local_mulima_analytics')), 'weight' => 42, 'align' => 'L'];
    }
    if ($cfgshowsign) {
        $pdfcols[] = ['key' => 'signature', 'label' => core_text::strtoupper(get_string('cfg_assinatura', 'local_mulima_analytics')), 'weight' => 40, 'align' => 'C'];
    }
    if ($cfgshownota) {
        $pdfcols[] = ['key' => 'grade', 'label' => core_text::strtoupper(get_string('nota', 'local_mulima_analytics')), 'weight' => 20, 'align' => 'C'];
    }
    if ($cfgshowobs) {
        $pdfcols[] = ['key' => 'notes', 'label' => core_text::strtoupper(get_string('cfg_observacoes', 'local_mulima_analytics')), 'weight' => 34, 'align' => 'L'];
    }
    $totalweight = array_sum(array_column($pdfcols, 'weight'));
    foreach ($pdfcols as &$pdfcol) {
        $pdfcol['width'] = 180 * $pdfcol['weight'] / $totalweight;
    }
    unset($pdfcol);

    foreach ($alldata as $d) {
        $co = $d['course'];
        $pdf->AddPage();

        // ── Header: logo + institution on same line ──
        $y0 = $pdf->GetY();
        if ($logopdfpath && file_exists($logopdfpath)) {
            $pdf->Image($logopdfpath, 15, $y0, 22);
        }
        $haslogo = $logopdfpath && file_exists($logopdfpath);
        $pdf->SetXY($haslogo ? 42 : 15, $y0 + 1);
        $pdf->SetFont('helvetica', 'BI', 10);
        $pdf->SetTextColor(10, 22, 40);
        $pdf->MultiCell($haslogo ? 153 : 180, 6, $cfginst, 0, 'L');
        $pdf->SetY(max($y0 + ($haslogo ? 14 : 9), $pdf->GetY() + 1));
        $pdf->SetDrawColor(30, 61, 111);
        $pdf->Cell(180, 1, '', 'B', 1);
        $pdf->Ln(2);

        // ── Info fields in two columns ──
        $gname = $d['group'] ?? '';
        $catroot = $d['ano'] ?? '';
        $periodocfg = !empty($cfgperiodo) ? $cfgperiodo : '';
        if ($catroot && $periodocfg) {
            $periodotext = $catroot . ' > ' . $periodocfg;
        } else if ($catroot) {
            $periodotext = $catroot;
        } else {
            $periodotext = $periodocfg;
        }

        if ($cfgshowperiod && $periodotext !== '') {
            $pdf->SetFont('helvetica', 'I', 9);
            $pdf->MultiCell(180, 5, $periodotext, 0, 'L');
        }
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->SetTextColor(30, 61, 111);
        $pdf->Cell(180, 7, get_string('attendance_exam_sheet', 'local_mulima_analytics'), 0, 1, 'C');
        $pdf->Ln(2);

        $pdfinfo = [];
        $pdfinforight = [];
        if ($cfgshowgroup && $gname) {
            $pdfinfo[] = [get_string('lp_turma', 'local_mulima_analytics'), $gname];
        }
        if ($cfgshowdiscipline) {
            $pdfinfo[] = [get_string('lp_disciplina', 'local_mulima_analytics'), $co->fullname];
        }
        $pdfinfo[] = [get_string('exame', 'local_mulima_analytics'), $epochlabel];
        if ($cfgshowteacher) {
            $pdfinfo[] = [
                get_string('lp_docente', 'local_mulima_analytics'),
                ($d['teachers'] ? implode(
                    ', ',
                    $d['teachers'],
                ) : get_string('attendance_no_assigned_teacher', 'local_mulima_analytics')),
            ];
        }
        if ($cfgshowcount) {
            $pdfinforight[] = [get_string('lp_inscritos', 'local_mulima_analytics'), get_string('lp_inscritos_n', 'local_mulima_analytics', count($d['students']))];
        }
        if ($cfgshowdate) {
            $pdfinforight[] = [get_string('attendance_date', 'local_mulima_analytics'), '____/____/________'];
            $pdfinforight[] = [get_string('attendance_time', 'local_mulima_analytics'), '____:____'];
        }
        for ($i = 0; $i < max(count($pdfinfo), count($pdfinforight)); $i++) {
            $top = $pdf->GetY();
            $bottom = $top + 6;
            foreach ([[$pdfinfo, 15, 112, 32], [$pdfinforight, 127, 68, 23]] as [$fields, $x, $width, $labelwidth]) {
                if (!isset($fields[$i])) {
                    continue;
                }
                [$label, $value] = $fields[$i];
                $pdf->SetXY($x, $top);
                $pdf->SetFont('helvetica', 'B', 8);
                $pdf->SetTextColor(100, 116, 139);
                $pdf->Cell($labelwidth, 6, $label);
                $pdf->SetFont('helvetica', '', 9);
                $pdf->SetTextColor(10, 22, 40);
                $pdf->MultiCell($width - $labelwidth, 6, $value, 0, 'L');
                $bottom = max($bottom, $pdf->GetY());
            }
            $pdf->SetY($bottom);
        }

        $pdf->Ln(4);

        $drawheader = static function () use ($pdf, $pdfcols): void {
            $pdf->SetDrawColor(51, 65, 85);
            $pdf->SetTextColor(15, 23, 42);
            $pdf->SetFont('helvetica', 'B', 8);
            foreach ($pdfcols as $index => $column) {
                $pdf->Cell(
                    $column['width'],
                    6,
                    $column['label'],
                    1,
                    $index === count($pdfcols) - 1 ? 1 : 0,
                    $column['align']
                );
            }
        };
        $drawheader();

        // Measure rows and footer before pagination; never move only the signatures.
        $footerheight = 10 + ($cfgshowsign ? 25 : 0);
        if ($cfgfooternote !== '') {
            $pdf->SetFont('helvetica', '', 8);
            $footerheight += 3 + max(5, $pdf->getStringHeight(180, $cfgfooternote));
        }
        $rows = [];
        $n = 0;
        foreach ($d['students'] as $st) {
            $n++;
            $code = !empty($st->idnumber) ? $st->idnumber : $st->username;
            $isfr = ($cfgincludefr && isset($d['fr'][(int)$st->id]));
            $values = ['number' => (string)$n, 'code' => $code, 'name' => $st->firstname . ' ' . $st->lastname,
                'email' => $st->email, 'grade' => $isfr ? get_string('fraud', 'local_mulima_analytics') : '', 'signature' => '', 'notes' => ''];
            $minimum = 4.5;
            foreach ($pdfcols as $column) {
                $bold = $column['key'] === 'code' || ($column['key'] === 'grade' && $isfr);
                $pdf->SetFont('helvetica', $bold ? 'B' : '', 8);
                $minimum = max($minimum, $pdf->getStringHeight($column['width'], $values[$column['key']], false, true, '', 1));
            }
            $rows[] = ['values' => $values, 'fraud' => $isfr, 'minimum' => $minimum, 'height' => max(5, $minimum)];
        }
        // Compact only enough to keep a complete short list on one page, at the same font size.
        $available = 275 - $pdf->GetY() - $footerheight;
        if (
            array_sum(array_column($rows, 'height')) > $available &&
                array_sum(array_column($rows, 'minimum')) <= $available
        ) {
            foreach ($rows as &$row) {
                $row['height'] = $row['minimum'];
            }
            unset($row);
        }
        $tailstart = max(0, count($rows) - 3);
        while (
            $tailstart < count($rows) - 1 &&
                array_sum(array_column(array_slice($rows, $tailstart), 'height')) + $footerheight > 254
        ) {
            $tailstart++;
        }
        foreach ($rows as $index => $row) {
            $values = $row['values'];
            $isfr = $row['fraud'];
            $rowheight = $row['height'];
            $required = $index === $tailstart
                ? array_sum(array_column(array_slice($rows, $index), 'height')) + $footerheight
                : $rowheight + ($index > $tailstart ? $footerheight : 0);
            if ($pdf->GetY() + $required > 275) {
                $pdf->AddPage();
                $drawheader();
            }
            $rowy = $pdf->GetY();
            $columnx = 15;
            foreach ($pdfcols as $column) {
                $fraudgrade = $column['key'] === 'grade' && $isfr;
                $pdf->SetFont('helvetica', $column['key'] === 'code' || $fraudgrade ? 'B' : '', 8);
                $pdf->SetTextColor($fraudgrade ? 220 : 10, $fraudgrade ? 38 : 22, $fraudgrade ? 38 : 40);
                $pdf->MultiCell(
                    $column['width'],
                    $rowheight,
                    $values[$column['key']],
                    1,
                    $column['align'],
                    false,
                    0,
                    $columnx,
                    $rowy,
                    true,
                    0,
                    false,
                    true,
                    $rowheight,
                    'M'
                );
                $columnx += $column['width'];
            }
            $pdf->SetY($rowy + $rowheight);
        }

        $pdf->Ln(3);
        $pdf->SetFont('helvetica', 'B', 9);
        $pdf->SetTextColor(185, 28, 28);
        $pdf->Cell(180, 6, get_string('attendance_exam_points', 'local_mulima_analytics') . ': ' . $exampointstext, 0, 1, 'R');
        if ($cfgshowsign) {
            $pdf->SetFont('helvetica', '', 9);
            $pdf->SetTextColor(15, 23, 42);
            $pdf->Cell(180, 5, get_string('attendance_supervised_by', 'local_mulima_analytics') . ':', 0, 1);
            for ($line = 0; $line < 2; $line++) {
                $pdf->Cell(64, 10, '', 'B', 1);
            }
        }
        if ($cfgfooternote !== '') {
            $pdf->Ln(3);
            $pdf->SetFont('helvetica', '', 8);
            $pdf->MultiCell(0, 5, $cfgfooternote, 0, 'C');
        }
    }

    $fname = get_string('attendance_filename', 'local_mulima_analytics') . '_' . preg_replace('/[^a-zA-Z0-9]/', '_', $epochlabel);
    if ($scope === 'category' && $catid > 0) {
        $catrec = $DB->get_record('course_categories', ['id' => $catid], 'name');
        if ($catrec) {
            $fname .= '_' . preg_replace('/[^a-zA-Z0-9]/', '_', $catrec->name);
        }
    } else if (count($alldata) === 1) {
        $fname .= '_' . preg_replace('/[^a-zA-Z0-9]/', '_', $alldata[0]['course']->shortname);
    }
    if ($groupname) {
        $fname .= '_' . preg_replace('/[^a-zA-Z0-9]/', '_', $groupname);
    }
    $fname .= '_' . date('Ymd');

    $pdf->Output($fname . '.pdf', $preview ? 'I' : 'D');
    exit;
}

redirect(new moodle_url('/local/mulima_analytics/presenca.php'), get_string('unsupported_format', 'local_mulima_analytics'));
