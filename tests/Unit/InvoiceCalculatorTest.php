<?php
namespace Tests\Unit;
use App\Services\InvoiceCalculator;
use PHPUnit\Framework\TestCase;
class InvoiceCalculatorTest extends TestCase {
    public function test_subtotal_dan_total_tanpa_diskon_pajak(): void {
        $r=InvoiceCalculator::calculate([
            ['quantity'=>2,'unit_price'=>50000],['quantity'=>1,'unit_price'=>25000]]);
        $this->assertSame(125000,$r['subtotal']);
        $this->assertSame(125000,$r['total']);
        $this->assertSame([100000,25000],$r['item_amounts']);
    }
    public function test_diskon_persen_lalu_pajak_dari_nilai_setelah_diskon(): void {
        // subtotal 800.000, diskon 10% = 80.000, pajak 11% dari 720.000 = 79.200
        $r=InvoiceCalculator::calculate([['quantity'=>10,'unit_price'=>75000],['quantity'=>1,'unit_price'=>50000]],'percent',10,11);
        $this->assertSame(800000,$r['subtotal']);
        $this->assertSame(80000,$r['discount_amount']);
        $this->assertSame(79200,$r['tax_amount']);
        $this->assertSame(799200,$r['total']);
    }
    public function test_diskon_nominal_dan_pembulatan_half_up(): void {
        $r=InvoiceCalculator::calculate([['quantity'=>1,'unit_price'=>100001]],'fixed',1,11);
        $this->assertSame(100000,$r['subtotal']-$r['discount_amount']);
        $this->assertSame(11000,$r['tax_amount']);
        // 150 * 11% = 16,5 -> 17 (half-up)
        $r2=InvoiceCalculator::calculate([['quantity'=>1,'unit_price'=>150]],'none',0,11);
        $this->assertSame(17,$r2['tax_amount']);
        $this->assertSame(167,$r2['total']);
        // diskon persen membulat half-up: 155 * 10% = 15,5 -> 16
        $r3=InvoiceCalculator::calculate([['quantity'=>1,'unit_price'=>155]],'percent',10,0);
        $this->assertSame(16,$r3['discount_amount']);
    }
    public function test_diskon_nominal_tidak_melebihi_subtotal(): void {
        $r=InvoiceCalculator::calculate([['quantity'=>1,'unit_price'=>50000]],'fixed',999999,0);
        $this->assertSame(50000,$r['discount_amount']);
        $this->assertSame(0,$r['total']);
    }
}
