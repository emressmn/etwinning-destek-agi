<?php
/* Kurulum formunda önceden doldurulacak değerler (gizli bilgi içermez). */
defined('ETD_APP') || exit;

return [
    'site_name' => 'eTwinning Destek Ağı',
    'db_host' => 'localhost',
    'db_name' => 'etwinning_db',
    'db_user' => 'etwinning',
    'db_prefix' => 'etd_',
    // Site yöneticisi hesabı, kurtarma/iletişim adresi ve e-posta gönderen adresi
    'admin_email' => 'erasmusprojectankara@gmail.com',
    'contact_email' => 'erasmusprojectankara@gmail.com',
    // Alt bilgideki tasarım satırı
    'credit' => 'Designed by Emre Şişman',
];
