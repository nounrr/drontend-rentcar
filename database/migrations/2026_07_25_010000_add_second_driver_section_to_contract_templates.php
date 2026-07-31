<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Ajoute au contrat un bloc "deuxieme conducteur" calque sur le bloc locataire.
 * Le bloc reste dans le document meme sans deuxieme conducteur : les variables
 * `second_driver.*` sont alors rendues vides par le moteur de template.
 */
return new class extends Migration
{
    private const TITLE_SECTION_ID = 'second-driver-title';

    private const DETAILS_SECTION_ID = 'second-driver-details';

    public function up(): void
    {
        $this->eachContractCanvas(function (array $canvas): ?array {
            $sections = $canvas['sections'] ?? null;

            if (! is_array($sections)) {
                return null;
            }

            // Idempotence : ne pas dupliquer le bloc si la migration a deja tourne.
            foreach ($sections as $section) {
                if (($section['id'] ?? null) === self::DETAILS_SECTION_ID) {
                    return null;
                }
            }

            // Contrat bilingue KAYGOMRCAR : tableau a trois colonnes FR / valeur / AR.
            $anchor = $this->indexOf($sections, 'customer-details');

            if ($anchor !== null) {
                array_splice($sections, $anchor + 1, 0, [
                    $this->titleSection(),
                    $this->detailsSection(),
                ]);

                $canvas['sections'] = $sections;

                return $canvas;
            }

            // Contrats generiques : bloc "Locataire" rendu via un widget info-grid.
            $anchor = $this->indexOfLesseeGrid($sections);

            if ($anchor === null) {
                return null;
            }

            array_splice($sections, $anchor + 1, 0, [$this->infoGridSection()]);

            $canvas['sections'] = $sections;

            return $canvas;
        });
    }

    public function down(): void
    {
        $this->eachContractCanvas(function (array $canvas): ?array {
            $sections = $canvas['sections'] ?? null;

            if (! is_array($sections)) {
                return null;
            }

            $filtered = array_values(array_filter(
                $sections,
                fn ($section) => ! in_array(
                    $section['id'] ?? null,
                    [self::TITLE_SECTION_ID, self::DETAILS_SECTION_ID],
                    true,
                ),
            ));

            if (count($filtered) === count($sections)) {
                return null;
            }

            $canvas['sections'] = $filtered;

            return $canvas;
        });
    }

    /**
     * @param  callable(array): ?array  $mutate  Retourne le canvas modifie, ou null si rien a faire.
     */
    private function eachContractCanvas(callable $mutate): void
    {
        DB::table('document_templates')
            ->where('type', 'contract')
            ->orderBy('id')
            ->get(['id', 'canvas'])
            ->each(function ($template) use ($mutate) {
                $canvas = json_decode($template->canvas, true);

                if (! is_array($canvas)) {
                    return;
                }

                $updated = $mutate($canvas);

                if ($updated === null) {
                    return;
                }

                DB::table('document_templates')
                    ->where('id', $template->id)
                    ->update(['canvas' => json_encode($updated, JSON_UNESCAPED_UNICODE)]);
            });
    }

    /**
     * @param  array<int, mixed>  $sections
     */
    private function indexOf(array $sections, string $id): ?int
    {
        foreach ($sections as $index => $section) {
            if (($section['id'] ?? null) === $id) {
                return $index;
            }
        }

        return null;
    }

    /**
     * Repere la section contenant le bloc "Locataire" des contrats generiques.
     *
     * @param  array<int, mixed>  $sections
     */
    private function indexOfLesseeGrid(array $sections): ?int
    {
        foreach ($sections as $index => $section) {
            foreach (($section['widgets'] ?? []) as $widget) {
                if (($widget['type'] ?? null) !== 'info-grid') {
                    continue;
                }

                $title = $widget['props']['title'] ?? '';

                if (is_string($title) && str_contains(mb_strtolower($title), 'locataire')) {
                    return $index;
                }

                // Contrat minimaliste : "Locataire" est un libelle de champ, pas un titre de bloc.
                foreach (($widget['props']['fields'] ?? []) as $field) {
                    $label = $field['label'] ?? '';

                    if (is_string($label) && str_contains(mb_strtolower($label), 'locataire')) {
                        return $index;
                    }
                }
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function infoGridSection(): array
    {
        return [
            'id' => self::DETAILS_SECTION_ID,
            'gap' => 16,
            'columns' => 1,
            'padding' => '0',
            'background' => 'transparent',
            'widgets' => [
                [
                    'id' => 'second-driver-grid',
                    'type' => 'info-grid',
                    'colIndex' => 0,
                    'props' => [
                        'title' => 'Deuxième conducteur',
                        'columns' => 2,
                        'fields' => [
                            ['label' => 'Nom complet', 'value' => '{{second_driver.full_name}}'],
                            ['label' => 'Téléphone', 'value' => '{{second_driver.phone}}'],
                            ['label' => 'Adresse', 'value' => '{{second_driver.address}}, {{second_driver.city}}'],
                            ['label' => 'Nationalité', 'value' => '{{second_driver.nationality}}'],
                            ['label' => 'CIN / Passeport', 'value' => '{{second_driver.cin}} {{second_driver.passport}}'],
                            ['label' => 'Permis n°', 'value' => '{{second_driver.driving_license_number}}'],
                            ['label' => 'Permis délivré le', 'value' => '{{second_driver.driving_license_issued_at}}'],
                            ['label' => 'Permis expire le', 'value' => '{{second_driver.driving_license_expires_at}}'],
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function titleSection(): array
    {
        return [
            'id' => self::TITLE_SECTION_ID,
            'gap' => 10,
            'columns' => 2,
            'padding' => '5px 9px',
            'background' => '#a62d22',
            'widgets' => [
                [
                    'id' => 'second-driver-title-fr',
                    'type' => 'text',
                    'colIndex' => 0,
                    'props' => [
                        'align' => 'left',
                        'color' => '#ffffff',
                        'content' => '<strong>RENSEIGNEMENTS RELATIFS AU DEUXIÈME CONDUCTEUR</strong>',
                        'fontSize' => '10px',
                    ],
                ],
                [
                    'id' => 'second-driver-title-ar',
                    'type' => 'text',
                    'colIndex' => 1,
                    'props' => [
                        'align' => 'right',
                        'color' => '#ffffff',
                        'content' => '<strong><span dir="rtl">معلومات خاصة بالسائق الثاني</span></strong>',
                        'fontSize' => '11px',
                    ],
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function detailsSection(): array
    {
        return [
            'id' => self::DETAILS_SECTION_ID,
            'gap' => 0,
            'columns' => 1,
            'padding' => '0',
            'background' => 'transparent',
            'widgets' => [
                [
                    'id' => 'second-driver-table',
                    'type' => 'table',
                    'colIndex' => 0,
                    'props' => [
                        'tableType' => 'custom',
                        'headers' => [],
                        'rows' => [
                            [
                                '<strong>Nom complet</strong>',
                                '{{second_driver.full_name}}',
                                '<strong dir="rtl">الاسم الكامل</strong>',
                            ],
                            [
                                '<strong>Nationalité</strong>',
                                '{{second_driver.nationality}}',
                                '<strong dir="rtl">الجنسية</strong>',
                            ],
                            [
                                '<strong>Adresse</strong>',
                                '{{second_driver.address}}, {{second_driver.city}}',
                                '<strong dir="rtl">العنوان</strong>',
                            ],
                            [
                                '<strong>N° Téléphone</strong>',
                                '{{second_driver.phone}}',
                                '<strong dir="rtl">رقم الهاتف</strong>',
                            ],
                            [
                                '<strong>CIN / Passeport</strong>',
                                '{{second_driver.cin}} {{second_driver.passport}}',
                                '<strong dir="rtl">البطاقة الوطنية / جواز السفر</strong>',
                            ],
                            [
                                '<strong>Permis de conduire n°</strong>',
                                '{{second_driver.driving_license_number}}',
                                '<strong dir="rtl">رقم رخصة السياقة</strong>',
                            ],
                            [
                                '<strong>Permis délivré le</strong>',
                                '{{second_driver.driving_license_issued_at}}',
                                '<strong dir="rtl">تاريخ إصدار الرخصة</strong>',
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }
};
