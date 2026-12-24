<?php $__env->startSection('title','Login'); ?>
<?php $__env->startSection('content'); ?>
<div class="card authcard">
<h1>Masuk ke TagihYuk</h1>
<form method="post" action="<?php echo e(route('login')); ?>"><?php echo csrf_field(); ?>
<label>Email<input type="email" name="email" value="<?php echo e(old('email')); ?>" required autofocus></label>
<label>Password<input type="password" name="password" required></label>
<label class="check"><input type="checkbox" name="remember" value="1"> Ingat saya</label>
<button class="btn" type="submit">Masuk</button></form>
<p><a href="<?php echo e(route('password.request')); ?>">Lupa password?</a> · Belum punya akun? <a href="<?php echo e(route('register')); ?>">Daftar</a></p>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/hatch/workspace/tagihyuk/resources/views/auth/login.blade.php ENDPATH**/ ?>