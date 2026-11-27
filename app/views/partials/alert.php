<?php
declare(strict_types=1);

/**
 * Partial kotak pesan status / peringatan / kesalahan.
 * Variabel yang diharapkan: $alertType ('error'|'warning'|'success'|'info'), $alertMessage (string)
 */
if (empty($alertMessage)) {
    return;
}

$type = $alertType ?? 'info';
$iconName = match ($type) {
    'error', 'warning' => 'alert-circle',
    'success'          => 'check',
    default            => 'info',
};
?>
<div class="alert alert--<?php echo e($type); ?>" role="alert">
    <span class="alert__icon"><?php echo icon($iconName, 17); ?></span>
    <span class="alert__text"><?php echo e((string) $alertMessage); ?></span>
</div>
