<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<title>Terjadi kesalahan pada sistem</title>
<style>body{font-family:Cambria,Georgia,serif;background:#f4f6fa;color:#472f34;display:flex;min-height:100vh;align-items:center;justify-content:center;margin:0}
.box{background:#fff;border-top:5px solid #f2b705;border-radius:10px;padding:34px 40px;max-width:480px;box-shadow:0 8px 30px rgba(71,47,52,.12);text-align:center}
h1{margin:0 0 10px;font-size:22px}p{color:#41506b;line-height:1.6}a{color:#472f34;font-weight:bold}</style></head>
<body><div class="box"><h1>Terjadi kesalahan pada sistem</h1><p>Permintaan Anda belum dapat diproses. Silakan coba lagi beberapa saat lagi. Bila masalah berlanjut, hubungi admin.</p><?php if (defined('ENVIRONMENT') && ENVIRONMENT !== 'production' && isset($message) && is_string($message)): ?><p><small><?= htmlspecialchars(strip_tags($message), ENT_QUOTES, 'UTF-8') ?></small></p><?php endif; ?><p><a href="/">Kembali ke beranda</a></p></div></body></html>
