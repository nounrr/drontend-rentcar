<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DocumentTemplate;
use App\Models\GeneratedDocument;
use App\Models\Reservation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class DocumentTemplateController extends Controller
{
    // ── Templates CRUD ────────────────────────────────────────────────────────

    public function index(Request $request): JsonResponse
    {
        $query = DocumentTemplate::with('createdBy')
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->type))
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($this->wantsPagination($request)) {
            return response()->json($this->paginated($request, $query, fn ($t) => $this->serializeTemplate($t)));
        }

        $templates = $query->get()->map(fn ($t) => $this->serializeTemplate($t));

        return response()->json($templates);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(['contract', 'invoice'])],
            'canvas' => ['required', 'array'],
            'settings' => ['nullable', 'array'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        if (! empty($validated['is_default'])) {
            DocumentTemplate::where('type', $validated['type'])->update(['is_default' => false]);
        }

        $validated['created_by'] = $request->user()?->id;
        $template = DocumentTemplate::create($validated);

        return response()->json([
            'message' => 'Template cree.',
            'template' => $this->serializeTemplate($template),
        ], 201);
    }

    public function show(DocumentTemplate $documentTemplate): JsonResponse
    {
        return response()->json($this->serializeTemplate($documentTemplate));
    }

    public function update(Request $request, DocumentTemplate $documentTemplate): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'canvas' => ['sometimes', 'array'],
            'settings' => ['nullable', 'array'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        if (! empty($validated['is_default'])) {
            DocumentTemplate::where('type', $documentTemplate->type)
                ->where('id', '!=', $documentTemplate->id)
                ->update(['is_default' => false]);
        }

        $documentTemplate->update($validated);

        return response()->json([
            'message' => 'Template mis a jour.',
            'template' => $this->serializeTemplate($documentTemplate->fresh()),
        ]);
    }

    public function destroy(DocumentTemplate $documentTemplate): JsonResponse
    {
        $documentTemplate->delete();

        return response()->json(['message' => 'Template supprime.']);
    }

    // ── Document generation ───────────────────────────────────────────────────

    public function generate(Request $request, DocumentTemplate $documentTemplate): JsonResponse
    {
        $validated = $request->validate([
            'reservation_id' => ['required', 'integer', 'exists:reservations,id'],
        ]);

        $reservation = Reservation::with(['client', 'secondDriver', 'vehicle', 'payments', 'createdBy'])
            ->findOrFail($validated['reservation_id']);

        $html = $this->renderHtml($documentTemplate, $reservation);

        $filename = sprintf(
            '%s_%s_%s.html',
            $documentTemplate->type,
            $reservation->id,
            now()->format('Ymd_His')
        );

        $doc = GeneratedDocument::create([
            'template_id' => $documentTemplate->id,
            'reservation_id' => $reservation->id,
            'type' => $documentTemplate->type,
            'filename' => $filename,
            'html_snapshot' => $html,
            'created_by' => $request->user()?->id,
        ]);

        return response()->json([
            'message' => 'Document genere.',
            'document' => $this->serializeDoc($doc),
            'html' => $html,
        ], 201);
    }

    public function preview(Request $request, DocumentTemplate $documentTemplate): Response
    {
        $validated = $request->validate([
            'reservation_id' => ['required', 'integer', 'exists:reservations,id'],
        ]);

        $reservation = Reservation::with(['client', 'secondDriver', 'vehicle', 'payments'])->findOrFail($validated['reservation_id']);
        $html = $this->renderHtml($documentTemplate, $reservation);

        return response($html, 200)->header('Content-Type', 'text/html; charset=utf-8');
    }

    public function documents(Request $request): JsonResponse
    {
        $query = GeneratedDocument::with(['template', 'reservation.client', 'reservation.vehicle', 'createdBy'])
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->type))
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($this->wantsPagination($request)) {
            return response()->json($this->paginated($request, $query, fn ($d) => $this->serializeDoc($d)));
        }

        $docs = $query->get()->map(fn ($d) => $this->serializeDoc($d));

        return response()->json($docs);
    }

    public function downloadDocument(GeneratedDocument $generatedDocument): Response
    {
        $html = $generatedDocument->html_snapshot ?? '';

        return response($html, 200)
            ->header('Content-Type', 'text/html; charset=utf-8')
            ->header('Content-Disposition', 'attachment; filename="'.$generatedDocument->filename.'"');
    }

    public function destroyDocument(GeneratedDocument $generatedDocument): JsonResponse
    {
        $generatedDocument->delete();

        return response()->json(['message' => 'Document supprime.']);
    }

    // ── Renderer ──────────────────────────────────────────────────────────────

    private function renderHtml(DocumentTemplate $template, Reservation $reservation): string
    {
        $vars = $this->buildVars($reservation);
        $sections = $template->canvas['sections'] ?? [];
        $settings = $template->settings ?? [];

        $pageSize = $settings['pageSize'] ?? 'A4';
        $fontFamily = $settings['fontFamily'] ?? 'Arial, sans-serif';
        $primaryColor = $settings['primaryColor'] ?? '#2563eb';
        $textColor = $settings['textColor'] ?? '#111827';
        $bgColor = $settings['bgColor'] ?? '#ffffff';
        $bodyPadding = $settings['bodyPadding'] ?? '40px';
        $pageMargin = $settings['pageMargin'] ?? '20mm';
        $sectionSpacing = $settings['sectionSpacing'] ?? '24px';
        $widgetSpacing = $settings['widgetSpacing'] ?? '12px';
        $tableCellPadding = $settings['tableCellPadding'] ?? '8px 12px';
        $tableFontSize = $settings['tableFontSize'] ?? '13px';
        $bodyLineHeight = $settings['bodyLineHeight'] ?? '1.5';
        $footerHeight = $settings['footerHeight'] ?? '0px';
        $printBottomMargin = $settings['printBottomMargin'] ?? $pageMargin;
        $footerPrintBottom = $settings['footerPrintBottom'] ?? '0px';

        $contentBody = '';
        $footerBody = '';
        foreach ($sections as $section) {
            $sectionHtml = $this->renderSection($section, $vars, $primaryColor, $textColor);
            if (($section['isFooter'] ?? false) === true) {
                $footerBody .= $sectionHtml;
            } else {
                $contentBody .= $sectionHtml;
            }
        }
        $footer = $footerBody !== '' ? "<footer class=\"document-footer\">{$footerBody}</footer>" : '';
        $body = "<main class=\"document-content\">{$contentBody}</main>{$footer}";

        $title = $template->type === 'contract' ? 'Contrat de location' : 'Facture';

        return <<<HTML
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{$title}</title>
  <style>
    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
      -webkit-print-color-adjust: exact !important;
      print-color-adjust: exact !important;
    }
    body { font-family: {$fontFamily}; color: {$textColor}; background: {$bgColor}; padding: {$bodyPadding}; line-height: {$bodyLineHeight}; }
    @page {
      size: {$pageSize};
      margin: {$pageMargin};
      margin-bottom: {$printBottomMargin};
    }
    @media print {
      html, body { background: {$bgColor} !important; }
      body { padding: 0; }
      .document-content { padding-bottom: 0; }
      .document-footer { bottom: {$footerPrintBottom}; }
      .section, th, td, .total-row td {
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
      }
    }
    .document-content { padding-bottom: calc({$footerHeight} + 10px); }
    .document-footer {
      position: fixed;
      right: 0;
      bottom: 0;
      left: 0;
      min-height: {$footerHeight};
      border-top: 1px solid #d8c9a2;
      background: {$bgColor};
    }
    .document-footer .section { margin-bottom: 0; }
    .section { margin-bottom: {$sectionSpacing}; }
    .widget { min-width: 0; margin-bottom: {$widgetSpacing}; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #e5e7eb; padding: {$tableCellPadding}; text-align: left; font-size: {$tableFontSize}; line-height: 1.45; vertical-align: middle; }
    th { background: {$primaryColor}; color: white; font-weight: 600; }
    tr:nth-child(even) td { background: #f9fafb; }
    .signature-line { border-top: 1px solid #6b7280; margin-top: 48px; padding-top: 8px; font-size: 12px; color: #6b7280; }
    .divider { border: none; border-top: 1px solid #e5e7eb; margin: 16px 0; }
    img { max-width: 100%; }
    .text-right { text-align: right; }
    .text-center { text-align: center; }
    .bold { font-weight: 700; }
    .primary { color: {$primaryColor}; }
    .total-row td { font-weight: 700; background: #f3f4f6 !important; }
  </style>
</head>
<body>
{$body}
</body>
</html>
HTML;
    }

    private function renderSection(array $section, array $vars, string $primaryColor, string $textColor): string
    {
        $widgets = $section['widgets'] ?? [];
        $cols = $section['columns'] ?? 1;
        $gap = $section['gap'] ?? 16;
        $bg = $section['background'] ?? 'transparent';
        $padding = $section['padding'] ?? '0';

        $widgetHtml = '';
        foreach ($widgets as $widget) {
            $widgetHtml .= '<div class="widget">'.$this->renderWidget($widget, $vars, $primaryColor, $textColor).'</div>';
        }

        return <<<HTML
<div class="section" style="display:grid;grid-template-columns:repeat({$cols},minmax(0,1fr));gap:{$gap}px;background:{$bg};padding:{$padding};">
  {$widgetHtml}
</div>
HTML;
    }

    private function renderWidget(array $widget, array $vars, string $primaryColor, string $textColor): string
    {
        $type = $widget['type'] ?? 'text';
        $props = $widget['props'] ?? [];

        return match ($type) {
            'heading' => $this->renderHeading($props, $vars, $primaryColor),
            'text' => $this->renderText($props, $vars),
            'image' => $this->renderImage($props),
            'divider' => '<hr class="divider">',
            'spacer' => '<div style="height:'.($props['height'] ?? 24).'px;"></div>',
            'table' => $this->renderTable($props, $vars, $primaryColor),
            'signature' => $this->renderSignature($props, $vars),
            'info-grid' => $this->renderInfoGrid($props, $vars, $primaryColor),
            'total-box' => $this->renderTotalBox($props, $vars, $primaryColor),
            default => '',
        };
    }

    private function renderHeading(array $p, array $vars, string $primary): string
    {
        $tag = $p['level'] ?? 'h1';
        $text = $this->interpolate($p['text'] ?? '', $vars);
        $align = $p['align'] ?? 'left';
        $color = $p['color'] ?? $primary;
        $size = $p['fontSize'] ?? ($tag === 'h1' ? '24px' : ($tag === 'h2' ? '18px' : '15px'));

        return "<{$tag} style=\"text-align:{$align};color:{$color};font-size:{$size};margin-bottom:8px;\">{$text}</{$tag}>";
    }

    private function renderText(array $p, array $vars): string
    {
        $content = $this->interpolate($p['content'] ?? '', $vars);
        $align = $p['align'] ?? 'left';
        $size = $p['fontSize'] ?? '13px';
        $color = $p['color'] ?? 'inherit';
        $lineHeight = $p['lineHeight'] ?? '1.6';

        return "<p style=\"text-align:{$align};font-size:{$size};color:{$color};line-height:{$lineHeight};\">{$content}</p>";
    }

    private function renderImage(array $p): string
    {
        $src = $p['src'] ?? '';
        $alt = $p['alt'] ?? '';
        $width = $p['width'] ?? 'auto';
        $align = $p['align'] ?? 'left';

        if (! $src) {
            return '';
        }

        if (str_starts_with($src, '/backend/public/')) {
            $src = asset(substr($src, strlen('/backend/public/')));
        } elseif (str_starts_with($src, '/')) {
            $src = asset(ltrim($src, '/'));
        }

        $margin = match ($align) {
            'center' => '0 auto',
            'right' => '0 0 0 auto',
            default => '0',
        };

        return "<div style=\"text-align:{$align};\"><img src=\"{$src}\" alt=\"{$alt}\" style=\"width:{$width};display:block;margin:{$margin};\"></div>";
    }

    private function renderTable(array $p, array $vars, string $primary): string
    {
        $tableType = $p['tableType'] ?? 'payments';

        if ($tableType === 'payments') {
            $rows = $vars['__payments'] ?? [];
            $html = '<table><thead><tr><th>Date</th><th>Type</th><th>Methode</th><th>Montant</th><th>Reference</th></tr></thead><tbody>';
            foreach ($rows as $row) {
                $html .= "<tr><td>{$row['paid_at']}</td><td>{$row['type']}</td><td>{$row['method']}</td><td>{$row['amount']} MAD</td><td>{$row['reference']}</td></tr>";
            }
            $html .= '</tbody></table>';

            return $html;
        }

        // Custom table
        $headers = $p['headers'] ?? [];
        $rows = $p['rows'] ?? [];

        $html = '<table>';
        if ($headers) {
            $html .= '<thead><tr>';
            foreach ($headers as $h) {
                $html .= '<th>'.$this->interpolate($h, $vars).'</th>';
            }
            $html .= '</tr></thead>';
        }
        $html .= '<tbody>';
        foreach ($rows as $row) {
            $html .= '<tr>';
            foreach ($row as $cell) {
                $html .= '<td>'.$this->interpolate($cell, $vars).'</td>';
            }
            $html .= '</tr>';
        }
        $html .= '</tbody></table>';

        return $html;
    }

    private function renderSignature(array $p, array $vars): string
    {
        $label = $this->interpolate($p['label'] ?? 'Signature', $vars);
        $name = $this->interpolate($p['name'] ?? '', $vars);

        return <<<HTML
<div style="margin-top:48px;">
  <div class="signature-line">
    <strong>{$label}</strong><br>
    {$name}
  </div>
</div>
HTML;
    }

    private function renderInfoGrid(array $p, array $vars, string $primary): string
    {
        $title = $this->interpolate($p['title'] ?? '', $vars);
        $fields = $p['fields'] ?? [];
        $cols = $p['columns'] ?? 2;

        $rows = '';
        foreach (array_chunk($fields, $cols) as $chunk) {
            $rows .= '<tr>';
            foreach ($chunk as $field) {
                $label = $field['label'] ?? '';
                $value = $this->interpolate($field['value'] ?? '', $vars);
                $rows .= "<td style=\"padding:6px 10px;\"><span style=\"color:#6b7280;font-size:11px;display:block;\">{$label}</span><strong>{$value}</strong></td>";
            }
            // pad if incomplete row
            for ($i = count($chunk); $i < $cols; $i++) {
                $rows .= '<td></td>';
            }
            $rows .= '</tr>';
        }

        $titleHtml = $title ? "<div style=\"font-weight:700;color:{$primary};margin-bottom:8px;font-size:13px;text-transform:uppercase;letter-spacing:.05em;\">{$title}</div>" : '';

        return <<<HTML
{$titleHtml}
<table style="border:1px solid #e5e7eb;border-radius:6px;overflow:hidden;">
  <tbody>{$rows}</tbody>
</table>
HTML;
    }

    private function renderTotalBox(array $p, array $vars, string $primary): string
    {
        $label = $p['label'] ?? 'Total';
        $value = $this->interpolate($p['value'] ?? '{{reservation.total_amount}}', $vars);
        $subtext = $this->interpolate($p['subtext'] ?? '', $vars);
        $fontSize = $p['fontSize'] ?? '22px';
        $labelFontSize = $p['labelFontSize'] ?? '11px';
        $padding = $p['padding'] ?? '16px 20px';
        $borderRadius = $p['borderRadius'] ?? '8px';

        return <<<HTML
<div style="background:{$primary};color:white;border-radius:{$borderRadius};padding:{$padding};text-align:right;">
  <div style="font-size:{$labelFontSize};opacity:.8;margin-bottom:2px;">{$label}</div>
  <div style="font-size:{$fontSize};font-weight:700;">{$value} MAD</div>
  {$subtext}
</div>
HTML;
    }

    private function interpolate(string $template, array $vars): string
    {
        return preg_replace_callback('/\{\{([^}]+)\}\}/', function ($m) use ($vars) {
            $key = trim($m[1]);

            return $vars[$key] ?? $m[0];
        }, $template) ?? $template;
    }

    private function buildVars(Reservation $reservation): array
    {
        $client = $reservation->client;
        $secondDriver = $reservation->secondDriver;
        $vehicle = $reservation->vehicle;
        $payments = $reservation->payments ?? collect();

        $totalPaid = $payments->where('type', '!=', 'refund')->sum('amount');
        $totalRefunded = $payments->where('type', 'refund')->sum('amount');
        $netPaid = $totalPaid - $totalRefunded;

        $paymentRows = $payments->map(fn ($p) => [
            'paid_at' => $p->paid_at?->format('d/m/Y') ?? '',
            'type' => ucfirst($p->type),
            'method' => ucfirst($p->method),
            'amount' => number_format((float) $p->amount, 2, ',', ' '),
            'reference' => $p->reference ?? '—',
        ])->toArray();

        return [
            // Reservation
            'reservation.id' => $reservation->id,
            'reservation.invoice_number' => sprintf('KGM-%s-%03d', now()->format('Y'), $reservation->id),
            'reservation.start_date' => $reservation->start_date?->format('d/m/Y') ?? '',
            'reservation.end_date' => $reservation->end_date?->format('d/m/Y') ?? '',
            'reservation.pickup_time' => $reservation->pickup_time ?? '',
            'reservation.return_time' => $reservation->return_time ?? '',
            'reservation.pickup_location' => $reservation->pickup_location ?? '',
            'reservation.return_location' => $reservation->return_location ?? '',
            'reservation.total_days' => $reservation->total_days,
            'reservation.price_per_day' => number_format((float) $reservation->price_per_day, 2, ',', ' '),
            'reservation.total_amount' => number_format((float) $reservation->total_amount, 2, ',', ' '),
            'reservation.deposit_amount' => number_format((float) ($reservation->deposit_amount ?? 0), 2, ',', ' '),
            'reservation.guarantee_amount' => number_format((float) ($reservation->guarantee_amount ?? 0), 2, ',', ' '),
            'reservation.payment_status' => $reservation->payment_status,
            'reservation.status' => $reservation->reservation_status,
            'reservation.notes' => $reservation->notes ?? '',
            'reservation.created_at' => $reservation->created_at?->format('d/m/Y') ?? '',
            // Client
            'client.full_name' => $client?->full_name ?? '',
            'client.phone' => $client?->phone ?? '',
            'client.email' => $client?->email ?? '',
            'client.address' => $client?->address ?? '',
            'client.city' => $client?->city ?? '',
            'client.nationality' => $client?->nationality ?? '',
            'client.cin' => $client?->cin ?? '',
            'client.passport' => $client?->passport ?? '',
            'client.driving_license_number' => $client?->driving_license_number ?? '',
            'client.driving_license_issued_at' => $client?->driving_license_issued_at?->format('d/m/Y') ?? '',
            'client.driving_license_expires_at' => $client?->driving_license_expires_at?->format('d/m/Y') ?? '',
            // Deuxieme conducteur (chaines vides si la reservation n'en a pas)
            'second_driver.exists' => $secondDriver ? 'Oui' : 'Non',
            'second_driver.full_name' => $secondDriver?->full_name ?? '',
            'second_driver.phone' => $secondDriver?->phone ?? '',
            'second_driver.email' => $secondDriver?->email ?? '',
            'second_driver.address' => $secondDriver?->address ?? '',
            'second_driver.city' => $secondDriver?->city ?? '',
            'second_driver.nationality' => $secondDriver?->nationality ?? '',
            'second_driver.cin' => $secondDriver?->cin ?? '',
            'second_driver.passport' => $secondDriver?->passport ?? '',
            'second_driver.driving_license_number' => $secondDriver?->driving_license_number ?? '',
            'second_driver.driving_license_issued_at' => $secondDriver?->driving_license_issued_at?->format('d/m/Y') ?? '',
            'second_driver.driving_license_expires_at' => $secondDriver?->driving_license_expires_at?->format('d/m/Y') ?? '',
            // Vehicle
            'vehicle.brand' => $vehicle?->brand ?? '',
            'vehicle.model' => $vehicle?->model ?? '',
            'vehicle.registration_number' => $vehicle?->registration_number ?? '',
            'vehicle.year' => $vehicle?->year ?? '',
            'vehicle.color' => $vehicle?->color ?? '',
            // Payments summary
            'payments.total_paid' => number_format($netPaid, 2, ',', ' '),
            'payments.remaining' => number_format(max(0, (float) $reservation->total_amount - $netPaid), 2, ',', ' '),
            'payments.methods' => $this->paymentMethods($payments->pluck('method')->all()),
            'payments.reference' => $payments->sortByDesc('paid_at')->first()?->reference ?? '—',
            'reservation.total_amount_words' => $this->amountInWords((float) $reservation->total_amount),
            // Date
            'date.today' => now()->format('d/m/Y'),
            'date.year' => now()->format('Y'),
            // Internal (not interpolated directly)
            '__payments' => $paymentRows,
        ];
    }

    private function paymentMethods(array $methods): string
    {
        $labels = [
            'cash' => 'Espèces',
            'card' => 'Carte',
            'transfer' => 'Virement',
            'check' => 'Chèque',
        ];

        $translated = collect($methods)
            ->filter()
            ->unique()
            ->map(fn ($method) => $labels[$method] ?? ucfirst((string) $method))
            ->values()
            ->all();

        return $translated ? implode(' / ', $translated) : 'Non renseigné';
    }

    private function amountInWords(float $amount): string
    {
        if (! class_exists(\NumberFormatter::class)) {
            return number_format($amount, 2, ',', ' ');
        }

        $formatter = new \NumberFormatter('fr', \NumberFormatter::SPELLOUT);
        $dirhams = (int) floor($amount);
        $centimes = (int) round(($amount - $dirhams) * 100);
        $words = $formatter->format($dirhams);

        if ($centimes > 0) {
            $words .= ' et '.$formatter->format($centimes).' centimes';
        }

        return ucfirst($words);
    }

    private function serializeTemplate(DocumentTemplate $t): array
    {
        return [
            'id' => $t->id,
            'name' => $t->name,
            'type' => $t->type,
            'canvas' => $t->canvas,
            'settings' => $t->settings,
            'is_default' => $t->is_default,
            'created_by' => $t->created_by,
            'created_at' => $t->created_at?->toISOString(),
            'updated_at' => $t->updated_at?->toISOString(),
            'created_by_user' => $t->createdBy
                ? ['id' => $t->createdBy->id, 'name' => $t->createdBy->name]
                : null,
        ];
    }

    private function serializeDoc(GeneratedDocument $d): array
    {
        return [
            'id' => $d->id,
            'template_id' => $d->template_id,
            'reservation_id' => $d->reservation_id,
            'type' => $d->type,
            'filename' => $d->filename,
            'created_by' => $d->created_by,
            'created_at' => $d->created_at?->toISOString(),
            'template' => $d->template ? ['id' => $d->template->id, 'name' => $d->template->name] : null,
            'reservation' => $d->reservation ? [
                'id' => $d->reservation->id,
                'client' => $d->reservation->client ? ['full_name' => $d->reservation->client->full_name] : null,
                'vehicle' => $d->reservation->vehicle ? ['brand' => $d->reservation->vehicle->brand, 'model' => $d->reservation->vehicle->model] : null,
            ] : null,
            'created_by_user' => $d->createdBy ? ['id' => $d->createdBy->id, 'name' => $d->createdBy->name] : null,
        ];
    }
}
