<table><thead><tr><th>Nomor</th><th>Pelanggan</th><th>Jatuh tempo</th><th>Status</th><th class="num">Total</th><th class="num">Sisa</th></tr></thead><tbody>
<?php $__empty_1 = true; $__currentLoopData = $invoices; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $inv): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><tr>
<td><a href="<?php echo e(route('invoices.show',$inv)); ?>"><?php echo e($inv->number); ?></a></td>
<td><?php echo e($inv->customer->name); ?></td><td><?php echo e($inv->due_date->format('d-m-Y')); ?></td>
<td><span class="badge <?php echo e($inv->is_overdue ? 'overdue' : $inv->status); ?>"><?php echo e($inv->status_label); ?></span></td>
<td class="num">Rp<?php echo e(number_format($inv->total,0,',','.')); ?></td>
<td class="num">Rp<?php echo e(number_format($inv->balance,0,',','.')); ?></td></tr>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><tr><td colspan="6">Belum ada invoice.</td></tr><?php endif; ?>
</tbody></table>
<?php /**PATH /home/hatch/workspace/tagihyuk/resources/views/invoices/_table.blade.php ENDPATH**/ ?>