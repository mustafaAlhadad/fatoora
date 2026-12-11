<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Services\ReceiptReader;
use App\Services\ReceiptReadException;
use App\Services\VatChecker;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ExpenseController extends Controller
{
    public function __construct(private VatChecker $vat)
    {
    }

    /** GET /api/expenses?month=2026-11 */
    public function index(Request $request)
    {
        $month = $this->validatedMonth($request);

        return Expense::inMonth($month)->latest('invoice_date')->latest('id')->get();
    }

    /** POST /api/receipts — upload a photo, read it with AI, save the expense */
    public function scan(Request $request, ReceiptReader $reader): JsonResponse
    {
        $request->validate([
            'receipt' => ['required', 'file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:8192'],
        ]);

        $file = $request->file('receipt');

        try {
            $data = $reader->read($file->getContent(), $file->getMimeType());
        } catch (ReceiptReadException $e) {
            Log::warning('Receipt read failed', ['error' => $e->getMessage()]);

            return response()->json(['message' => $e->getMessage()], 422);
        }

        $notes = $this->vat->check($data['subtotal'], $data['vat_amount'], (float) $data['total'], $data['vat_number']);

        $expense = Expense::create([
            ...$data,
            'receipt_path' => $file->store('receipts'),
            'needs_review' => $notes !== [],
            'review_notes' => $notes,
        ]);

        return response()->json($expense, 201);
    }

    public function show(Expense $expense)
    {
        return $expense;
    }

    /** PATCH /api/expenses/{id} — the user corrects what the AI read */
    public function update(Request $request, Expense $expense)
    {
        $data = $request->validate([
            'merchant' => ['sometimes', 'string', 'max:255'],
            'vat_number' => ['sometimes', 'nullable', 'string', 'max:20'],
            'invoice_date' => ['sometimes', 'date'],
            'subtotal' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'vat_amount' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'total' => ['sometimes', 'numeric', 'gt:0'],
            'category' => ['sometimes', Rule::in(Expense::CATEGORIES)],
        ]);

        $expense->fill($data);
        $notes = $this->vat->check(
            $expense->subtotal !== null ? (float) $expense->subtotal : null,
            $expense->vat_amount !== null ? (float) $expense->vat_amount : null,
            (float) $expense->total,
            $expense->vat_number,
        );
        // Once the user has reviewed and saved, we keep the notes but stop flagging it
        $expense->review_notes = $notes;
        $expense->needs_review = false;
        $expense->save();

        return $expense;
    }

    public function destroy(Expense $expense)
    {
        if ($expense->receipt_path) {
            Storage::delete($expense->receipt_path);
        }
        $expense->delete();

        return response()->noContent();
    }

    /** GET /api/expenses/{id}/receipt — the original photo */
    public function receipt(Expense $expense)
    {
        abort_unless($expense->receipt_path && Storage::exists($expense->receipt_path), 404);

        return Storage::response($expense->receipt_path);
    }

    /** GET /api/summary?month=2026-11 — totals per category and VAT paid */
    public function summary(Request $request)
    {
        $month = $this->validatedMonth($request);
        $base = Expense::inMonth($month);

        $byCategory = (clone $base)
            ->select('category', DB::raw('SUM(total) as total'), DB::raw('COUNT(*) as count'))
            ->groupBy('category')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => [
                'category' => $row->category,
                'total' => round((float) $row->total, 2),
                'count' => (int) $row->count,
            ]);

        return [
            'month' => $month,
            'total' => round((float) (clone $base)->sum('total'), 2),
            'vat_total' => round((float) (clone $base)->sum('vat_amount'), 2),
            'count' => (clone $base)->count(),
            'needs_review' => (clone $base)->where('needs_review', true)->count(),
            'by_category' => $byCategory,
        ];
    }

    private function validatedMonth(Request $request): string
    {
        $request->validate(['month' => ['nullable', 'date_format:Y-m']]);

        return $request->query('month', now()->format('Y-m'));
    }
}
