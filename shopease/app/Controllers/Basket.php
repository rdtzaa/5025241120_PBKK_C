<?php
namespace App\Controllers;
use App\Models\ShoppingCart;
class Basket extends ShopController
{
    private function basket() { return new ShoppingCart((int)session('user_id')); }
    public function cart() { return $this->page('cart','Keranjang Belanja',['items'=>$this->basket()->items(),'checkout'=>false]); }
    public function change($id,$action) {
        try { $this->basket()->change($id,$action,filter_var($this->post('quantity'),FILTER_VALIDATE_INT)); }
        catch (\DomainException $e) { return $this->error('/cart',$e->getMessage()); }
        return redirect()->to('/cart');
    }
    public function checkout() {
        if (!$this->request->is('post')) return $this->page('cart','Checkout',['items'=>$this->basket()->items(),'checkout'=>true,'addresses'=>$this->table('addresses')->where('user_id',session('user_id'))->get()->getResultArray()]);
        $id=(int)$this->post('address_id');
        if (!$id && !$this->validate(['recipient'=>'required|max_length[100]','phone'=>'required|regex_match[/^[+0-9 ()-]{7,25}$/]','address'=>'required|max_length[1000]'])) return $this->error('/checkout','Lengkapi penerima, telepon dan alamat.');
        try { $order=$this->basket()->checkout($id,['recipient'=>$this->post('recipient'),'phone'=>$this->post('phone'),'address'=>$this->post('address')]); }
        catch (\DomainException $e) { return $this->error('/checkout',$e->getMessage()); }
        return redirect()->to('/orders/'.$order);
    }
}
