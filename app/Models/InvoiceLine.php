<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Money\Money;

/**
 * @property string title
 * @property int quantity
 * @property ?int vat
 * @property string unit
 */
class InvoiceLine extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'quantity',
        'price',
        'vat',
        'unit',
    ];

    public function getMoneyPrice(): Money
    {
        return Money::EUR($this->attributes['price'] ?? 0);
    }

    /**
     * Line total and its VAT in cents. The invoice form uses this too, so its live totals match the PDF.
     *
     * @return array{0: int, 1: int}
     */
    public static function amounts(float $quantity, int $price, int $vat): array
    {
        $total = (int) round($quantity * $price);

        return [$total, (int) round($total * $vat / 100)];
    }

    public function getTotalAttribute(): Money
    {
        return Money::EUR(self::amounts((float) $this->quantity, (int) ($this->attributes['price'] ?? 0), (int) $this->vat)[0]);
    }

    public function getVatTotalAttribute(): Money
    {
        return Money::EUR(self::amounts((float) $this->quantity, (int) ($this->attributes['price'] ?? 0), (int) $this->vat)[1]);
    }
}
