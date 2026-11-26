
<?php $__env->startSection('title', 'Ubah Kata Sandi'); ?>

<?php $__env->startSection('content'); ?>
<div class="max-w-xl mx-auto">
    <h1 class="text-2xl font-bold mb-6">Ubah Kata Sandi</h1>
    
    <form method="POST" action="<?php echo e(route('password.update')); ?>" class="bg-white rounded shadow p-6 space-y-4">
        <?php echo csrf_field(); ?>
        <?php echo method_field('PUT'); ?>
        
        <div>
            <label for="current_password" class="block font-medium">Kata Sandi Saat Ini</label>
            <input type="password" id="current_password" name="current_password" required class="w-full border rounded px-3 py-2">
            <?php $__errorArgs = ['current_password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                <p class="text-red-600 text-sm mt-1"><?php echo e($message); ?></p>
            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>
        
        <div>
            <label for="password" class="block font-medium">Kata Sandi Baru</label>
            <input type="password" id="password" name="password" required class="w-full border rounded px-3 py-2">
            <?php $__errorArgs = ['password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                <p class="text-red-600 text-sm mt-1"><?php echo e($message); ?></p>
            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>
        
        <div>
            <label for="password_confirmation" class="block font-medium">Ulangi Kata Sandi Baru</label>
            <input type="password" id="password_confirmation" name="password_confirmation" required class="w-full border rounded px-3 py-2">
        </div>
        
        <div class="pt-2">
            <button class="px-5 py-2 bg-blue-700 text-white rounded">Simpan Kata Sandi</button>
        </div>
    </form>
</div>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Praktikum Kuliah\Praktikum Desainweb\praktikum-laravel-c030325122\c030325122_peta_sekolah\resources\views/auth/password.blade.php ENDPATH**/ ?>