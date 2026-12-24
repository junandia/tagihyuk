<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title><?php echo e($invoice->number); ?></title>
<link rel="stylesheet" href="<?php echo e(asset('css/app.css')); ?>"></head><body class="printbody">
<div class="printsheet">
<div class="row between"><div>
<?php if($invoice->user->logo_path): ?><img src="<?php echo e(asset('storage/'.$invoice->user->logo_path)); ?>" style="max-height:56px" alt=""><?php endif; ?>
<h1><?php echo e($invoice->user->business_name ?: $invoice->user->name); ?></h1>
<p><?php echo e($invoice->user->business_address); ?><br><?php echo e($invoice->user->business_phone); ?> · <?php echo e($invoice->user->email); ?></p></div>
<div class="right"><h2>INVOICE</h2><p><?php echo e($invoice->number); ?><br>Terbit <?php echo e($invoice->issue_date->format('d-m-Y')); ?><br>Jatuh tempo <?php echo e($invoice->due_date->format('d-m-Y')); ?><br>Status: <?php echo e($invoice->status_label); ?></p></div></div>
<p><strong>Tagihan untuk:</strong><br><?php echo e($invoice->customer->name); ?><br><?php echo e($invoice->customer->address); ?><br><?php echo e($invoice->customer->email); ?> · <?php echo e($invoice->customer->phone); ?></p>
<table><thead><tr><th>Deskripsi</th><th class="num">Qty</th><th class="num">Harga</th><th class="num">Jumlah</th></tr></thead><tbody>
<?php $__currentLoopData = $invoice->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><tr><td><?php echo e($item->description); ?></td><td class="num"><?php echo e($item->quantity); ?></td>
<td class="num">Rp<?php echo e(number_format($item->unit_price,0,',','.')); ?></td><td class="num">Rp<?php echo e(number_format($item->amount,0,',','.')); ?></td></tr><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</tbody></table>
<table class="totals">
<tr><td>Subtotal</td><td class="num">Rp<?php echo e(number_format($invoice->subtotal,0,',','.')); ?></td></tr>
<?php if($invoice->discount_amount): ?><tr><td>Diskon</td><td class="num">−Rp<?php echo e(number_format($invoice->discount_amount,0,',','.')); ?></td></tr><?php endif; ?>
<?php if($invoice->tax_amount): ?><tr><td>Pajak <?php echo e($invoice->tax_percent); ?>%</td><td class="num">Rp<?php echo e(number_format($invoice->tax_amount,0,',','.')); ?></td></tr><?php endif; ?>
<tr class="grand"><td>Total</td><td class="num">Rp<?php echo e(number_format($invoice->total,0,',','.')); ?></td></tr>
<tr><td>Sudah dibayar</td><td class="num">Rp<?php echo e(number_format($invoice->amount_paid,0,',','.')); ?></td></tr>
<tr class="grand"><td>Sisa tagihan</td><td class="num">Rp<?php echo e(number_format($invoice->balance,0,',','.')); ?></td></tr></table>
<?php if($invoice->notes): ?><p><?php echo e($invoice->notes); ?></p><?php endif; ?>
<p class="muted">Terima kasih atas kepercayaan Anda.</p>
<button class="btn noprint" onclick="window.print()">Cetak / simpan PDF</button>
</div></body></html>
<?php /**PATH /home/hatch/workspace/tagihyuk/resources/views/invoices/print.blade.php ENDPATH**/ ?>