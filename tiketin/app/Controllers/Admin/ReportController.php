<?php

namespace App\Controllers\Admin;

use App\Services\ReportService;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** FR-061..FR-067: laporan dengan filter periode & acara, ekspor PDF / Excel. */
class ReportController extends AdminController
{
    public function index()
    {
        [$type, $filters] = $this->params();
        $report = service('report')->build($type, $filters, $this->organizerScope());

        return view('admin/reports/index', [
            'title'   => 'Laporan',
            'nav'     => 'reports',
            'types'   => ReportService::TYPES,
            'type'    => $report['type'],
            'filters' => $filters,
            'report'  => $report,
            'events'  => $this->eventOptions(),
        ]);
    }

    public function export()
    {
        [$type, $filters] = $this->params();
        $report = service('report')->build($type, $filters, $this->organizerScope());
        $format = $this->request->getGet('format') === 'xlsx' ? 'xlsx' : 'pdf';
        $meta   = $this->meta($report, $filters);
        $file   = 'Laporan-' . url_title($report['title'], '-', true) . '-' . date('Ymd');
        service('activity')->log('Ekspor laporan', $report['title'] . ' (' . strtoupper($format) . ')');

        if ($format === 'pdf') {
            $pdf = service('pdf')->render(view('pdf/report', ['report' => $report, 'meta' => $meta, 'printedBy' => current_user()['name']]), 'A4', count($report['cols']) > 6 ? 'landscape' : 'portrait');

            return $this->response->setHeader('Content-Type', 'application/pdf')
                ->setHeader('Content-Disposition', 'attachment; filename="' . $file . '.pdf"')->setBody($pdf);
        }

        $book  = new Spreadsheet();
        $sheet = $book->getActiveSheet();
        $sheet->setTitle(mb_substr($report['title'], 0, 31));
        $sheet->setCellValue('A1', 'TIKETIN · Laporan ' . $report['title']);
        $sheet->setCellValue('A2', $meta);
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->fromArray($report['cols'], null, 'A4');
        $r = 5;
        foreach ($report['rows'] as $row) {
            $sheet->fromArray(array_map(fn ($v) => $this->cell($v), $row), null, 'A' . $r++);
        }
        if (array_filter($report['foot'], static fn ($v) => $v !== '')) {
            $sheet->fromArray(array_map(fn ($v) => $this->cell($v), $report['foot']), null, 'A' . $r);
            $sheet->getStyle('A' . $r . ':' . $sheet->getHighestColumn() . $r)->getFont()->setBold(true);
        }
        $last = $sheet->getHighestColumn();
        $sheet->getStyle("A4:{$last}4")->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle("A4:{$last}4")->getFill()->setFillType('solid')->getStartColor()->setARGB('FF172029');
        foreach ($report['align'] as $i => $a) {
            $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i + 1);
            $sheet->getColumnDimension($col)->setAutoSize(true);
            if ($a === 'r') {
                $sheet->getStyle($col . '5:' . $col . $r)->getNumberFormat()->setFormatCode('#,##0');
                $sheet->getStyle($col . '4:' . $col . $r)->getAlignment()->setHorizontal('right');
            }
        }
        $sheet->freezePane('A5');

        $tmp = tempnam(WRITEPATH . 'cache', 'rpt');
        (new Xlsx($book))->save($tmp);
        $body = file_get_contents($tmp);
        @unlink($tmp);

        return $this->response->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $file . '.xlsx"')->setBody($body);
    }

    /** Angka berformat (Rp1.250.000 / 1.234 / 85%) dikembalikan jadi angka agar bisa dihitung di Excel. */
    private function cell(mixed $v): mixed
    {
        if (! is_string($v)) {
            return $v;
        }
        $plain = str_replace(['Rp', '.', ' '], '', $v);
        if ($plain !== '' && ! preg_match('/^0\d/', $plain) && preg_match('/^-?\d+(,\d+)?$/', $plain)) {
            return str_contains($plain, ',') ? (float) str_replace(',', '.', $plain) : (int) $plain;
        }

        return $v;
    }

    private function params(): array
    {
        $g    = $this->request->getGet();
        $type = (string) ($g['type'] ?? 'revenue');
        $date = static fn ($d) => is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) ? $d : null;
        $ev   = (int) ($g['event'] ?? 0);
        if ($ev) {
            $this->managedEvent($ev, true);
        }

        return [$type, ['from' => $date($g['from'] ?? null), 'to' => $date($g['to'] ?? null), 'event_id' => $ev ?: null]];
    }

    private function meta(array $report, array $f): string
    {
        $parts = ['Periode ' . tgl($report['from']) . ' – ' . tgl($report['to'])];
        if ($f['event_id']) {
            $parts[] = 'Acara: ' . (model(\App\Models\EventModel::class)->withDeleted()->find($f['event_id'])['event_name'] ?? '-');
        }
        if ($this->organizerScope()) {
            $parts[] = current_user()['organization'] ?: current_user()['name'];
        }

        return implode(' · ', $parts);
    }
}
