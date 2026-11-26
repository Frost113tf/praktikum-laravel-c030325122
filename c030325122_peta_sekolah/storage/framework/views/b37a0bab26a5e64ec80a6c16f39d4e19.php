<?php $__env->startSection('title', 'Tambah Sekolah'); ?>
<?php $__env->startSection('content'); ?>
<h1 class="text-2xl font-bold mb-4">Tambah Sekolah</h1>
<form method="POST" action="<?php echo e(route('dinas.sekolah.store')); ?>">
    <?php echo csrf_field(); ?>
    <?php echo $__env->make('admin.sekolah._form', ['sekolah' => new \App\Models\Sekolah()], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</form>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Praktikum Kuliah\Praktikum Desainweb\praktikum-laravel-c030325122\c030325122_peta_sekolah\resources\views/admin/sekolah/create.blade.php ENDPATH**/ ?>