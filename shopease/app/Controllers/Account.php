<?php
namespace App\Controllers;
class Account extends ShopController
{
    public function register() {
        if (!$this->request->is('post')) return $this->page('auth','Daftar');
        if (!$this->validate(['name'=>'required|max_length[100]','email'=>'required|valid_email|max_length[100]|is_unique[users.email]','password'=>'required|min_length[8]|max_length[72]'])) return $this->error('/register','Periksa nama, email unik, dan kata sandi 8–72 karakter.');
        $this->table('users')->insert(['name'=>$this->post('name'),'email'=>$this->post('email'),'password'=>password_hash($this->request->getPost('password'),PASSWORD_DEFAULT),'role'=>'customer']);
        return redirect()->to('/login')->with('message','Akun dibuat. Silakan masuk.');
    }
    public function login() {
        if (!$this->request->is('post')) return $this->page('auth','Masuk');
        $u=$this->table('users')->where('email',$this->post('email'))->get()->getRowArray();
        if (!$u || !password_verify((string)$this->request->getPost('password'),$u['password'])) return $this->error('/login','Email atau kata sandi salah.');
        session()->regenerate(true);
        session()->set(['user_id'=>$u['id'],'role'=>$u['role'],'name'=>$u['name']]);
        return redirect()->to(match($u['role']){'admin'=>'/admin/dashboard','operator'=>'/admin/orders',default=>'/'});
    }
    public function logout() { session()->destroy(); return redirect()->to('/'); }
}
