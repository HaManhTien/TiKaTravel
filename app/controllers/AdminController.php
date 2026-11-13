<?php
class AdminController extends Controller {
    public function index(): void { $this->requireAdmin();$this->view('admin/dashboard',['stats'=>$this->model('Analytics')->summary(),'bookings'=>$this->model('Booking')->all()]); }
    public function tours(): void { $this->requireAdmin();$this->view('admin/tours',['tours'=>$this->model('Tour')->adminAll()]); }
    public function saveTour(): void { $this->requireAdmin(); if($_SERVER['REQUEST_METHOD']==='POST'){ $this->model('Tour')->save($_POST);$_SESSION['flash']='Đã thêm tour mới.';} $this->redirect('/admin/tours'); }
    public function demand(): void { $this->requireAdmin();$this->view('admin/demand',['rows'=>$this->model('Analytics')->demand()]); }
}
