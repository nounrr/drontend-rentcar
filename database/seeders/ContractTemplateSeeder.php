<?php

namespace Database\Seeders;

use App\Models\DocumentTemplate;
use Illuminate\Database\Seeder;

class ContractTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            $this->templateClassique(),
            $this->templateProfessionnel(),
            $this->templateMinimaliste(),
        ];

        foreach ($templates as $tpl) {
            DocumentTemplate::firstOrCreate(['name' => $tpl['name'], 'type' => $tpl['type']], $tpl);
        }
    }

    // ── Template 1 : Contrat Classique ────────────────────────────────────────

    private function templateClassique(): array
    {
        return [
            'name'       => 'Contrat Classique',
            'type'       => 'contract',
            'is_default' => false,
            'settings'   => [
                'pageSize'     => 'A4',
                'fontFamily'   => 'Arial, sans-serif',
                'primaryColor' => '#1d4ed8',
                'textColor'    => '#111827',
                'bgColor'      => '#ffffff',
            ],
            'canvas' => [
                'sections' => [
                    // ── En-tête ──
                    [
                        'columns'    => 2,
                        'gap'        => 24,
                        'background' => 'transparent',
                        'padding'    => '0',
                        'widgets'    => [
                            [
                                'type'  => 'heading',
                                'props' => [
                                    'level'    => 'h1',
                                    'text'     => 'CONTRAT DE LOCATION DE VÉHICULE',
                                    'align'    => 'left',
                                    'fontSize' => '20px',
                                ],
                            ],
                            [
                                'type'  => 'text',
                                'props' => [
                                    'content'  => 'N° Réservation : <strong>{{reservation.id}}</strong><br>Date : {{date.today}}',
                                    'align'    => 'right',
                                    'fontSize' => '13px',
                                ],
                            ],
                        ],
                    ],
                    // ── Divider ──
                    [
                        'columns' => 1,
                        'gap'     => 0,
                        'padding' => '0',
                        'widgets' => [['type' => 'divider', 'props' => []]],
                    ],
                    // ── Parties ──
                    [
                        'columns' => 2,
                        'gap'     => 24,
                        'padding' => '0',
                        'widgets' => [
                            [
                                'type'  => 'info-grid',
                                'props' => [
                                    'title'   => 'Le Bailleur',
                                    'columns' => 1,
                                    'fields'  => [
                                        ['label' => 'Société', 'value' => 'RentFlow Car Rental'],
                                        ['label' => 'Adresse', 'value' => 'Casablanca, Maroc'],
                                        ['label' => 'Téléphone', 'value' => '+212 6 00 00 00 00'],
                                        ['label' => 'Email', 'value' => 'contact@rentflow.ma'],
                                    ],
                                ],
                            ],
                            [
                                'type'  => 'info-grid',
                                'props' => [
                                    'title'   => 'Le Locataire',
                                    'columns' => 1,
                                    'fields'  => [
                                        ['label' => 'Nom complet', 'value' => '{{client.full_name}}'],
                                        ['label' => 'CIN / Passeport', 'value' => '{{client.cin}}'],
                                        ['label' => 'Permis de conduire', 'value' => '{{client.driving_license_number}}'],
                                        ['label' => 'Téléphone', 'value' => '{{client.phone}}'],
                                        ['label' => 'Email', 'value' => '{{client.email}}'],
                                        ['label' => 'Adresse', 'value' => '{{client.address}}, {{client.city}}'],
                                    ],
                                ],
                            ],
                        ],
                    ],
                    // ── Véhicule ──
                    [
                        'columns' => 1,
                        'gap'     => 0,
                        'padding' => '0',
                        'widgets' => [
                            [
                                'type'  => 'info-grid',
                                'props' => [
                                    'title'   => 'Véhicule loué',
                                    'columns' => 3,
                                    'fields'  => [
                                        ['label' => 'Marque', 'value' => '{{vehicle.brand}}'],
                                        ['label' => 'Modèle', 'value' => '{{vehicle.model}}'],
                                        ['label' => 'Année', 'value' => '{{vehicle.year}}'],
                                        ['label' => 'Couleur', 'value' => '{{vehicle.color}}'],
                                        ['label' => 'Immatriculation', 'value' => '{{vehicle.registration_number}}'],
                                    ],
                                ],
                            ],
                        ],
                    ],
                    // ── Période ──
                    [
                        'columns' => 1,
                        'gap'     => 0,
                        'padding' => '0',
                        'widgets' => [
                            [
                                'type'  => 'info-grid',
                                'props' => [
                                    'title'   => 'Période de location',
                                    'columns' => 3,
                                    'fields'  => [
                                        ['label' => 'Date de départ', 'value' => '{{reservation.start_date}}'],
                                        ['label' => 'Date de retour', 'value' => '{{reservation.end_date}}'],
                                        ['label' => 'Durée', 'value' => '{{reservation.total_days}} jour(s)'],
                                        ['label' => 'Lieu de départ', 'value' => '{{reservation.pickup_location}}'],
                                        ['label' => 'Lieu de retour', 'value' => '{{reservation.return_location}}'],
                                        ['label' => 'Prix / jour', 'value' => '{{reservation.price_per_day}} MAD'],
                                    ],
                                ],
                            ],
                        ],
                    ],
                    // ── Montant ──
                    [
                        'columns' => 2,
                        'gap'     => 24,
                        'padding' => '0',
                        'widgets' => [
                            [
                                'type'  => 'info-grid',
                                'props' => [
                                    'title'   => 'Paiements',
                                    'columns' => 2,
                                    'fields'  => [
                                        ['label' => 'Montant total', 'value' => '{{reservation.total_amount}} MAD'],
                                        ['label' => 'Caution', 'value' => '{{reservation.deposit_amount}} MAD'],
                                        ['label' => 'Déjà payé', 'value' => '{{payments.total_paid}} MAD'],
                                        ['label' => 'Reste à payer', 'value' => '{{payments.remaining}} MAD'],
                                    ],
                                ],
                            ],
                            [
                                'type'  => 'total-box',
                                'props' => [
                                    'label'   => 'Montant Total du Contrat',
                                    'value'   => '{{reservation.total_amount}}',
                                    'subtext' => '',
                                ],
                            ],
                        ],
                    ],
                    // ── Conditions ──
                    [
                        'columns' => 1,
                        'gap'     => 0,
                        'padding' => '0',
                        'widgets' => [
                            [
                                'type'  => 'heading',
                                'props' => ['level' => 'h3', 'text' => 'Conditions générales', 'align' => 'left'],
                            ],
                            [
                                'type'  => 'text',
                                'props' => [
                                    'content'  => '1. Le locataire s\'engage à utiliser le véhicule conformément au code de la route en vigueur au Maroc.<br>2. Toute infraction au code de la route est à la charge exclusive du locataire.<br>3. Le véhicule doit être restitué dans l\'état dans lequel il a été remis, plein de carburant.<br>4. En cas d\'accident, le locataire doit informer immédiatement la société et remplir un constat amiable.<br>5. Il est formellement interdit de sous-louer le véhicule ou de le faire conduire par une personne non mentionnée au contrat.<br>6. La caution sera restituée après vérification de l\'état du véhicule à la remise des clés.',
                                    'fontSize' => '12px',
                                ],
                            ],
                        ],
                    ],
                    // ── Signatures ──
                    [
                        'columns' => 2,
                        'gap'     => 48,
                        'padding' => '0',
                        'widgets' => [
                            [
                                'type'  => 'signature',
                                'props' => ['label' => 'Signature du Bailleur', 'name' => 'RentFlow Car Rental'],
                            ],
                            [
                                'type'  => 'signature',
                                'props' => ['label' => 'Signature du Locataire', 'name' => '{{client.full_name}}'],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }

    // ── Template 2 : Contrat Professionnel ───────────────────────────────────

    private function templateProfessionnel(): array
    {
        return [
            'name'       => 'Contrat Professionnel',
            'type'       => 'contract',
            'is_default' => true,
            'settings'   => [
                'pageSize'     => 'A4',
                'fontFamily'   => 'Georgia, serif',
                'primaryColor' => '#0f172a',
                'textColor'    => '#1e293b',
                'bgColor'      => '#ffffff',
            ],
            'canvas' => [
                'sections' => [
                    // ── En-tête avec logo ──
                    [
                        'columns'    => 1,
                        'gap'        => 0,
                        'background' => '#0f172a',
                        'padding'    => '20px 24px',
                        'widgets'    => [
                            [
                                'type'  => 'heading',
                                'props' => [
                                    'level'    => 'h1',
                                    'text'     => 'RENTFLOW — CONTRAT DE LOCATION',
                                    'align'    => 'center',
                                    'color'    => '#ffffff',
                                    'fontSize' => '18px',
                                ],
                            ],
                            [
                                'type'  => 'text',
                                'props' => [
                                    'content'  => 'Réf : {{reservation.id}} &nbsp;|&nbsp; Établi le {{date.today}}',
                                    'align'    => 'center',
                                    'fontSize' => '12px',
                                    'color'    => '#94a3b8',
                                ],
                            ],
                        ],
                    ],
                    // ── Spacer ──
                    [
                        'columns' => 1,
                        'gap'     => 0,
                        'padding' => '0',
                        'widgets' => [['type' => 'spacer', 'props' => ['height' => 20]]],
                    ],
                    // ── Parties ──
                    [
                        'columns'    => 2,
                        'gap'        => 16,
                        'background' => '#f8fafc',
                        'padding'    => '16px',
                        'widgets'    => [
                            [
                                'type'  => 'info-grid',
                                'props' => [
                                    'title'   => 'Société Bailleresse',
                                    'columns' => 1,
                                    'fields'  => [
                                        ['label' => 'Raison sociale', 'value' => 'RentFlow Car Rental'],
                                        ['label' => 'Adresse', 'value' => 'Casablanca, Maroc'],
                                        ['label' => 'Tél.', 'value' => '+212 6 00 00 00 00'],
                                    ],
                                ],
                            ],
                            [
                                'type'  => 'info-grid',
                                'props' => [
                                    'title'   => 'Locataire',
                                    'columns' => 1,
                                    'fields'  => [
                                        ['label' => 'Nom', 'value' => '{{client.full_name}}'],
                                        ['label' => 'Nationalité', 'value' => '{{client.nationality}}'],
                                        ['label' => 'CIN / Passeport', 'value' => '{{client.cin}} / {{client.passport}}'],
                                        ['label' => 'Permis', 'value' => '{{client.driving_license_number}}'],
                                        ['label' => 'Tél.', 'value' => '{{client.phone}}'],
                                        ['label' => 'Email', 'value' => '{{client.email}}'],
                                    ],
                                ],
                            ],
                        ],
                    ],
                    // ── Spacer ──
                    [
                        'columns' => 1,
                        'gap'     => 0,
                        'padding' => '0',
                        'widgets' => [['type' => 'spacer', 'props' => ['height' => 16]]],
                    ],
                    // ── Véhicule + Tarif ──
                    [
                        'columns' => 2,
                        'gap'     => 16,
                        'padding' => '0',
                        'widgets' => [
                            [
                                'type'  => 'info-grid',
                                'props' => [
                                    'title'   => 'Véhicule',
                                    'columns' => 2,
                                    'fields'  => [
                                        ['label' => 'Marque / Modèle', 'value' => '{{vehicle.brand}} {{vehicle.model}}'],
                                        ['label' => 'Immat.', 'value' => '{{vehicle.registration_number}}'],
                                        ['label' => 'Année', 'value' => '{{vehicle.year}}'],
                                        ['label' => 'Couleur', 'value' => '{{vehicle.color}}'],
                                    ],
                                ],
                            ],
                            [
                                'type'  => 'info-grid',
                                'props' => [
                                    'title'   => 'Tarification',
                                    'columns' => 1,
                                    'fields'  => [
                                        ['label' => 'Départ', 'value' => '{{reservation.start_date}} {{reservation.pickup_time}}'],
                                        ['label' => 'Retour', 'value' => '{{reservation.end_date}} {{reservation.return_time}}'],
                                        ['label' => 'Durée', 'value' => '{{reservation.total_days}} jour(s)'],
                                        ['label' => 'Prix/jour', 'value' => '{{reservation.price_per_day}} MAD'],
                                        ['label' => 'Caution', 'value' => '{{reservation.deposit_amount}} MAD'],
                                    ],
                                ],
                            ],
                        ],
                    ],
                    // ── Total ──
                    [
                        'columns' => 1,
                        'gap'     => 0,
                        'padding' => '0',
                        'widgets' => [
                            [
                                'type'  => 'total-box',
                                'props' => [
                                    'label'   => 'Montant Total TTC',
                                    'value'   => '{{reservation.total_amount}}',
                                    'subtext' => '',
                                ],
                            ],
                        ],
                    ],
                    // ── Tableau des paiements ──
                    [
                        'columns' => 1,
                        'gap'     => 0,
                        'padding' => '0',
                        'widgets' => [
                            [
                                'type'  => 'heading',
                                'props' => ['level' => 'h3', 'text' => 'Historique des paiements', 'align' => 'left'],
                            ],
                            [
                                'type'  => 'table',
                                'props' => ['tableType' => 'payments'],
                            ],
                        ],
                    ],
                    // ── Clauses ──
                    [
                        'columns'    => 1,
                        'gap'        => 0,
                        'background' => '#f8fafc',
                        'padding'    => '16px',
                        'widgets'    => [
                            [
                                'type'  => 'heading',
                                'props' => ['level' => 'h3', 'text' => 'Clauses contractuelles', 'align' => 'left'],
                            ],
                            [
                                'type'  => 'text',
                                'props' => [
                                    'content'  => '<strong>Art. 1 — Utilisation</strong> : Le locataire s\'engage à utiliser le véhicule exclusivement à des fins personnelles et conformément aux lois en vigueur.<br><strong>Art. 2 — Carburant</strong> : Le véhicule est remis et doit être restitué avec le même niveau de carburant.<br><strong>Art. 3 — Sinistres</strong> : En cas de sinistre, vol ou accident, le locataire s\'oblige à prévenir la société sous 24 h et à établir un constat amiable.<br><strong>Art. 4 — Responsabilité</strong> : Toute contravention ou dommage causé à un tiers engage la responsabilité exclusive du locataire.<br><strong>Art. 5 — Restitution</strong> : Le véhicule doit être rendu en parfait état de propreté, intérieure et extérieure, à la date et au lieu convenus.<br><strong>Art. 6 — Caution</strong> : La caution de {{reservation.deposit_amount}} MAD sera débloquée dans les 48 h suivant la restitution du véhicule, sous réserve d\'absence de dommage.',
                                    'fontSize' => '12px',
                                ],
                            ],
                        ],
                    ],
                    // ── Notes ──
                    [
                        'columns' => 1,
                        'gap'     => 0,
                        'padding' => '0',
                        'widgets' => [
                            [
                                'type'  => 'heading',
                                'props' => ['level' => 'h3', 'text' => 'Observations', 'align' => 'left'],
                            ],
                            [
                                'type'  => 'text',
                                'props' => ['content' => '{{reservation.notes}}', 'fontSize' => '13px'],
                            ],
                        ],
                    ],
                    // ── Signatures ──
                    [
                        'columns' => 3,
                        'gap'     => 24,
                        'padding' => '0',
                        'widgets' => [
                            [
                                'type'  => 'signature',
                                'props' => ['label' => 'Signature du Bailleur', 'name' => 'RentFlow Car Rental'],
                            ],
                            ['type' => 'spacer', 'props' => ['height' => 0]],
                            [
                                'type'  => 'signature',
                                'props' => ['label' => 'Signature du Locataire', 'name' => '{{client.full_name}}'],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }

    // ── Template 3 : Contrat Minimaliste ─────────────────────────────────────

    private function templateMinimaliste(): array
    {
        return [
            'name'       => 'Contrat Minimaliste',
            'type'       => 'contract',
            'is_default' => false,
            'settings'   => [
                'pageSize'     => 'A4',
                'fontFamily'   => '\'Helvetica Neue\', Helvetica, sans-serif',
                'primaryColor' => '#16a34a',
                'textColor'    => '#374151',
                'bgColor'      => '#ffffff',
            ],
            'canvas' => [
                'sections' => [
                    // ── Titre ──
                    [
                        'columns' => 1,
                        'gap'     => 0,
                        'padding' => '0 0 8px 0',
                        'widgets' => [
                            [
                                'type'  => 'heading',
                                'props' => [
                                    'level'    => 'h1',
                                    'text'     => 'Contrat de Location',
                                    'align'    => 'center',
                                    'fontSize' => '26px',
                                ],
                            ],
                            [
                                'type'  => 'text',
                                'props' => [
                                    'content'  => '{{date.today}} — Réf. {{reservation.id}}',
                                    'align'    => 'center',
                                    'fontSize' => '12px',
                                    'color'    => '#9ca3af',
                                ],
                            ],
                        ],
                    ],
                    ['columns' => 1, 'gap' => 0, 'padding' => '0', 'widgets' => [['type' => 'divider', 'props' => []]]],
                    // ── Résumé compact ──
                    [
                        'columns' => 1,
                        'gap'     => 0,
                        'padding' => '0',
                        'widgets' => [
                            [
                                'type'  => 'info-grid',
                                'props' => [
                                    'title'   => '',
                                    'columns' => 4,
                                    'fields'  => [
                                        ['label' => 'Locataire', 'value' => '{{client.full_name}}'],
                                        ['label' => 'CIN', 'value' => '{{client.cin}}'],
                                        ['label' => 'Tél.', 'value' => '{{client.phone}}'],
                                        ['label' => 'Permis', 'value' => '{{client.driving_license_number}}'],
                                        ['label' => 'Véhicule', 'value' => '{{vehicle.brand}} {{vehicle.model}}'],
                                        ['label' => 'Immat.', 'value' => '{{vehicle.registration_number}}'],
                                        ['label' => 'Départ', 'value' => '{{reservation.start_date}}'],
                                        ['label' => 'Retour', 'value' => '{{reservation.end_date}}'],
                                    ],
                                ],
                            ],
                        ],
                    ],
                    ['columns' => 1, 'gap' => 0, 'padding' => '0', 'widgets' => [['type' => 'spacer', 'props' => ['height' => 8]]]],
                    // ── Total ──
                    [
                        'columns' => 1,
                        'gap'     => 0,
                        'padding' => '0',
                        'widgets' => [
                            [
                                'type'  => 'total-box',
                                'props' => [
                                    'label'   => 'Montant total — {{reservation.total_days}} jour(s) × {{reservation.price_per_day}} MAD',
                                    'value'   => '{{reservation.total_amount}}',
                                    'subtext' => '',
                                ],
                            ],
                        ],
                    ],
                    ['columns' => 1, 'gap' => 0, 'padding' => '0', 'widgets' => [['type' => 'spacer', 'props' => ['height' => 8]]]],
                    // ── Conditions résumées ──
                    [
                        'columns' => 1,
                        'gap'     => 0,
                        'padding' => '0',
                        'widgets' => [
                            [
                                'type'  => 'text',
                                'props' => [
                                    'content'  => 'Le locataire reconnaît avoir pris connaissance et accepté les conditions générales de location. Le véhicule est restitué en bon état, plein de carburant, à la date et au lieu convenus. Toute infraction ou dommage engage la responsabilité exclusive du locataire. Caution : <strong>{{reservation.deposit_amount}} MAD</strong>.',
                                    'fontSize' => '12px',
                                    'color'    => '#6b7280',
                                ],
                            ],
                        ],
                    ],
                    ['columns' => 1, 'gap' => 0, 'padding' => '0', 'widgets' => [['type' => 'divider', 'props' => []]]],
                    // ── Signatures ──
                    [
                        'columns' => 2,
                        'gap'     => 64,
                        'padding' => '0',
                        'widgets' => [
                            [
                                'type'  => 'signature',
                                'props' => ['label' => 'Le Bailleur', 'name' => 'RentFlow Car Rental'],
                            ],
                            [
                                'type'  => 'signature',
                                'props' => ['label' => 'Le Locataire', 'name' => '{{client.full_name}}'],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }
}
