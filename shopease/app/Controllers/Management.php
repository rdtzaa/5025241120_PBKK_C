<?php
namespace App\Controllers;
class Management extends ShopController
{
    public function customers() { return $this->page('customers','Pelanggan',['rows'=>$this->table('users')->select('name,email,created_at')->where('role','customer')->get()->getResultArray()]); }
    public function dashboard() {
        $from=$this->request->getGet('from') ?: date('Y-m-01');
        $to=$this->request->getGet('to') ?: date('Y-m-d');
        $status=(string)$this->request->getGet('status');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$from) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D',$to) || $from>$to) return $this->error('/admin/dashboard','Periksa rentang tanggal.');
        $report=$this->table('orders o')->select('o.*,p.payment_status')->join('payments p','p.order_id=o.id','left')->where('o.created_at >=',$from)->where('o.created_at <',date('Y-m-d',strtotime($to.' +1 day')));
        if ($status) $report->where('order_status',$status);
        $orders=$report->orderBy('o.id','desc')->get()->getResultArray();
        $daily=[]; $sum=0;
        foreach ($orders as $o) {
            if ($o['payment_status']==='verified') { $day=substr($o['created_at'],0,10); $daily[$day]=($daily[$day]??0)+$o['total']; $sum+=$o['total']; }
        }
        ksort($daily);
        // Tugas 4 HOL: jumlah produk, kategori, dan status ketersediaan produk.
        $stats=[
            'Produk'=>$this->table('products')->countAllResults(),
            'Kategori'=>$this->table('categories')->countAllResults(),
            'Tersedia'=>$this->table('products')->where('status','tersedia')->countAllResults(),
            'Tidak tersedia'=>$this->table('products')->where('status','tidak tersedia')->countAllResults(),
            'Pelanggan'=>$this->table('users')->where('role','customer')->countAllResults(),
            'Pesanan'=>$this->table('orders')->countAllResults(),
            'Menunggu pembayaran'=>$this->table('orders')->where('order_status','pending_payment')->countAllResults(),
            'Menunggu verifikasi'=>$this->table('payments')->where('payment_status','submitted')->countAllResults(),
        ];
        $counts=array_count_values(array_column($orders,'order_status'));
        $transactions=[];
        foreach ($orders as $o) {
            $day=substr($o['created_at'],0,10);
            $transactions[$day]=($transactions[$day]??0)+1;
        }
        ksort($transactions);
        $best=$this->table('order_items i')->select('i.product_name,SUM(i.quantity) AS sold')
            ->join('orders o','o.id=i.order_id')->join('payments p','p.order_id=o.id')
            ->where('p.payment_status','verified')->where('o.created_at >=',$from)
            ->where('o.created_at <',date('Y-m-d',strtotime($to.' +1 day')));
        if ($status) $best->where('o.order_status',$status);
        $best=$best->groupBy('i.product_name')->orderBy('sold','DESC')->limit(5)->get()->getResultArray();
        return $this->page('dashboard','Dashboard & Laporan',compact('stats','daily','sum','orders','from','to','status','counts','transactions','best'));
    }
}
