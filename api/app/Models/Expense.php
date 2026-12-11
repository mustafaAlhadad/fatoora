<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    use HasFactory;

    public const CATEGORIES = [
        'food',        // مطاعم ومقاهي
        'groceries',   // بقالة وسوبرماركت
        'transport',   // وقود ومواصلات
        'utilities',   // كهرباء، ماء، اتصالات
        'shopping',    // ملابس وإلكترونيات
        'health',      // صيدلية وعيادات
        'office',      // مستلزمات وخدمات عمل
        'other',
    ];

    protected $fillable = [
        'merchant', 'vat_number', 'invoice_date', 'subtotal', 'vat_amount', 'total',
        'currency', 'category', 'items', 'receipt_path', 'needs_review', 'review_notes',
    ];

    protected $hidden = ['receipt_path'];

    protected function casts(): array
    {
        return [
            'invoice_date' => 'date:Y-m-d',
            'subtotal' => 'decimal:2',
            'vat_amount' => 'decimal:2',
            'total' => 'decimal:2',
            'items' => 'array',
            'needs_review' => 'boolean',
            'review_notes' => 'array',
        ];
    }

    /** @param string $month Format YYYY-MM */
    public function scopeInMonth(Builder $query, string $month): Builder
    {
        $start = \Carbon\Carbon::createFromFormat('Y-m-d', "$month-01")->startOfMonth();

        return $query->whereBetween('invoice_date', [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()]);
    }
}
