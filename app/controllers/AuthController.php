<?php
class AuthController extends Controller {
    public function login(): void {
        if($_SERVER['REQUEST_METHOD']==='POST'){ $u=$this->model('User')->findByEmail(trim($_POST['email']??'')); if($u && password_verify($_POST['password']??'',$u['password'])){session_regenerate_id(true);$_SESSION['user']=['id'=>$u['id'],'name'=>$u['name'],'email'=>$u['email'],'role'=>$u['role']];$this->redirect($u['role']==='admin'?'/admin':'/');} $_SESSION['flash']='Email hoặc mật khẩu không chính xác.'; }
        $this->view('auth/login');
    }
    public function register(): void {
        if($_SERVER['REQUEST_METHOD']==='POST'){ $name=trim($_POST['name']??'');$email=trim($_POST['email']??'');$pass=$_POST['password']??'';
            if($name && filter_var($email,FILTER_VALIDATE_EMAIL) && strlen($pass)>=8 && !$this->model('User')->findByEmail($email)){ $this->model('User')->create($name,$email,$pass);$_SESSION['flash']='Tạo tài khoản thành công. Hãy đăng nhập.';$this->redirect('/auth/login');}
            $_SESSION['flash']='Thông tin chưa hợp lệ, hoặc email đã được sử dụng.';
        } $this->view('auth/register');
    }
    public function logout(): void { $_SESSION=[];session_destroy();header('Location: '.BASE_URL.'/');exit; }
}
