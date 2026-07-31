<?php

namespace Database\Seeders;

use App\Models\DocumentTemplate;
use Illuminate\Database\Seeder;

class InvoiceTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            $this->factureProfessionnelle(),
            $this->factureSimple(),
        ];

        foreach ($templates as $tpl) {
            DocumentTemplate::updateOrCreate(['name' => $tpl['name'], 'type' => $tpl['type']], $tpl);
        }
    }

    // ── Facture Professionnelle (favori / défaut) ─────────────────────────────

    private function factureProfessionnelle(): array
    {
        return [
            'name'       => 'Facture Professionnelle',
            'type'       => 'invoice',
            'is_default' => true,
            'settings'   => [
                'pageSize'     => 'A4',
                'fontFamily'   => 'Arial, Helvetica, sans-serif',
                'primaryColor' => '#0f172a',
                'textColor'    => '#1e293b',
                'bgColor'      => '#ffffff',
            ],
            'canvas' => [
                'sections' => [
                    // ── En-tête : émetteur + titre FACTURE ──
                    [
                        'columns'    => 2,
                        'gap'        => 24,
                        'background' => 'transparent',
                        'padding'    => '0',
                        'widgets'    => [
                            [
                                'type'  => 'info-grid',
                                'props' => [
                                    'title'   => 'KAYGOMRCAR',
                                    'columns' => 1,
                                    'fields'  => [
                                        ['label' => 'Adresse', 'value' => 'DHAR LHMAM RUE 3 N 43, Tanger'],
                                        ['label' => 'Téléphone', 'value' => '+212 660-180432'],
                                        ['label' => 'Téléphone fixe', 'value' => '05 39 36 89 10'],
                                        ['label' => 'ICE', 'value' => '003820390000046'],
                                        ['label' => 'RC', 'value' => '170243'],
                                    ],
                                ],
                            ],
                            [
                                'type'  => 'text',
                                'props' => [
                                    'content'  => '<span style="font-size:30px;font-weight:800;letter-spacing:.05em;">FACTURE</span><br><br>N° <strong>FA-{{reservation.id}}</strong><br>Date d\'émission : <strong>{{date.today}}</strong><br>Réf. réservation : {{reservation.id}}',
                                    'align'    => 'right',
                                    'fontSize' => '13px',
                                ],
                            ],
                        ],
                    ],
                    ['columns' => 1, 'gap' => 0, 'padding' => '0', 'widgets' => [['type' => 'divider', 'props' => []]]],
                    // ── Facturé à ──
                    [
                        'columns'    => 1,
                        'gap'        => 0,
                        'padding'    => '0',
                        'widgets'    => [
                            [
                                'type'  => 'info-grid',
                                'props' => [
                                    'title'   => 'Facturé à',
                                    'columns' => 2,
                                    'fields'  => [
                                        ['label' => 'Client', 'value' => '{{client.full_name}}'],
                                        ['label' => 'CIN / Passeport', 'value' => '{{client.cin}}'],
                                        ['label' => 'Téléphone', 'value' => '{{client.phone}}'],
                                        ['label' => 'Email', 'value' => '{{client.email}}'],
                                        ['label' => 'Adresse', 'value' => '{{client.address}}, {{client.city}}'],
                                    ],
                                ],
                            ],
                        ],
                    ],
                    ['columns' => 1, 'gap' => 0, 'padding' => '0', 'widgets' => [['type' => 'spacer', 'props' => ['height' => 12]]]],
                    // ── Détail de la prestation ──
                    [
                        'columns' => 1,
                        'gap'     => 0,
                        'padding' => '0',
                        'widgets' => [
                            [
                                'type'  => 'heading',
                                'props' => ['level' => 'h3', 'text' => 'Détail de la prestation', 'align' => 'left'],
                            ],
                            [
                                'type'  => 'table',
                                'props' => [
                                    'tableType' => 'custom',
                                    'headers'   => ['Désignation', 'Période', 'Qté (jours)', 'P.U. (MAD)', 'Total (MAD)'],
                                    'rows'      => [
                                        [
                                            'Location {{vehicle.brand}} {{vehicle.model}} ({{vehicle.registration_number}})',
                                            '{{reservation.start_date}} → {{reservation.end_date}}',
                                            '{{reservation.total_days}}',
                                            '{{reservation.price_per_day}}',
                                            '{{reservation.total_amount}}',
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                    // ── Récapitulatif paiements + Total ──
                    [
                        'columns' => 2,
                        'gap'     => 24,
                        'padding' => '0',
                        'widgets' => [
                            [
                                'type'  => 'info-grid',
                                'props' => [
                                    'title'   => 'Récapitulatif',
                                    'columns' => 2,
                                    'fields'  => [
                                        ['label' => 'Sous-total', 'value' => '{{reservation.total_amount}} MAD'],
                                        ['label' => 'Caution (non facturée)', 'value' => '{{reservation.deposit_amount}} MAD'],
                                        ['label' => 'Déjà réglé', 'value' => '{{payments.total_paid}} MAD'],
                                        ['label' => 'Reste à payer', 'value' => '{{payments.remaining}} MAD'],
                                    ],
                                ],
                            ],
                            [
                                'type'  => 'total-box',
                                'props' => [
                                    'label'   => 'Net à payer TTC',
                                    'value'   => '{{reservation.total_amount}}',
                                    'subtext' => '',
                                ],
                            ],
                        ],
                    ],
                    ['columns' => 1, 'gap' => 0, 'padding' => '0', 'widgets' => [['type' => 'spacer', 'props' => ['height' => 12]]]],
                    // ── Historique des paiements ──
                    [
                        'columns' => 1,
                        'gap'     => 0,
                        'padding' => '0',
                        'widgets' => [
                            [
                                'type'  => 'heading',
                                'props' => ['level' => 'h3', 'text' => 'Paiements reçus', 'align' => 'left'],
                            ],
                            [
                                'type'  => 'table',
                                'props' => ['tableType' => 'payments'],
                            ],
                        ],
                    ],
                    // ── Conditions / mentions légales ──
                    [
                        'columns'    => 1,
                        'gap'        => 0,
                        'background' => '#f8fafc',
                        'padding'    => '16px',
                        'widgets'    => [
                            [
                                'type'  => 'text',
                                'props' => [
                                    'content'  => '<strong>Conditions de règlement</strong> : Paiement à réception de la facture. En cas de retard, des pénalités peuvent être appliquées conformément à la réglementation en vigueur.<br>La caution n\'est pas incluse dans le montant facturé et sera restituée après vérification de l\'état du véhicule.<br>Merci de votre confiance.',
                                    'fontSize' => '11px',
                                    'color'    => '#64748b',
                                ],
                            ],
                        ],
                    ],
                    // ── Signature / cachet ──
                    [
                        'columns' => 2,
                        'gap'     => 48,
                        'padding' => '0',
                        'widgets' => [
                            ['type' => 'spacer', 'props' => ['height' => 0]],
                            [
                                'type'  => 'signature',
                                'props' => ['label' => 'Cachet & Signature', 'name' => 'KAYGOMRCAR'],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }

    // ── Facture Simple ────────────────────────────────────────────────────────

    private function factureSimple(): array
    {
        return [
            'name'       => 'Facture Simple',
            'type'       => 'invoice',
            'is_default' => false,
            'settings'   => [
                'pageSize'     => 'A4',
                'fontFamily'   => '\'Helvetica Neue\', Helvetica, sans-serif',
                'primaryColor' => '#2563eb',
                'textColor'    => '#374151',
                'bgColor'      => '#ffffff',
            ],
            'canvas' => [
                'sections' => [
                    [
                        'columns' => 2,
                        'gap'     => 24,
                        'padding' => '0',
                        'widgets' => [
                            [
                                'type'  => 'heading',
                                'props' => [
                                    'level'    => 'h1',
                                    'text'     => 'FACTURE',
                                    'align'    => 'left',
                                    'fontSize' => '28px',
                                ],
                            ],
                            [
                                'type'  => 'text',
                                'props' => [
                                    'content'  => 'N° FA-{{reservation.id}}<br>{{date.today}}',
                                    'align'    => 'right',
                                    'fontSize' => '13px',
                                ],
                            ],
                        ],
                    ],
                    ['columns' => 1, 'gap' => 0, 'padding' => '0', 'widgets' => [['type' => 'divider', 'props' => []]]],
                    [
                        'columns' => 2,
                        'gap'     => 24,
                        'padding' => '0',
                        'widgets' => [
                            [
                                'type'  => 'info-grid',
                                'props' => [
                                    'title'   => 'Émetteur',
                                    'columns' => 1,
                                    'fields'  => [
                                        ['label' => 'Société', 'value' => 'KAYGOMRCAR'],
                                        ['label' => 'Adresse', 'value' => 'DHAR LHMAM RUE 3 N 43, Tanger'],
                                        ['label' => 'Téléphone', 'value' => '+212 660-180432'],
                                        ['label' => 'Téléphone fixe', 'value' => '05 39 36 89 10'],
                                        ['label' => 'ICE', 'value' => '003820390000046'],
                                        ['label' => 'RC', 'value' => '170243'],
                                    ],
                                ],
                            ],
                            [
                                'type'  => 'info-grid',
                                'props' => [
                                    'title'   => 'Client',
                                    'columns' => 1,
                                    'fields'  => [
                                        ['label' => 'Nom', 'value' => '{{client.full_name}}'],
                                        ['label' => 'Tél.', 'value' => '{{client.phone}}'],
                                    ],
                                ],
                            ],
                        ],
                    ],
                    ['columns' => 1, 'gap' => 0, 'padding' => '0', 'widgets' => [['type' => 'spacer', 'props' => ['height' => 8]]]],
                    [
                        'columns' => 1,
                        'gap'     => 0,
                        'padding' => '0',
                        'widgets' => [
                            [
                                'type'  => 'table',
                                'props' => [
                                    'tableType' => 'custom',
                                    'headers'   => ['Désignation', 'Jours', 'P.U.', 'Total'],
                                    'rows'      => [
                                        [
                                            'Location {{vehicle.brand}} {{vehicle.model}}',
                                            '{{reservation.total_days}}',
                                            '{{reservation.price_per_day}}',
                                            '{{reservation.total_amount}}',
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                    ['columns' => 1, 'gap' => 0, 'padding' => '0', 'widgets' => [['type' => 'spacer', 'props' => ['height' => 8]]]],
                    [
                        'columns' => 1,
                        'gap'     => 0,
                        'padding' => '0',
                        'widgets' => [
                            [
                                'type'  => 'total-box',
                                'props' => [
                                    'label'   => 'Total à payer',
                                    'value'   => '{{reservation.total_amount}}',
                                    'subtext' => '',
                                ],
                            ],
                        ],
                    ],
                    ['columns' => 1, 'gap' => 0, 'padding' => '0', 'widgets' => [['type' => 'spacer', 'props' => ['height' => 8]]]],
                    [
                        'columns' => 1,
                        'gap'     => 0,
                        'padding' => '0',
                        'widgets' => [
                            [
                                'type'  => 'text',
                                'props' => [
                                    'content'  => 'Reste à payer : <strong>{{payments.remaining}} MAD</strong> — Merci de votre confiance.',
                                    'fontSize' => '12px',
                                    'color'    => '#6b7280',
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }
}
