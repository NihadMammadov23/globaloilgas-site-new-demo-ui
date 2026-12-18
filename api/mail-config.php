<?php
// ============================================================================
//  MAIL SETTINGS / POÇT AYARLARI / НАСТРОЙКИ ПОЧТЫ
//  Fill in the lines marked  <-- . See PDF file 2 (requests to e-mail), section 3.
//  <-- ilə işarələnmiş sətirləri doldurun. 2-ci PDF faylın (sorğular poçta) 3-cü bölməsinə baxın.
// ============================================================================
return [
  // Where requests from the «Подбор решения» page are delivered (one or more addresses, comma separated)
  // «Подбор решения» səhifəsindən gələn sorğular hansı ünvana göndərilsin (bir neçə ünvan vergüllə)
  'to'          => 'office@globaloilgas.kz',            // <--

  // Mailbox the site sends FROM (it logs in to Mail.ru with it). Usually the same office@ mailbox.
  // Saytın məktubları göndərdiyi poçt qutusu (Mail.ru-ya bununla daxil olur). Adətən elə office@.
  'smtp_user'   => 'office@globaloilgas.kz',            // <--

  // App password from Mail.ru: Settings -> Security -> Passwords for external apps (NOT the normal password)
  // Mail.ru tətbiq parolu: Ayarlar -> Təhlükəsizlik -> Xarici tətbiqlər üçün parollar (adi parol DEYİL)
  'smtp_pass'   => '',                                  // <--

  // Mail.ru server. Change only if your mail is hosted somewhere else.
  // Mail.ru serveri. Yalnız poçtunuz başqa yerdədirsə dəyişin.
  'smtp_host'   => 'smtp.mail.ru',
  'smtp_port'   => 465,
  'smtp_secure' => 'ssl',          // 'ssl' for port 465, 'tls' for port 587, 'none' for 25

  'from_name'   => 'Сайт Global Oil & Gas',

  // Test page api/mail-test.php works only while this key is filled in. Clear it after the test.
  // api/mail-test.php test səhifəsi yalnız bu açar doldurulubsa işləyir. Testdən sonra silin.
  'test_key'    => '',
];
