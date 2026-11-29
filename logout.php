<?php
require 'config/koneksi.php';
unset($_SESSION['user']);
setFlash('info', 'Anda telah keluar dari sistem.');
header('Location: login.php');
exit;