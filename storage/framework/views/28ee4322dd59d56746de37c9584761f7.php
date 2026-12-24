<?php $__env->startSection('title','Dashboard'); ?><?php $__env->startSection('content'); ?>
<h1>Dashboard</h1>
<div class="grid3">
 <div class="card stat"><span>Total piutang</span><strong>Rp<?php echo e(number_format($piutang,0,',','.')); ?></strong></div>
 <div class="card stat"><span>Invoice jatuh tempo</span><strong><?php echo e($jatuhTempo); ?></strong></div>
 <div class="card stat"><span>Pembayaran masuk bulan ini</span><strong>Rp<?php echo e(number_format($lunasBulanIni,0,',','.')); ?></strong></div>
</div>
<div class="card"><div class="row between"><h2>Invoice terbaru</h2><a class="btn" href="<?php echo e(route('invoices.create')); ?>">+ Invoice baru</a></div>
<?php echo $__env->make('invoices._table',['invoices'=>$terbaru], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/hatch/workspace/tagihyuk/resources/views/dashboard.blade.php ENDPATH**/ ?>