<?php $cls = 'w-full border rounded px-3 py-2'; ?>

<div class="bg-white rounded shadow p-6 max-w-2xl space-y-4">
    <div>
        <label for="name" class="block font-medium">Nama</label>
        <input type="text" id="name" name="name" value="<?php echo e(old('name', $user->name)); ?>" class="<?php echo e($cls); ?>">
        <?php $__errorArgs = ['name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="text-red-600 text-sm"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>

    <div>
        <label for="email" class="block font-medium">Email</label>
        <input type="email" id="email" name="email" value="<?php echo e(old('email', $user->email)); ?>" class="<?php echo e($cls); ?>">
        <?php $__errorArgs = ['email'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="text-red-600 text-sm"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>

    <div>
        <label for="role" class="block font-medium">Role</label>
        <select id="role" name="role" class="<?php echo e($cls); ?>">
            <?php $__currentLoopData = ['admin' => 'Admin', 'dinas' => 'Dinas Pendidikan', 'sekolah' => 'Sekolah']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $nilai => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($nilai); ?>" <?php if(old('role', $user->role ?? 'sekolah') === $nilai): echo 'selected'; endif; ?>>
                    <?php echo e($label); ?>

                </option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
        <?php $__errorArgs = ['role'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="text-red-600 text-sm"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>

    <div id="blok-sekolah">
        <label for="sekolah_id" class="block font-medium">Sekolah</label>
        <select id="sekolah_id" name="sekolah_id" class="<?php echo e($cls); ?>">
            <option value="">-- Pilih sekolah --</option>
            <?php $__currentLoopData = $sekolahs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($s->id); ?>" <?php if((int) old('sekolah_id', $user->sekolah_id) === $s->id): echo 'selected'; endif; ?>>
                    <?php echo e($s->npsn); ?> - <?php echo e($s->nama); ?>

                </option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
        <?php $__errorArgs = ['sekolah_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
            <p class="text-red-600 text-sm"><?php echo e($message); ?></p>
        <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>

    <div>
        <label for="password" class="block font-medium">Kata Sandi</label>
        <input type="password" id="password" name="password" class="<?php echo e($cls); ?>" autocomplete="new-password">
        <?php if($user->exists): ?>
            <p class="text-gray-500 text-sm">Kosongkan jika tidak diganti.</p>
        <?php endif; ?>
        <?php $__errorArgs = ['password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="text-red-600 text-sm"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>

    <div>
        <label for="password_confirmation" class="block font-medium">Ulangi Kata Sandi</label>
        <input type="password" id="password_confirmation" name="password_confirmation" class="<?php echo e($cls); ?>" autocomplete="new-password">
    </div>

    <div class="flex gap-3 pt-2">
        <button class="px-5 py-2 bg-blue-700 text-white rounded">Simpan</button>
        <a href="<?php echo e(route('admin.users.index')); ?>" class="px-5 py-2 bg-gray-300 rounded">Batal</a>
    </div>
</div>

<?php $__env->startPush('scripts'); ?>
<script>
    const role = document.getElementById('role');
    const blok = document.getElementById('blok-sekolah');

    function aturBlokSekolah() {
        blok.classList.toggle('hidden', role.value !== 'sekolah');
    }

    role.addEventListener('change', aturBlokSekolah);
    aturBlokSekolah();
</script>
<?php $__env->stopPush(); ?><?php /**PATH C:\Praktikum Kuliah\Praktikum Desainweb\praktikum-laravel-c030325122\c030325122_peta_sekolah\resources\views/admin/users/_form.blade.php ENDPATH**/ ?>