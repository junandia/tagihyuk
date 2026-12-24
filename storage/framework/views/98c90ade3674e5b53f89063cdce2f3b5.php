<?php $__env->startSection('title','Pelanggan'); ?><?php $__env->startSection('content'); ?>
<div class="row between"><h1>Pelanggan</h1><a class="btn" href="<?php echo e(route('customers.create')); ?>">+ Pelanggan baru</a></div>
<form method="get" class="row"><input name="q" value="<?php echo e(request('q')); ?>" placeholder="Cari nama/email/telepon"><button class="btn alt" type="submit">Cari</button></form>
<div class="card"><table><thead><tr><th>Nama</th><th>Email</th><th>Telepon</th><th></th></tr></thead><tbody>
<?php $__empty_1 = true; $__currentLoopData = $customers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><tr><td><a href="<?php echo e(route('customers.show',$c)); ?>"><?php echo e($c->name); ?></a></td><td><?php echo e($c->email); ?></td><td><?php echo e($c->phone); ?></td>
<td><a href="<?php echo e(route('customers.edit',$c)); ?>">Edit</a></td></tr>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><tr><td colspan="4">Belum ada pelanggan.</td></tr><?php endif; ?>
</tbody></table><?php echo e($customers->links()); ?></div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/hatch/workspace/tagihyuk/resources/views/customers/index.blade.php ENDPATH**/ ?>