<?php
namespace App\Controllers;
use CodeIgniter\Exceptions\PageNotFoundException;
abstract class ShopController extends BaseController
{
    protected function table(string $name) { return db_connect()->table($name); }
    protected function page($view, $title, $data = []) {
        $cartCount=0;
        if (session('role')==='customer') {
            $cartCount=(int)$this->table('cart_items i')->selectSum('i.quantity','quantity')
                ->join('carts c','c.id=i.cart_id')->where('c.user_id',session('user_id'))->get()->getRow()->quantity;
        }
        return view('shop/layout', compact('view','title','data','cartCount'));
    }
    protected function post($key) { return trim((string)$this->request->getPost($key)); }
    protected function error($url, $message) { return redirect()->to($url)->with('error',$message); }
    protected function one($table,$id) {
        return $this->table($table)->where('id',$id)->get()->getRowArray() ?? throw PageNotFoundException::forPageNotFound();
    }
    protected function imageFile($field,$folder) {
        $rules = "uploaded[$field]|max_size[$field,2048]|is_image[$field]|mime_in[$field,image/jpeg,image/png,image/webp]|ext_in[$field,jpg,jpeg,png,webp]";
        if (!$this->validate([$field=>$rules])) throw new \DomainException('Pilih JPG, PNG atau WebP maksimal 2 MB.');
        $file=$this->request->getFile($field);
        $name=$file->getRandomName();
        $file->move($folder,$name);
        return $name;
    }
}
