<?php
namespace App\Models;
use DomainException;
class ShoppingCart
{
    private $db;
    public function __construct(private int $user) { $this->db=db_connect(); }
    private function lockCart() {
        $this->db->query('INSERT INTO carts(user_id) VALUES (?) ON DUPLICATE KEY UPDATE user_id=VALUES(user_id)',[$this->user]);
        return $this->db->query('SELECT id FROM carts WHERE user_id=? FOR UPDATE',[$this->user])->getRow()->id;
    }
    public function items($lock=false) {
        return $this->db->query('SELECT p.*,i.quantity FROM carts c JOIN cart_items i ON i.cart_id=c.id JOIN products p ON p.id_product=i.product_id WHERE c.user_id=? ORDER BY p.id_product'.($lock?' FOR UPDATE':''),[$this->user])->getResultArray();
    }
    private function transaction(callable $work) {
        $this->db->transBegin();
        try {
            $result=$work($this->lockCart());
            if (!$this->db->transStatus()) throw new DomainException('Perubahan gagal disimpan.');
            $this->db->transCommit();
            return $result;
        } catch (\Throwable $e) { $this->db->transRollback(); throw $e; }
    }
    public function change($id,$action,$quantity) {
        $this->transaction(function($cart) use ($id,$action,$quantity) {
            $item=fn()=>$this->db->table('cart_items')->where(['cart_id'=>$cart,'product_id'=>$id]);
            if ($action==='remove') { $item()->delete(); return; }
            $product=$this->db->query('SELECT stock,status FROM products WHERE id_product=? FOR UPDATE',[$id])->getRowArray();
            $existing=$item()->get()->getRowArray();
            if (!$quantity || $quantity<1) throw new DomainException('Jumlah harus bilangan bulat positif.');
            if ($action==='add') $quantity+=(int)($existing['quantity']??0);
            if (!$product || $product['status']!=='tersedia' || $quantity>$product['stock']) throw new DomainException('Stok tersedia tidak mencukupi.');
            if ($existing) $item()->update(['quantity'=>$quantity]);
            elseif ($action==='add') $this->db->table('cart_items')->insert(['cart_id'=>$cart,'product_id'=>$id,'quantity'=>$quantity]);
        });
    }
    public function checkout($addressId,$address) {
        return $this->transaction(function($cart) use ($addressId,$address) {
            $items=$this->items(true);
            if (!$items) throw new DomainException('Keranjang masih kosong.');
            $addresses=$this->db->table('addresses');
            if ($addressId) {
                if (!$addresses->where(['id'=>$addressId,'user_id'=>$this->user])->countAllResults()) throw new DomainException('Alamat tidak tersedia.');
            } else {
                $addresses->insert(['user_id'=>$this->user]+$address);
                $addressId=$this->db->insertID();
            }
            $total=0;
            foreach ($items as $p) {
                if ($p['status']!=='tersedia' || $p['quantity']>$p['stock']) throw new DomainException('Periksa kembali stok '.$p['name'].'.');
                $total+=round($p['price']*100)*$p['quantity'];
            }
            $this->db->table('orders')->insert(['user_id'=>$this->user,'order_number'=>'SE-'.date('ymd').'-'.bin2hex(random_bytes(5)),'subtotal'=>$total/100,'total'=>$total/100]);
            $id=$this->db->insertID();
            $this->db->table('order_events')->insert(['order_id'=>$id,'actor_id'=>$this->user,'order_status'=>'pending_payment']);
            foreach ($items as $p) {
                $this->db->table('order_items')->insert(['order_id'=>$id,'product_id'=>$p['id_product'],'product_name'=>$p['name'],'price'=>$p['price'],'quantity'=>$p['quantity'],'subtotal'=>round($p['price']*100)*$p['quantity']/100]);
                $this->db->table('products')->where('id_product',$p['id_product'])->decrement('stock',$p['quantity']);
            }
            $this->db->table('payments')->insert(['order_id'=>$id,'amount'=>$total/100]);
            $this->db->table('shipments')->insert(['order_id'=>$id,'address_id'=>$addressId]);
            $this->db->table('cart_items')->where('cart_id',$cart)->delete();
            return $id;
        });
    }
}
