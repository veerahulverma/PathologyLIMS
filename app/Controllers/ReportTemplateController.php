<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\ValidationException;
use App\Core\Validator;
use App\Services\AuditService;
use App\Services\PdfService;
use App\Services\Settings;

/** Report designer: layout templates (fonts, colours, margins, header/footer, QR, signature, stamp...). */
final class ReportTemplateController extends Controller
{
    public const FIELDS = [
        'title' => ['Report title', 'text', 'required|max:60'],
        'font_family' => ['Font family', 'font', 'required'],
        'font_size' => ['Base font size (pt)', 'number', 'required|integer|between:7,14'],
        'primary_color' => ['Primary colour', 'color', 'required|regex:/^#[0-9a-fA-F]{6}$/'],
        'accent_color' => ['Accent colour', 'color', 'required|regex:/^#[0-9a-fA-F]{6}$/'],
        'table_header_bg' => ['Table header background', 'color', 'required|regex:/^#[0-9a-fA-F]{6}$/'],
        'abnormal_color' => ['Abnormal result colour', 'color', 'required|regex:/^#[0-9a-fA-F]{6}$/'],
        'table_style' => ['Table layout', 'select', 'required|in:lines,grid'],
        'margin_top' => ['Top margin (mm)', 'number', 'required|integer|between:0,60'],
        'margin_bottom' => ['Bottom margin (mm)', 'number', 'required|integer|between:5,60'],
        'margin_left' => ['Left margin (mm)', 'number', 'required|integer|between:5,40'],
        'margin_right' => ['Right margin (mm)', 'number', 'required|integer|between:5,40'],
        'header_height' => ['Blank header space for pre-printed letterhead (mm)', 'number', 'required|integer|between:0,80'],
        'signature_label' => ['Signature caption', 'text', 'required|max:60'],
        'show_header' => ['Print laboratory header', 'bool', ''],
        'show_logo' => ['Show logo', 'bool', ''],
        'show_footer' => ['Print footer text', 'bool', ''],
        'show_qr' => ['Print verification QR code', 'bool', ''],
        'show_page_numbers' => ['Page numbers', 'bool', ''],
        'show_signature' => ['Signature area', 'bool', ''],
        'show_stamp' => ['Stamp area', 'bool', ''],
        'show_technician' => ['Show technician name', 'bool', ''],
        'show_method' => ['Show sample type & method', 'bool', ''],
        'show_flags' => ['Show H / L flags', 'bool', ''],
        'bold_abnormal' => ['Bold abnormal results', 'bool', ''],
        'page_break_per_test' => ['Start every test on a new page', 'bool', ''],
    ];

    public function index(Request $r): Response
    {
        $rows = $this->db()->fetchAll('SELECT t.*, (SELECT GROUP_CONCAT(name SEPARATOR ", ") FROM test_categories c WHERE c.report_template_id = t.id) AS categories FROM report_templates t ORDER BY t.is_default DESC, t.name');
        return $this->view('templates/index', ['title' => 'Report Designer', 'templates' => $rows, 'defaultId' => Settings::int('default_template_id')]);
    }

    public function create(Request $r): Response
    {
        return $this->view('templates/form', ['title' => 'New Report Template', 'tpl' => null, 'layout' => PdfService::layout(null), 'fields' => self::FIELDS]);
    }

    public function store(Request $r): Response
    {
        return $this->attempt(function () use ($r) {
            [$name, $desc, $layout] = $this->data($r);
            $id = $this->db()->insert('report_templates', ['name' => $name, 'description' => $desc, 'layout' => json_encode($layout), 'is_default' => 0]);
            AuditService::log('template.create', 'report_template', $id, 'Report template created: ' . $name, null, $layout);
            $this->flash('success', 'Template created. Assign it to test categories from Tests > Categories.');
            return $this->redirect('/report-templates/' . $id . '/edit');
        }, '/report-templates/create');
    }

    public function edit(Request $r, string $id): Response
    {
        $tpl = $this->findOr404('report_templates', (int) $id);
        return $this->view('templates/form', ['title' => 'Edit Template: ' . $tpl['name'], 'tpl' => $tpl, 'layout' => PdfService::layout((int) $tpl['id']), 'fields' => self::FIELDS]);
    }

    public function update(Request $r, string $id): Response
    {
        $tpl = $this->findOr404('report_templates', (int) $id);
        return $this->attempt(function () use ($r, $tpl) {
            [$name, $desc, $layout] = $this->data($r);
            $this->db()->update('report_templates', ['name' => $name, 'description' => $desc, 'layout' => json_encode($layout)], 'id = :id', ['id' => $tpl['id']]);
            if ($r->has('make_default')) {
                $this->db()->query('UPDATE report_templates SET is_default = (id = ?)', [$tpl['id']]);
                Settings::set('default_template_id', (string) $tpl['id']);
            }
            AuditService::log('template.update', 'report_template', (int) $tpl['id'], 'Report template updated: ' . $name, json_decode((string) $tpl['layout'], true), $layout);
            $this->flash('success', 'Template saved.');
            return $this->redirect('/report-templates/' . $tpl['id'] . '/edit');
        }, '/report-templates/' . $id . '/edit');
    }

    public function destroy(Request $r, string $id): Response
    {
        $tpl = $this->findOr404('report_templates', (int) $id);
        if ((int) $tpl['is_default'] || (int) $this->db()->value('SELECT COUNT(*) FROM report_templates') <= 1) {
            $this->flash('danger', 'The default template cannot be deleted.');
            return $this->redirect('/report-templates');
        }
        $this->db()->query('DELETE FROM report_templates WHERE id = ?', [$tpl['id']]);
        AuditService::log('template.delete', 'report_template', (int) $tpl['id'], 'Report template deleted: ' . $tpl['name']);
        $this->flash('success', 'Template deleted.');
        return $this->redirect('/report-templates');
    }

    /** Live preview with the most recent report (or a built-in sample) using the template. */
    public function preview(Request $r, string $id): Response
    {
        $tpl = $this->findOr404('report_templates', (int) $id);
        $reportId = (int) $this->db()->value("SELECT id FROM reports WHERE status <> 'cancelled' ORDER BY (status = 'finalized') DESC, id DESC LIMIT 1");
        if (!$reportId) {
            return Response::html('<div style="font-family:sans-serif;padding:2rem;color:#555">Create at least one report to preview templates with real data.</div>');
        }
        $overrides = [];
        if ($r->query) {
            foreach (self::FIELDS as $k => $f) {
                if (array_key_exists($k, $r->query)) {
                    $overrides[$k] = $f[1] === 'bool' ? (int) $r->query[$k] : $r->query[$k];
                }
            }
        }
        $svc = new PdfService();
        if ($r->str('format') === 'pdf') {
            $pdf = $svc->renderReport($reportId, ['template_id' => (int) $tpl['id'], 'layout' => $overrides]);
            return Response::download($pdf, 'template-preview.pdf', 'application/pdf', true);
        }
        return Response::html($svc->reportHtml($reportId, ['template_id' => (int) $tpl['id'], 'layout' => $overrides, 'print' => true]));
    }

    private function data(Request $r): array
    {
        $name = $r->str('name');
        if ($name === '' || mb_strlen($name) > 120) {
            throw new ValidationException('Template name is required (max 120 characters).');
        }
        $input = [];
        $rules = [];
        foreach (self::FIELDS as $k => $f) {
            if ($f[1] === 'bool') {
                continue;
            }
            $input[$k] = $r->input($k);
            $rules[$k] = $f[2];
        }
        $v = Validator::validate($input, $rules, array_map(fn ($f) => $f[0], self::FIELDS));
        if (!array_key_exists((string) $v['font_family'], PdfService::FONTS)) {
            throw new ValidationException('Unsupported font.');
        }
        $layout = [];
        foreach (self::FIELDS as $k => $f) {
            $layout[$k] = match ($f[1]) {
                'bool'   => $r->has($k) ? 1 : 0,
                'number' => (int) $v[$k],
                default  => (string) $v[$k],
            };
        }
        return [$name, mb_substr($r->str('description'), 0, 255) ?: null, $layout];
    }
}
