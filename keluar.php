<?php
require 'config.php';
unset($_SESSION['user']);
session_regenerate_id(true);
flash('Anda sudah keluar.');
header('Location: index.php');
