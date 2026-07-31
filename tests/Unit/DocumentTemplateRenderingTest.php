<?php

namespace Tests\Unit;

use App\Http\Controllers\Api\DocumentTemplateController;
use App\Models\Customer;
use App\Models\DocumentTemplate;
use App\Models\Reservation;
use App\Models\Vehicle;
use Database\Seeders\KaygomrcarContractTemplateSeeder;
use Database\Seeders\KaygomrcarInvoiceTemplateSeeder;
use Illuminate\Support\Collection;
use ReflectionMethod;
use Tests\TestCase;

class DocumentTemplateRenderingTest extends TestCase
{
    public function test_kaygomrcar_templates_keep_the_requested_logo_and_reserve_each_printed_page_footer(): void
    {
        foreach ($this->templateCases() as [$type, $seeder]) {
            $canvas = $this->invokePrivate($seeder, 'canvas');
            $logo = collect($canvas['sections'])
                ->flatMap(fn (array $section) => $section['widgets'])
                ->firstWhere('type', 'image');

            $this->assertSame('/backend/public/logo.png', $logo['props']['src']);

            $template = new DocumentTemplate([
                'name' => "Test {$type}",
                'type' => $type,
                'canvas' => $canvas,
                'settings' => [
                    'pageSize' => 'A4',
                    'pageMargin' => '7mm',
                    'printBottomMargin' => '18mm',
                    'footerHeight' => '32px',
                    'footerPrintBottom' => '-38px',
                ],
            ]);

            $html = $this->render($template);

            $this->assertStringContainsString('margin-bottom: 18mm;', $html);
            $this->assertStringContainsString('.document-footer { bottom: -38px; }', $html);
            $this->assertStringContainsString('position: fixed;', $html);
            $this->assertStringContainsString('src="http://localhost/logo.png"', $html);
            $this->assertStringNotContainsString('/backend/logo.png', $html);
            $this->assertStringNotContainsString('/backend/backend', $html);
        }
    }

    /**
     * @return array<int, array{string, object}>
     */
    private function templateCases(): array
    {
        return [
            ['contract', new KaygomrcarContractTemplateSeeder],
            ['invoice', new KaygomrcarInvoiceTemplateSeeder],
        ];
    }

    private function invokePrivate(object $object, string $method): array
    {
        return (new ReflectionMethod($object, $method))->invoke($object);
    }

    private function render(DocumentTemplate $template): string
    {
        $reservation = new Reservation([
            'start_date' => '2026-07-01',
            'end_date' => '2026-07-05',
            'total_days' => 4,
            'price_per_day' => 500,
            'total_amount' => 2000,
            'deposit_amount' => 500,
            'guarantee_amount' => 1000,
            'payment_status' => 'partial',
            'reservation_status' => 'confirmed',
        ]);
        $reservation->id = 42;
        $reservation->setRelation('client', new Customer([
            'full_name' => 'Client Test',
            'phone' => '0600000000',
            'address' => 'Adresse de test',
            'city' => 'Tanger',
            'nationality' => 'Marocaine',
            'driving_license_number' => 'TEST-42',
            'driving_license_issued_at' => '2020-01-01',
            'driving_license_expires_at' => '2030-01-01',
        ]));
        $reservation->setRelation('vehicle', new Vehicle([
            'brand' => 'Dacia',
            'model' => 'Logan',
            'registration_number' => '12345-A-6',
        ]));
        $reservation->setRelation('payments', new Collection);

        return (new ReflectionMethod(DocumentTemplateController::class, 'renderHtml'))
            ->invoke(new DocumentTemplateController, $template, $reservation);
    }
}
