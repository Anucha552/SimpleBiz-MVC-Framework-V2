<?php

/**
 * index.php
 *
 * จุดประสงค์: เป็น View สำหรับแสดงรายการพนักงานทั้งหมดในระบบ โดยจะแสดงข้อมูลพนักงานในรูปแบบตาราง เช่น รหัสพนักงาน ชื่อ นามสกุล และโทรศัพท์ พร้อมทั้งมีปุ่มสำหรับแก้ไข ลบ และดูรายละเอียดของพนักงานแต่ละคน
 *
 * @var array $employees รายการพนักงานทั้งหมด
 */

use App\Helpers\UrlHelper;
use App\Helpers\FormHelper;

?>

<?php $this->section('title'); ?>
พนักงานทั้งหมด
<?php $this->endSection(); ?>
<span data-spa-title="พนักงานทั้งหมด" hidden></span>

<!-- แจ้งเตือนความสำเร็จ -->
<?php if (FormHelper::hasFlash('success')): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?= FormHelper::flash('success') ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<!-- แจ้งเตือนข้อผิดพลาด -->
<?php if (FormHelper::hasFlash('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?= FormHelper::flash('error') ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<div class="d-flex justify-content-end mb-3">
    <a href="<?= UrlHelper::to('/employees') ?>"
       class="btn btn-outline-secondary btn-sm"
       data-spa-load
       data-spa-target="#employee-table"
       data-spa-swap="innerHTML"
       data-spa-loading="#employee-table"
       data-spa-disabled
       data-spa-scroll="none">รีเฟรชตาราง</a>
</div>

<div id="employee-table">
    <div class="table-responsive-md">
        <table class="table table-striped table-hover">
            <thead>
                <tr class="table-primary">
                    <th>รหัสพนักงาน</th>
                    <th>ชื่อ</th>
                    <th>นามสกุล</th>
                    <th>โทรศัพท์</th>
                    <th class="text-center">การกระทำ</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($employees === []): ?>
                    <tr>
                        <td colspan="6" class="text-center">ไม่มีพนักงานในระบบ</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($employees as $employee): ?>
                        <tr class="align-middle">
                            <td><?= $this->e($employee['employee_code']) ?></td>
                            <td><?= $this->e($employee['first_name']) ?></td>
                            <td><?= $this->e($employee['last_name']) ?></td>
                            <td><?= $this->e($employee['phone']) ?></td>
                            <td>
                                <div class="d-flex gap-2 justify-content-center flex-nowrap">
                                    <a href="<?= UrlHelper::to('/employees/' . $this->e($employee['id']) . '/edit') ?>" class="btn btn-sm btn-primary d-flex align-items-center" data-spa data-spa-scroll="top">แก้ไข</a>
                                    <form action="<?= UrlHelper::to('/employees/' . $this->e($employee['id']) . '/delete') ?>" method="post" data-spa-form data-spa-target="#app-content" data-spa-loading="#app-content" data-spa-disabled data-spa-confirm="คุณแน่ใจหรือไม่ว่าต้องการลบพนักงานนี้?">
                                        <?= FormHelper::csrfField() ?>
                                        <button type="submit" class="btn btn-sm btn-danger d-flex align-items-center">ลบ</button>
                                    </form>
                                    <a href="<?= UrlHelper::to('/employees/' . $this->e($employee['id'])) ?>" class="btn btn-sm btn-info d-flex align-items-center" data-spa data-spa-scroll="top">ดูรายละเอียด</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>