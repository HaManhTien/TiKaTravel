<?php
class HomeController extends Controller {
    public function index(): void { $this->view('home/index',['tours'=>$this->model('Tour')->all()]); }
}
