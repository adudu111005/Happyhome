<?php
// Biểu mẫu tạo / điều chỉnh công việc (được include từ chitiet.php)
// Biến cần có: $form, $rooms, $staff, $formAction, $id
?>
<form method="post" class="hh-form" action="<?php echo $formAction === 'update' ? '?id=' . (int) $id : '?action=create'; ?>">
    <?php echo hhCsrfField(); ?><input type="hidden" name="action" value="<?php echo hhE($formAction); ?>">
    <div class="hh-field full"><label>Tên công việc *</label><input type="text" name="TenCongViec" maxlength="150" value="<?php echo hhE($form['TenCongViec']); ?>" required></div>
    <div class="hh-field full"><label>Mô tả</label><textarea name="MoTa"><?php echo hhE($form['MoTa']); ?></textarea></div>
    <div class="hh-field"><label>Bộ phận *</label>
        <select name="BoPhan" id="BoPhan" required><option value="">-- Chọn bộ phận --</option>
            <?php foreach (HH_BOPHAN as $k => $v): ?><option value="<?php echo $k; ?>" <?php echo $form['BoPhan'] === $k ? 'selected' : ''; ?>><?php echo $v; ?></option><?php endforeach; ?></select></div>
    <div class="hh-field"><label>Nhân viên phụ trách *</label>
        <select name="MaNhanVien" id="MaNhanVien" data-initial="<?php echo hhE($form['MaNhanVien']); ?>" required><option value="">-- Chọn nhân viên --</option>
            <?php foreach ($staff as $n): if ($n['LoaiNhanVien'] !== $form['BoPhan']) { continue; } ?><option value="<?php echo (int) $n['MaNhanVien']; ?>" <?php echo (string) $n['MaNhanVien'] === $form['MaNhanVien'] ? 'selected' : ''; ?>><?php echo hhE($n['HoTen']); ?></option><?php endforeach; ?></select>
        <span class="hh-help">Chỉ hiện nhân viên đang hoạt động thuộc bộ phận đã chọn.</span></div>
    <div class="hh-field"><label>Phòng liên quan</label>
        <select name="MaPhong"><option value="">Khu vực chung</option>
            <?php foreach ($rooms as $r): ?><option value="<?php echo (int) $r['MaPhong']; ?>" <?php echo (string) $r['MaPhong'] === $form['MaPhong'] ? 'selected' : ''; ?>><?php echo hhE($r['TenPhong']); ?></option><?php endforeach; ?></select></div>
    <div class="hh-field"><label>Hạn hoàn thành</label><input type="datetime-local" name="Han" value="<?php echo hhE($form['Han']); ?>"></div>
    <div class="hh-field"><label>Mức độ ưu tiên</label>
        <select name="UuTien"><?php foreach (HH_UT_LIST as $u): ?><option <?php echo $form['UuTien'] === $u ? 'selected' : ''; ?>><?php echo $u; ?></option><?php endforeach; ?></select></div>
    <div class="hh-form-actions"><button class="hh-btn" type="submit"><?php echo $formAction === 'update' ? 'Lưu thay đổi' : 'Tạo và giao việc'; ?></button></div>
</form>
