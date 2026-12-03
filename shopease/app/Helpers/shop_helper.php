<?php
function rupiah($v) { return 'Rp '.number_format($v,0,',','.'); }
function label_status($s) { return ['pending_payment'=>'Menunggu pembayaran','waiting_verification'=>'Menunggu verifikasi','processing'=>'Diproses','shipped'=>'Dikirim','completed'=>'Selesai','unpaid'=>'Belum dibayar','submitted'=>'Bukti terkirim','verified'=>'Terverifikasi','rejected'=>'Ditolak','pending'=>'Menunggu pengiriman','delivered'=>'Diterima'][$s]??'Belum tersedia'; }
function image_url($p) { return str_starts_with($p,'https://')?$p:base_url($p); }
