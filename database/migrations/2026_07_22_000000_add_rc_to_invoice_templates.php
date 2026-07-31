<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->updateInvoiceTemplates(addRc: true);
    }

    public function down(): void
    {
        $this->updateInvoiceTemplates(addRc: false);
    }

    private function updateInvoiceTemplates(bool $addRc): void
    {
        DB::table('document_templates')
            ->where('type', 'invoice')
            ->orderBy('id')
            ->get(['id', 'canvas'])
            ->each(function ($template) use ($addRc) {
                $canvas = json_decode($template->canvas, true);

                if (! is_array($canvas)) {
                    return;
                }

                $changed = $this->updateCanvas($canvas, $addRc);

                if ($changed) {
                    DB::table('document_templates')
                        ->where('id', $template->id)
                        ->update(['canvas' => json_encode($canvas, JSON_UNESCAPED_UNICODE)]);
                }
            });
    }

    private function updateCanvas(array &$node, bool $addRc): bool
    {
        $changed = false;

        if (isset($node['props']) && is_array($node['props'])) {
            $changed = $this->updateWidgetProps($node['props'], $addRc) || $changed;
        }

        foreach ($node as &$value) {
            if (is_array($value)) {
                $changed = $this->updateCanvas($value, $addRc) || $changed;
            }
        }

        unset($value);

        return $changed;
    }

    private function updateWidgetProps(array &$props, bool $addRc): bool
    {
        $changed = false;

        if (isset($props['content']) && is_string($props['content'])) {
            if ($addRc && str_contains($props['content'], 'ICE : 003820390000046') && ! str_contains($props['content'], 'RC : 170243')) {
                $props['content'] = str_replace('ICE : 003820390000046', 'ICE : 003820390000046<br>RC : 170243', $props['content']);
                $changed = true;
            }

            if (! $addRc && str_contains($props['content'], '<br>RC : 170243')) {
                $props['content'] = str_replace('<br>RC : 170243', '', $props['content']);
                $changed = true;
            }

            if ($addRc && str_contains($props['content'], 'Adresse : DHAR LHMAM RUE 3 N 43, Tanger') && ! str_contains($props['content'], '+212 660-180432')) {
                $props['content'] = str_replace('Adresse : DHAR LHMAM RUE 3 N 43, Tanger', 'Adresse : DHAR LHMAM RUE 3 N 43, Tanger<br>Tél. : +212 660-180432', $props['content']);
                $changed = true;
            }

            if (! $addRc && str_contains($props['content'], '<br>Tél. : +212 660-180432')) {
                $props['content'] = str_replace('<br>Tél. : +212 660-180432', '', $props['content']);
                $changed = true;
            }
        }

        if (isset($props['fields']) && is_array($props['fields'])) {
            $changed = ($addRc ? $this->addRcField($props['fields']) : $this->removeRcField($props['fields'])) || $changed;
            $changed = ($addRc ? $this->addPhoneField($props['fields']) : $this->removePhoneField($props['fields'])) || $changed;
        }

        return $changed;
    }

    private function addRcField(array &$fields): bool
    {
        $iceIndex = null;

        foreach ($fields as $index => $field) {
            if (! is_array($field)) {
                continue;
            }

            if (($field['label'] ?? null) === 'RC') {
                return false;
            }

            if (($field['label'] ?? null) === 'ICE' && ($field['value'] ?? null) === '003820390000046') {
                $iceIndex = $index;
            }
        }

        if ($iceIndex === null) {
            return false;
        }

        array_splice($fields, $iceIndex + 1, 0, [[
            'label' => 'RC',
            'value' => '170243',
        ]]);

        return true;
    }

    private function addPhoneField(array &$fields): bool
    {
        $addressIndex = null;
        $hasCompanyIce = false;

        foreach ($fields as $index => $field) {
            if (! is_array($field)) {
                continue;
            }

            if (($field['value'] ?? null) === '+212 660-180432') {
                return false;
            }

            if (($field['label'] ?? null) === 'Adresse' && ($field['value'] ?? null) === 'DHAR LHMAM RUE 3 N 43, Tanger') {
                $addressIndex = $index;
            }

            if (($field['label'] ?? null) === 'ICE' && ($field['value'] ?? null) === '003820390000046') {
                $hasCompanyIce = true;
            }
        }

        if ($addressIndex === null || ! $hasCompanyIce) {
            return false;
        }

        array_splice($fields, $addressIndex + 1, 0, [[
            'label' => 'Téléphone',
            'value' => '+212 660-180432',
        ]]);

        return true;
    }

    private function removeRcField(array &$fields): bool
    {
        $originalCount = count($fields);

        $fields = array_values(array_filter($fields, function ($field) {
            return ! is_array($field)
                || ($field['label'] ?? null) !== 'RC'
                || ($field['value'] ?? null) !== '170243';
        }));

        return count($fields) !== $originalCount;
    }

    private function removePhoneField(array &$fields): bool
    {
        $originalCount = count($fields);

        $fields = array_values(array_filter($fields, function ($field) {
            return ! is_array($field)
                || ($field['label'] ?? null) !== 'Téléphone'
                || ($field['value'] ?? null) !== '+212 660-180432';
        }));

        return count($fields) !== $originalCount;
    }
};
