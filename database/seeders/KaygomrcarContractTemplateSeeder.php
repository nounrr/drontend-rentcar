<?php

namespace Database\Seeders;

use App\Models\DocumentTemplate;
use Illuminate\Database\Seeder;

class KaygomrcarContractTemplateSeeder extends Seeder
{
    public const TEMPLATE_NAME = 'Contrat KAYGOMRCAR - Bilingue';

    public function run(): void
    {
        DocumentTemplate::where('type', 'contract')->update(['is_default' => false]);

        DocumentTemplate::updateOrCreate(
            [
                'name' => self::TEMPLATE_NAME,
                'type' => 'contract',
            ],
            [
                'is_default' => true,
                'settings' => $this->settings(),
                'canvas' => $this->canvas(),
            ],
        );
    }

    private function settings(): array
    {
        return [
            'pageSize' => 'A4',
            'fontFamily' => 'Arial, Tahoma, sans-serif',
            'primaryColor' => '#a62d22',
            'textColor' => '#202020',
            'bgColor' => '#ffffff',
            'bodyPadding' => '22px 28px',
            'pageMargin' => '7mm',
            'bodyLineHeight' => '1.5',
            'footerHeight' => '32px',
            'printBottomMargin' => '18mm',
            'footerPrintBottom' => '-38px',
            'sectionSpacing' => '9px',
            'widgetSpacing' => '0',
            'tableCellPadding' => '6px 8px',
            'tableFontSize' => '9.5px',
        ];
    }

    private function canvas(): array
    {
        return [
            'sections' => [
                $this->section('contract-header', 2, [
                    $this->widget('contract-logo', 'image', [
                        'src' => '/backend/public/logo.png',
                        'alt' => 'KAYGOMRCAR - Location de voitures',
                        'width' => '190px',
                        'align' => 'left',
                    ], 0),
                    $this->widget('company-details', 'text', [
                        'content' => '<strong style="font-size:16px;color:#a62d22;">KAYGOMRCAR</strong><br><strong style="color:#d7a314;">Location de voitures</strong><br>Adresse : DHAR LHMAM RUE 3 N 43, Tanger<br>Mobile : +212 660-180432<br>Tél. fixe : 05 39 36 89 10<br>ICE : 003820390000046<br>RC : 170243',
                        'align' => 'right',
                        'fontSize' => '9.5px',
                        'lineHeight' => '1.35',
                    ], 1),
                ], 18),

                $this->titleBar(
                    'contract-title',
                    'CONTRAT DE LOCATION',
                    '<span dir="rtl">عقد كراء السيارة</span>',
                ),

                $this->section('contract-reference', 2, [
                    $this->widget('contract-number', 'text', [
                        'content' => '<strong>Contrat n° :</strong> KGM-{{date.year}}-{{reservation.id}}<br><strong>Date :</strong> {{date.today}}',
                        'align' => 'left',
                        'fontSize' => '10px',
                        'lineHeight' => '1.35',
                    ], 0),
                    $this->widget('contract-intro', 'text', [
                        'content' => '<span dir="rtl">يلتزم المكتري بالمحافظة على السيارة واحترام شروط هذا العقد طوال مدة الكراء.</span><br>Le locataire s’engage à préserver le véhicule et à respecter les conditions du présent contrat pendant toute la durée de location.',
                        'align' => 'right',
                        'fontSize' => '9px',
                        'lineHeight' => '1.35',
                    ], 1),
                ], 14),

                $this->titleBar(
                    'customer-title',
                    'RENSEIGNEMENTS RELATIFS AU LOCATAIRE',
                    '<span dir="rtl">معلومات خاصة بالمكتري / السائق</span>',
                ),

                $this->section('customer-details', 1, [
                    $this->widget('customer-table', 'table', [
                        'tableType' => 'custom',
                        'headers' => [],
                        'rows' => [
                            ['<strong>Nom complet</strong>', '{{client.full_name}}', '<strong dir="rtl">الاسم الكامل</strong>'],
                            ['<strong>Nationalité</strong>', '{{client.nationality}}', '<strong dir="rtl">الجنسية</strong>'],
                            ['<strong>Adresse</strong>', '{{client.address}}, {{client.city}}', '<strong dir="rtl">العنوان</strong>'],
                            ['<strong>N° Téléphone</strong>', '{{client.phone}}', '<strong dir="rtl">رقم الهاتف</strong>'],
                            ['<strong>CIN / Passeport</strong>', '{{client.cin}} {{client.passport}}', '<strong dir="rtl">البطاقة الوطنية / جواز السفر</strong>'],
                            ['<strong>Permis de conduire n°</strong>', '{{client.driving_license_number}}', '<strong dir="rtl">رقم رخصة السياقة</strong>'],
                            ['<strong>Permis délivré le</strong>', '{{client.driving_license_issued_at}}', '<strong dir="rtl">تاريخ إصدار الرخصة</strong>'],
                        ],
                    ]),
                ], 0),

                $this->titleBar(
                    'vehicle-title',
                    'RENSEIGNEMENTS RELATIFS AU VÉHICULE',
                    '<span dir="rtl">معلومات خاصة بالسيارة</span>',
                ),

                $this->section('vehicle-details', 1, [
                    $this->widget('vehicle-table', 'table', [
                        'tableType' => 'custom',
                        'headers' => [
                            'Marque / Modèle<br><span dir="rtl">نوع السيارة</span>',
                            'Immatriculation<br><span dir="rtl">رقم التسجيل</span>',
                            'Lieu de livraison<br><span dir="rtl">مكان التسليم</span>',
                        ],
                        'rows' => [[
                            '{{vehicle.brand}} {{vehicle.model}}',
                            '{{vehicle.registration_number}}',
                            '{{reservation.pickup_location}}',
                        ]],
                    ]),
                ], 0),

                $this->section('rental-details', 1, [
                    $this->widget('rental-table', 'table', [
                        'tableType' => 'custom',
                        'headers' => [
                            'Départ / <span dir="rtl">الذهاب</span>',
                            'Retour / <span dir="rtl">الرجوع</span>',
                            'Prix location / <span dir="rtl">الثمن</span>',
                            'Caution / <span dir="rtl">الضمانة</span>',
                            'Avance / Acompte',
                        ],
                        'rows' => [[
                            '{{reservation.start_date}} - {{reservation.pickup_time}}',
                            '{{reservation.end_date}} - {{reservation.return_time}}',
                            '{{reservation.total_amount}} MAD',
                            '{{reservation.guarantee_amount}} MAD',
                            '{{reservation.deposit_amount}} MAD',
                        ]],
                    ]),
                ], 0),

                $this->section('contract-acceptance', 2, [
                    $this->widget('acceptance-fr', 'text', [
                        'content' => 'Je déclare avoir pris connaissance de l’état du véhicule et des conditions générales de location. Le véhicule doit être rendu à la date et au lieu convenus, dans l’état où il a été remis.',
                        'align' => 'left',
                        'fontSize' => '9px',
                        'lineHeight' => '1.35',
                    ], 0),
                    $this->widget('acceptance-ar', 'text', [
                        'content' => '<span dir="rtl">أقر بأني اطلعت على حالة السيارة وعلى الشروط العامة للكراء، وألتزم بإرجاع السيارة في التاريخ والمكان المتفق عليهما وبنفس الحالة التي تسلمتها بها.</span>',
                        'align' => 'right',
                        'fontSize' => '9px',
                        'lineHeight' => '1.5',
                    ], 1),
                ], 18, '#fafafa', '7px'),

                $this->section('signatures', 2, [
                    $this->widget('company-signature', 'signature', [
                        'label' => 'Cachet et signature de la société',
                        'name' => 'KAYGOMRCAR',
                    ], 0),
                    $this->widget('customer-signature', 'signature', [
                        'label' => 'Signature du locataire / إمضاء المكتري',
                        'name' => '{{client.full_name}}',
                    ], 1),
                ], 52),

                $this->section('contract-footer', 1, [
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

    private function titleBar(string $id, string $french, string $arabic): array
    {
        return $this->section($id, 2, [
            $this->widget($id.'-fr', 'text', [
                'content' => '<strong>'.$french.'</strong>',
                'align' => 'left',
                'fontSize' => '10px',
                'color' => '#ffffff',
            ], 0),
            $this->widget($id.'-ar', 'text', [
                'content' => '<strong>'.$arabic.'</strong>',
                'align' => 'right',
                'fontSize' => '11px',
                'color' => '#ffffff',
            ], 1),
        ], 10, '#a62d22', '5px 9px');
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
