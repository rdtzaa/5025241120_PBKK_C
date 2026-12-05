<?php
namespace App\Controllers;
use App\Models\ProductModel;
use CodeIgniter\Exceptions\PageNotFoundException;
class Store extends ShopController
{
    public function about() { return $this->page('info','Tentang ShopEase'); }
    public function contact() { return $this->page('info','Hubungi Kami'); }
    public function home() { return $this->catalog(true); }
    public function catalog($home=false) {
        $model=(new ProductModel())->catalog();
        $q=trim((string)$this->request->getGet('q'));
        $category=(int)$this->request->getGet('category');
        $sort=$this->request->getGet('sort');
        if ($q!=='') $model->like('products.name',$q);
        if ($category) $model->where('products.id_category',$category);
        if (in_array($sort,['asc','desc'],true)) $model->orderBy('price',$sort);
        $model->orderBy('products.id_product','desc');
        $products=$model->paginate(8);
        $pager=$model->pager;
        $categories=$this->table('categories')->orderBy('name')->get()->getResultArray();
        $popular=$home ? db_connect()->query("SELECT p.id,p.name,SUM(i.quantity) sold FROM order_items i JOIN products p ON p.id=i.product_id JOIN payments pay ON pay.order_id=i.order_id WHERE p.status='tersedia' AND pay.payment_status='verified' GROUP BY p.id_product,p.name ORDER BY sold DESC LIMIT 4")->getResultArray() : [];
        return $this->page('catalog',$home?'Beranda':'Katalog Produk',compact('products','pager','categories','home','sort','category','q','popular'));
    }
    public function product($id) {
        $p=(new ProductModel())->catalog()->where('products.id_product',$id)->first() ?? throw PageNotFoundException::forPageNotFound();
        return $this->page('product',$p['name'],compact('p'));
    }
}
