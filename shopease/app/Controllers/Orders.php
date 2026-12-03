<?php
namespace App\Controllers;
use CodeIgniter\Exceptions\PageNotFoundException;
class Orders extends ShopController
{
    private function orders() {
        $q=$this->table('orders o')->select('o.*,p.payment_status,p.proof_file,s.shipment_status,s.courier,s.tracking_number,a.recipient,a.phone,a.address,u.name')->join('users u','u.id=o.user_id')->join('payments p','p.order_id=o.id','left')->join('shipments s','s.order_id=o.id','left')->join('addresses a','s.address_id=a.id','left');
        if (session('role')==='customer') $q->where('o.user_id',session('user_id'));
        return $q;
    }
    private function order($id) { return $this->orders()->where('o.id',$id)->get()->getRowArray() ?? throw PageNotFoundException::forPageNotFound(); }
    public function index() {
        return $this->page('orders',session('role')==='customer'?'Riwayat Pesanan':'Pesanan Masuk',['orders'=>$this->orders()->orderBy('o.id','desc')->get()->getResultArray()]);
    }
    public function detail($id) { return $this->page('order','Detail Pesanan',['o'=>$this->order($id),'events'=>$this->table('order_events')->where('order_id',$id)->orderBy('id')->get()->getResultArray(),'items'=>$this->table('order_items')->where('order_id',$id)->get()->getResultArray()]); }
    public function proof($id) {
        $o=$this->order($id);
        if (!$o['proof_file'] || session('role')==='operator') throw PageNotFoundException::forPageNotFound();
        return $this->response->download(WRITEPATH.'uploads/proofs/'.basename($o['proof_file']),null)->inline();
    }
    private function transition($id,$allowed,$next,callable $change) {
        $this->order($id);
        $db=db_connect(); $db->transBegin();
        try {
            $o=$db->query('SELECT order_status FROM orders WHERE id=? FOR UPDATE',[$id])->getRowArray();
            if (!in_array($o['order_status'],$allowed,true)) throw new \DomainException('Status sudah berubah. Periksa kembali pesanan.');
            $change();
            $this->table('order_events')->insert(['order_id'=>$id,'actor_id'=>session('user_id'),'order_status'=>$next]);
            $this->table('orders')->where('id',$id)->update(['order_status'=>$next]);
            if (!$db->transStatus()) throw new \DomainException('Status gagal disimpan.');
            $db->transCommit();
        } catch (\DomainException $e) { $db->transRollback(); return $this->error('/orders/'.$id,$e->getMessage()); }
        catch (\Throwable $e) { $db->transRollback(); throw $e; }
        return redirect()->to('/orders/'.$id);
    }
    public function upload($id) {
        return $this->transition($id,['pending_payment'],'waiting_verification',function() use ($id) {
            $name=$this->imageFile('proof',WRITEPATH.'uploads/proofs');
            $this->table('payments')->where('order_id',$id)->update(['payment_status'=>'submitted','proof_file'=>$name,'verified_at'=>null,'verified_by'=>null]);
        });
    }
    public function verify($id) {
        $decision=$this->post('decision');
        if (!in_array($decision,['verified','rejected'],true)) return $this->error('/orders/'.$id,'Pilih hasil verifikasi.');
        return $this->transition($id,['waiting_verification'],$decision==='verified'?'processing':'pending_payment',function() use ($id,$decision) {
            $this->table('payments')->where('order_id',$id)->update(['payment_status'=>$decision,'verified_by'=>session('user_id'),'verified_at'=>date('Y-m-d H:i:s')]);
        });
    }
    public function shipment($id) {
        $complete=$this->post('action')==='complete';
        if (!$complete && !$this->validate(['courier'=>'required|max_length[100]','tracking_number'=>'required|max_length[100]'])) return $this->error('/orders/'.$id,'Isi kurir dan resi.');
        return $this->transition($id,[$complete?'shipped':'processing'],$complete?'completed':'shipped',function() use ($id,$complete) {
            $data=$complete?['shipment_status'=>'delivered','delivered_at'=>date('Y-m-d H:i:s')]:['shipment_status'=>'shipped','shipped_at'=>date('Y-m-d H:i:s'),'courier'=>$this->post('courier'),'tracking_number'=>$this->post('tracking_number')];
            $this->table('shipments')->where('order_id',$id)->update($data+['updated_by'=>session('user_id')]);
        });
    }
}
