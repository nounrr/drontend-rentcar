<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Reservation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    /** Liste tous les paiements (toutes réservations) — pour la page Paiements globale */
    public function all(Request $request): JsonResponse
    {
        $query = Payment::with(['reservation.client', 'reservation.vehicle', 'createdBy'])
            ->when($request->filled('type'),   fn ($q) => $q->where('type', $request->type))
            ->when($request->filled('method'), fn ($q) => $q->where('method', $request->method))
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = $request->string('search')->toString();
                $q->whereHas('reservation.client', fn ($c) => $c->where('full_name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%"))
                  ->orWhereHas('reservation.vehicle', fn ($v) => $v->where('registration_number', 'like', "%{$search}%")
                    ->orWhere('brand', 'like', "%{$search}%")
                    ->orWhere('model', 'like', "%{$search}%"));
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        $payments = (clone $query)->get();

        $totalIn  = $payments->where('type', '!=', 'refund')->sum('amount');
        $totalOut = $payments->where('type', 'refund')->sum('amount');

        if ($this->wantsPagination($request)) {
            $paginated = $this->paginated($request, $query, fn ($p) => $this->serializeWithReservation($p));

            return response()->json([
                'payments' => $paginated['data'],
                'meta' => $paginated['meta'],
                'global_summary' => [
                    'count'       => $payments->count(),
                    'total_in'    => round($totalIn, 2),
                    'total_out'   => round($totalOut, 2),
                    'net'         => round($totalIn - $totalOut, 2),
                ],
            ]);
        }

        return response()->json([
            'payments' => $payments->map(fn ($p) => $this->serializeWithReservation($p)),
            'global_summary' => [
                'count'       => $payments->count(),
                'total_in'    => round($totalIn, 2),
                'total_out'   => round($totalOut, 2),
                'net'         => round($totalIn - $totalOut, 2),
            ],
        ]);
    }

    /** Liste les paiements d'une réservation spécifique */
    public function index(Reservation $reservation): JsonResponse
    {
        $payments = $reservation->payments()->with('createdBy')->get()->map(fn ($p) => $this->serialize($p));

        $summary = $this->buildSummary($reservation);

        return response()->json([
            'payments' => $payments,
            'summary'  => $summary,
        ]);
    }

    public function store(Request $request, Reservation $reservation): JsonResponse
    {
        $validated = $request->validate([
            'amount'    => ['required', 'numeric', 'min:0.01'],
            'type'      => ['required', Rule::in(['deposit', 'partial', 'full', 'refund'])],
            'method'    => ['required', Rule::in(['cash', 'card', 'transfer', 'check'])],
            'paid_at'   => ['required', 'date'],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes'     => ['nullable', 'string'],
        ]);

        $validated['reservation_id'] = $reservation->id;
        $validated['created_by']     = $request->user()?->id;

        $payment = Payment::create($validated);
        $payment->load('createdBy');

        // Recalcule et met à jour automatiquement le payment_status de la réservation
        $this->syncPaymentStatus($reservation);

        return response()->json([
            'message' => 'Paiement enregistre.',
            'payment' => $this->serialize($payment),
            'summary' => $this->buildSummary($reservation->fresh()),
        ], 201);
    }

    public function update(Request $request, Reservation $reservation, Payment $payment): JsonResponse
    {
        abort_if($payment->reservation_id !== $reservation->id, 404);

        $validated = $request->validate([
            'amount'    => ['sometimes', 'numeric', 'min:0.01'],
            'type'      => ['sometimes', Rule::in(['deposit', 'partial', 'full', 'refund'])],
            'method'    => ['sometimes', Rule::in(['cash', 'card', 'transfer', 'check'])],
            'paid_at'   => ['sometimes', 'date'],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes'     => ['nullable', 'string'],
        ]);

        $payment->update($validated);
        $payment->load('createdBy');

        $this->syncPaymentStatus($reservation);

        return response()->json([
            'message' => 'Paiement mis a jour.',
            'payment' => $this->serialize($payment),
            'summary' => $this->buildSummary($reservation->fresh()),
        ]);
    }

    public function destroy(Reservation $reservation, Payment $payment): JsonResponse
    {
        abort_if($payment->reservation_id !== $reservation->id, 404);

        $payment->delete();

        $this->syncPaymentStatus($reservation);

        return response()->json([
            'message' => 'Paiement supprime.',
            'summary' => $this->buildSummary($reservation->fresh()),
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Logique : calcule payment_status en fonction des paiements enregistrés
    // ─────────────────────────────────────────────────────────────────────────
    private function syncPaymentStatus(Reservation $reservation): void
    {
        $payments = $reservation->payments()->get();

        $totalPaid     = $payments->where('type', '!=', 'refund')->sum('amount');
        $totalRefunded = $payments->where('type', 'refund')->sum('amount');
        $netPaid       = $totalPaid - $totalRefunded;
        $totalDue      = (float) $reservation->total_amount;

        if ($totalRefunded > 0 && $netPaid <= 0) {
            $status = 'refunded';
        } elseif ($netPaid <= 0) {
            $status = 'pending';
        } elseif ($netPaid >= $totalDue) {
            $status = 'paid';
        } else {
            $status = 'partial';
        }

        $reservation->update(['payment_status' => $status]);
    }

    private function buildSummary(Reservation $reservation): array
    {
        $payments      = $reservation->payments()->get();
        $totalPaid     = $payments->where('type', '!=', 'refund')->sum('amount');
        $totalRefunded = $payments->where('type', 'refund')->sum('amount');
        $netPaid       = $totalPaid - $totalRefunded;
        $totalDue      = (float) $reservation->total_amount;
        $remaining     = max(0, $totalDue - $netPaid);

        return [
            'total_amount'   => $totalDue,
            'total_paid'     => round($totalPaid, 2),
            'total_refunded' => round($totalRefunded, 2),
            'net_paid'       => round($netPaid, 2),
            'remaining'      => round($remaining, 2),
            'payment_status' => $reservation->fresh()->payment_status,
        ];
    }

    private function serialize(Payment $p): array
    {
        return [
            'id'              => $p->id,
            'reservation_id'  => $p->reservation_id,
            'amount'          => $p->amount,
            'type'            => $p->type,
            'method'          => $p->method,
            'paid_at'         => $p->paid_at?->toDateString(),
            'reference'       => $p->reference,
            'notes'           => $p->notes,
            'created_by'      => $p->created_by,
            'created_at'      => $p->created_at?->toISOString(),
            'created_by_user' => $p->createdBy
                ? ['id' => $p->createdBy->id, 'name' => $p->createdBy->name]
                : null,
        ];
    }

    private function serializeWithReservation(Payment $p): array
    {
        $base = $this->serialize($p);
        $r    = $p->reservation;

        $base['reservation'] = $r ? [
            'id'                 => $r->id,
            'total_amount'       => $r->total_amount,
            'reservation_status' => $r->reservation_status,
            'start_date'         => $r->start_date?->toDateString(),
            'end_date'           => $r->end_date?->toDateString(),
            'client' => $r->client ? [
                'full_name' => $r->client->full_name,
                'phone'     => $r->client->phone,
            ] : null,
            'vehicle' => $r->vehicle ? [
                'brand'               => $r->vehicle->brand,
                'model'               => $r->vehicle->model,
                'registration_number' => $r->vehicle->registration_number,
            ] : null,
        ] : null;

        return $base;
    }
}
