<?php $__env->startSection('title','Invoice'); ?><?php $__env->startSection('content'); ?>
<div class="row between"><h1>Invoice</h1><a class="btn" href="<?php echo e(route('invoices.create')); ?>">+ Invoice baru</a></div>
<form method="get" class="row"><input name="q" value="<?php echo e(request('q')); ?>" placeholder="Cari nomor/pelanggan">
<select name="status"><option value="">Semua status</option>
<?php $__currentLoopData = ['draft'=>'Draft','sent'=>'Terkirim','partial'=>'Sebagian','paid'=>'Lunas','overdue'=>'Jatuh tempo']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $v=>$l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<option value="<?php echo e($v); ?>" <?php if(request('status')===$v): echo 'selected'; endif; ?>><?php echo e($l); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
<button class="btn alt" type="submit">Filter</button></form>
<div class="card"><?php echo $__env->make('invoices._table', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php echo e($invoices->links()); ?></div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/hatch/workspace/tagihyuk/resources/views/invoices/index.blade.php ENDPATH**/ ?>