<?php

namespace Database\Seeders;

use App\Models\DocumentTemplate;
use Illuminate\Database\Seeder;

class KaygomrcarInvoiceTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $template = DocumentTemplate::firstOrNew([
            'name' => 'Facture KAYGOMRCAR - Sans TVA',
            'type' => 'invoice',
        ]);

        $template->fill([
            'settings' => [
                'pageSize' => 'A4',
                'fontFamily' => 'Arial, Helvetica, sans-serif',
                'primaryColor' => '#a62d22',
                'textColor' => '#202020',
                'bgColor' => '#ffffff',
                'bodyPadding' => '28px',
                'pageMargin' => '8mm',
                'bodyLineHeight' => '1.5',
                'footerHeight' => '32px',
                'printBottomMargin' => '18mm',
                'footerPrintBottom' => '-38px',
                'sectionSpacing' => '12px',
                'widgetSpacing' => '0',
                'tableCellPadding' => '7px 9px',
                'tableFontSize' => '10px',
            ],
            'canvas' => $this->canvas(),
        ]);

        if (! $template->exists) {
            $template->is_default = false;
        }

        $template->save();
    }

    private function canvas(): array
    {
        return [
            'sections' => [
                $this->section('invoice-header', 2, [
                    $this->widget('invoice-logo', 'image', [
                        'src' => '/backend/public/logo.png',
                        'alt' => 'KAYGOMRCAR - Location de voitures',
                        'width' => '330px',
                        'align' => 'left',
                    ], 0),
                    $this->widget('invoice-title', 'text', [
                        'content' => '<span style="font-size:30px;font-weight:800;color:#a62d22;">FACTURE</span><br><strong style="color:#d7a314;">LOCATION DE VOITURE</strong><br>N° : <strong>{{reservation.invoice_number}}</strong><br>Date : {{date.today}}<br>Échéance : {{reservation.end_date}}',
                        'align' => 'right',
                        'fontSize' => '12px',
                    ], 1),
                ], 24),

                $this->section('header-line', 1, [
                    $this->widget('header-divider', 'divider', [
                        'color' => '#a62d22',
                        'thickness' => '3px',
                    ]),
                ], 0),

                $this->section('company-and-customer', 2, [
                    $this->widget('company-details', 'text', [
                        'content' => '<strong style="font-size:14px;color:#a62d22;">KAYGOMRCAR</strong><br><strong style="color:#d7a314;">Location de voitures</strong><br>Adresse : DHAR LHMAM RUE 3 N 43, Tanger<br>Mobile : +212 660-180432<br>Tél. fixe : 05 39 36 89 10<br>ICE : 003820390000046<br>RC : 170243',
                        'align' => 'left',
                        'fontSize' => '10px',
                        'lineHeight' => '1.35',
                    ], 0),
                    $this->widget('customer-details', 'text', [
                        'content' => '<strong style="font-size:14px;color:#a62d22;">FACTURÉ À</strong><br>Nom : {{client.full_name}}<br>CIN : {{client.cin}}<br>Adresse : {{client.address}}, {{client.city}}<br>Tél. : {{client.phone}} | E-mail : {{client.email}}',
                        'align' => 'left',
                        'fontSize' => '10px',
                        'lineHeight' => '1.35',
                    ], 1),
                ], 0, '#fafafa', '8px'),

                $this->titleBar('rental-title', 'DÉTAILS DE LA LOCATION'),

                $this->section('rental-details', 1, [
                    $this->widget('rental-info', 'table', [
                        'tableType' => 'custom',
                        'headers' => [],
                        'rows' => [
                            ['<strong style="color:#a62d22;">Véhicule</strong>', '{{vehicle.brand}} {{vehicle.model}}', '<strong style="color:#a62d22;">Immatriculation</strong>', '{{vehicle.registration_number}}'],
                            ['<strong style="color:#a62d22;">Contrat n°</strong>', '{{reservation.id}}', '<strong style="color:#a62d22;">Lieu de départ</strong>', '{{reservation.pickup_location}}'],
                            ['<strong style="color:#a62d22;">Départ</strong>', '{{reservation.start_date}} - {{reservation.pickup_time}}', '<strong style="color:#a62d22;">Retour</strong>', '{{reservation.end_date}} - {{reservation.return_time}}'],
                        ],
                    ]),
                ], 0),

                $this->section('invoice-lines', 1, [
                    $this->widget('invoice-lines-table', 'table', [
                        'tableType' => 'custom',
                        'headers' => ['#', 'Désignation', 'Qté / Jours', 'Prix unitaire', 'Montant'],
                        'rows' => [
                            [
                                '1',
                                'Location du véhicule {{vehicle.brand}} {{vehicle.model}}',
                                '{{reservation.total_days}}',
                                '{{reservation.price_per_day}} MAD',
                                '{{reservation.total_amount}} MAD',
                            ],
                        ],
                    ]),
                ], 0),

                $this->section('payment-and-summary', 2, [
                    $this->widget('payment-details', 'text', [
                        'content' => '<strong style="font-size:13px;color:#a62d22;">INFORMATIONS DE PAIEMENT</strong><br>Mode : {{payments.methods}}<br>Référence : {{payments.reference}}<br><strong>Caution remboursable : {{reservation.deposit_amount}} MAD (non incluse au total)</strong><br><strong style="color:#a62d22;">Cachet et signature :</strong> ____________________',
                        'align' => 'left',
                        'fontSize' => '10px',
                        'lineHeight' => '1.4',
                    ], 0),
                    $this->widget('invoice-summary', 'table', [
                        'tableType' => 'custom',
                        'headers' => [],
                        'rows' => [
                            ['<strong>Total location</strong>', '{{reservation.total_amount}} MAD'],
                            ['<strong>Net à payer</strong>', '{{reservation.total_amount}} MAD'],
                            ['<strong>Déjà réglé</strong>', '{{payments.total_paid}} MAD'],
                            ['<strong>Reste à payer</strong>', '{{payments.remaining}} MAD'],
                        ],
                    ], 1),
                ], 16),

                $this->section('amount-due', 1, [
                    $this->widget('amount-due-box', 'total-box', [
                        'label' => 'TOTAL À PAYER',
                        'value' => '{{reservation.total_amount}}',
                        'subtext' => 'Reste à payer : {{payments.remaining}} MAD',
                        'fontSize' => '18px',
                        'labelFontSize' => '9px',
                        'padding' => '8px 14px',
                        'borderRadius' => '0',
                    ]),
                ], 0),

                $this->section('amount-in-words', 1, [
                    $this->widget('amount-in-words-text', 'text', [
                        'content' => '<strong>Arrêtée la présente facture à la somme de :</strong> {{reservation.total_amount_words}} dirhams.',
                        'align' => 'left',
                        'fontSize' => '11px',
                    ]),
                ], 0, '#f5f5f5', '8px'),

                $this->section('invoice-conditions', 1, [
                    $this->widget('invoice-conditions', 'text', [
                        'content' => '<strong>Conditions :</strong> paiement à réception de la facture. La caution est remboursable après vérification de l’état du véhicule.',
                        'align' => 'left',
                        'fontSize' => '9px',
                        'color' => '#666666',
                    ]),
                ], 0),

                $this->section('invoice-footer', 1, [
                    $this->widget('footer-text', 'text', [
                        'content' => 'KAYGOMRCAR · DHAR LHMAM RUE 3 N 43, Tanger · Mobile +212 660-180432 · Tél. 05 39 36 89 10 · ICE 003820390000046 · RC 170243',
                        'align' => 'center',
                        'fontSize' => '8px',
                        'color' => '#a62d22',
                        'lineHeight' => '1.45',
                    ]),
                ], 0, 'transparent', '7px 0 0', true),
            ],
        ];
    }

    private function titleBar(string $id, string $title): array
    {
        return $this->section($id, 1, [
            $this->widget($id.'-text', 'text', [
                'content' => '<strong>'.$title.'</strong>',
                'align' => 'left',
                'fontSize' => '12px',
                'color' => '#ffffff',
            ]),
        ], 0, '#a62d22', '5px 8px');
    }

    private function section(
        string $id,
        int $columns,
        array $widgets,
        int $gap = 16,
        string $background = 'transparent',
        string $padding = '0',
        bool $isFooter = false,
    ): array {
        return [
            'id' => $id,
            'columns' => $columns,
            'gap' => $gap,
            'background' => $background,
            'padding' => $padding,
            'isFooter' => $isFooter,
            'widgets' => $widgets,
        ];
    }

    private function widget(string $id, string $type, array $props, int $column = 0): array
    {
        return [
            'id' => $id,
            'type' => $type,
            'colIndex' => $column,
            'props' => $props,
        ];
    }
}
