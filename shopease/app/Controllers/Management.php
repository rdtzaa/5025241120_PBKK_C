<?php
namespace App\Controllers;
class Management extends ShopController
{
    public function listing($kind) {
        return $this->page('manage',$kind==='products'?'Produk':'Kategori',['kind'=>$kind,'rows'=>$this->table($kind)->orderBy('id','desc')->get()->getResultArray(),'categories'=>$this->table('categories')->get()->getResultArray()]);
    }
    public function edit($kind,$id,$action) {
        $url='/admin/'.$kind;
        if ($id) $this->one($kind,$id);
        if ($action==='delete') {
            if ($kind==='categories' && $this->table('products')->where('category_id',$id)->countAllResults()) return $this->error($url,'Kategori masih digunakan produk.');
            if ($kind==='products') $this->table($kind)->where('id',$id)->update(['status'=>'inactive']);
            else $this->table($kind)->where('id',$id)->delete();
        } else {
            $rules=['name'=>'required|max_length['.($kind==='products'?150:100).']','description'=>'permit_empty|max_length[10000]'];
            if ($kind==='products') $rules+=['category_id'=>'required|is_not_unique[categories.id]','price'=>'required|decimal|greater_than[0]|less_than[10000000000]','stock'=>'required|is_natural|less_than[2147483648]','status'=>'required|in_list[active,inactive]'];
            if (!$this->validate($rules)) return $this->error($url,'Periksa nama, kategori, harga, stok dan status.');
            $data=array_map(fn($key)=>$this->post($key),array_combine(array_keys($rules),array_keys($rules)));
            if ($kind==='products' && $this->request->getFile('image')?->getError()!==UPLOAD_ERR_NO_FILE && $this->request->getFile('image')) {
                try { $data['image']='uploads/products/'.$this->imageFile('image',FCPATH.'uploads/products'); }
                catch (\DomainException $e) { return $this->error($url,$e->getMessage()); }
            }
            if ($kind==='categories') {
                $data['slug']=url_title($data['name'],'-',true);
                if ($this->table($kind)->where('slug',$data['slug'])->where('id !=',$id)->countAllResults()) return $this->error($url,'Nama kategori sudah digunakan.');
            }
            if ($id) $this->table($kind)->where('id',$id)->update($data); else $this->table($kind)->insert($data);
        }
        return redirect()->to($url)->with('message','Perubahan tersimpan.');
    }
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
        $stats=['Produk'=>$this->table('products')->countAllResults(),'Pelanggan'=>$this->table('users')->where('role','customer')->countAllResults(),'Pesanan'=>$this->table('orders')->countAllResults(),'Menunggu pembayaran'=>$this->table('orders')->where('order_status','pending_payment')->countAllResults(),'Menunggu verifikasi'=>$this->table('payments')->where('payment_status','submitted')->countAllResults()];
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
