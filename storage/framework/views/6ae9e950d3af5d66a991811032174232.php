<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?php echo $__env->yieldContent('title','TagihYuk'); ?> — TagihYuk</title><link rel="stylesheet" href="<?php echo e(asset('css/app.css')); ?>"></head>
<body>
<?php if(auth()->guard()->check()): ?>
<div class="shell">
 <aside class="sidebar">
  <a class="brand" href="<?php echo e(route('dashboard')); ?>">TagihYuk</a>
  <div class="biz"><?php echo e(auth()->user()->business_name ?: auth()->user()->name); ?></div>
  <nav>
   <a href="<?php echo e(route('dashboard')); ?>">Dashboard</a>
   <a href="<?php echo e(route('invoices.index')); ?>">Invoice</a>
   <a href="<?php echo e(route('customers.index')); ?>">Pelanggan</a>
   <a href="<?php echo e(route('profile.edit')); ?>">Profil Usaha</a>
  </nav>
  <form method="post" action="<?php echo e(route('logout')); ?>"><?php echo csrf_field(); ?><button class="linkbtn" type="submit">Keluar (<?php echo e(auth()->user()->name); ?>)</button></form>
 </aside>
 <main class="main">
<?php else: ?>
<main class="authmain">
<?php endif; ?>
  <?php if(session('success')): ?><div class="alert ok"><?php echo e(session('success')); ?></div><?php endif; ?>
  <?php if($errors->any()): ?><div class="alert err"><ul><?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><?php echo e($e); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></ul></div><?php endif; ?>
  <?php echo $__env->yieldContent('content'); ?>
 </main>
<?php if(auth()->guard()->check()): ?></div><?php endif; ?>
</body></html>
<?php /**PATH /home/hatch/workspace/tagihyuk/resources/views/layouts/app.blade.php ENDPATH**/ ?>