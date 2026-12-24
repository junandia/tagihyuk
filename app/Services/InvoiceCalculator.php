<?php
namespace App\Services;
/** Semua uang integer rupiah. Diskon persen & pajak dibulatkan half-up ke rupiah terdekat. */
class InvoiceCalculator {
    /** @param array<int,array{quantity:int,unit_price:int}> $items */
    public static function calculate(array $items, string $discountType='none', int $discountValue=0, int $taxPercent=0): array {
        $subtotal=0; $rows=[];
        foreach ($items as $item) {
            $amount=(int)$item['quantity']*(int)$item['unit_price'];
            $rows[]=$amount; $subtotal+=$amount;
        }
        $discountAmount=match($discountType) {
            'percent'=>self::percentOf($subtotal, max(0,min(100,$discountValue))),
            'fixed'=>min($subtotal, max(0,$discountValue)),
            default=>0,
        };
        $taxable=$subtotal-$discountAmount;
        $taxAmount=self::percentOf($taxable, max(0,min(100,$taxPercent)));
        return ['item_amounts'=>$rows,'subtotal'=>$subtotal,'discount_amount'=>$discountAmount,
            'tax_amount'=>$taxAmount,'total'=>$taxable+$taxAmount];
    }
    private static function percentOf(int $amount, int $percent): int {
        // half-up tanpa float: (amount*percent + 50) div 100
        return intdiv($amount*$percent + 50, 100);
    }
}
