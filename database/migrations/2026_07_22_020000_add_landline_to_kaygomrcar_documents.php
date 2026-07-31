<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const LANDLINE = '05 39 36 89 10';

    public function up(): void
    {
        $this->updateTemplates(addLandline: true);
    }

    public function down(): void
    {
        $this->updateTemplates(addLandline: false);
    }

    private function updateTemplates(bool $addLandline): void
    {
        DB::table('document_templates')
            ->whereIn('type', ['invoice', 'contract'])
            ->orderBy('id')
            ->get(['id', 'canvas'])
            ->each(function ($template) use ($addLandline) {
                $canvas = json_decode($template->canvas, true);

                if (! is_array($canvas)) {
                    return;
                }

                if ($this->updateCanvas($canvas, $addLandline)) {
                    DB::table('document_templates')
                        ->where('id', $template->id)
                        ->update(['canvas' => json_encode($canvas, JSON_UNESCAPED_UNICODE)]);
                }
            });
    }

    private function updateCanvas(array &$node, bool $addLandline): bool
    {
        $changed = false;

        if (isset($node['props']) && is_array($node['props'])) {
            $changed = $this->updateProps($node['props'], $addLandline) || $changed;
        }

        foreach ($node as &$value) {
            if (is_array($value)) {
                $changed = $this->updateCanvas($value, $addLandline) || $changed;
            }
        }

        unset($value);

        return $changed;
    }

    private function updateProps(array &$props, bool $addLandline): bool
    {
        $changed = false;

        if (isset($props['content']) && is_string($props['content'])) {
            $content = $props['content'];

            if ($addLandline && $this->isCompanyContent($content) && ! str_contains($content, self::LANDLINE)) {
                if (str_contains($content, 'Mobile : +212 660-180432')) {
                    $props['content'] = str_replace(
                        'Mobile : +212 660-180432',
                        'Mobile : +212 660-180432<br>Tél. fixe : ' . self::LANDLINE,
                        $content,
                    );
                } elseif (str_contains($content, 'Tél. : +212 660-180432')) {
                    $props['content'] = str_replace(
                        'Tél. : +212 660-180432',
                        'Mobile : +212 660-180432<br>Tél. fixe : ' . self::LANDLINE,
                        $content,
                    );
                } elseif (str_contains($content, '+212 660-180432')) {
                    $props['content'] = str_replace(
                        '+212 660-180432',
                        '+212 660-180432 · Tél. ' . self::LANDLINE,
                        $content,
                    );
                }

                $changed = $props['content'] !== $content;
            }

            if (! $addLandline && str_contains($content, self::LANDLINE)) {
                $updated = str_replace('<br>Tél. fixe : ' . self::LANDLINE, '', $content);
                $updated = str_replace(' · Tél. ' . self::LANDLINE, '', $updated);
                $props['content'] = $updated;
                $changed = $updated !== $content;
            }
        }

        if (isset($props['fields']) && is_array($props['fields'])) {
            $changed = ($addLandline
                ? $this->addLandlineField($props['fields'])
                : $this->removeLandlineField($props['fields'])) || $changed;
        }

        return $changed;
    }

    private function isCompanyContent(string $content): bool
    {
        return str_contains($content, 'KAYGOMRCAR')
            || str_contains($content, 'ICE : 003820390000046')
            || str_contains($content, 'ICE 003820390000046');
    }

    private function addLandlineField(array &$fields): bool
    {
        $mobileIndex = null;
        $hasCompanyIdentifier = false;

        foreach ($fields as $index => $field) {
            if (! is_array($field)) {
                continue;
            }

            if (($field['value'] ?? null) === self::LANDLINE) {
                return false;
            }

            if (($field['value'] ?? null) === '+212 660-180432') {
                $mobileIndex = $index;
            }

            if (($field['value'] ?? null) === '003820390000046') {
                $hasCompanyIdentifier = true;
            }
        }

        if ($mobileIndex === null || ! $hasCompanyIdentifier) {
            return false;
        }

        array_splice($fields, $mobileIndex + 1, 0, [[
            'label' => 'Téléphone fixe',
            'value' => self::LANDLINE,
        ]]);

        return true;
    }

    private function removeLandlineField(array &$fields): bool
    {
        $originalCount = count($fields);

        $fields = array_values(array_filter(
            $fields,
            fn ($field) => ! is_array($field) || ($field['value'] ?? null) !== self::LANDLINE,
        ));

        return count($fields) !== $originalCount;
    }
};
