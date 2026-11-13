<?php
class ReviewController extends Controller {
    public function create(): void { $this->requireLogin(); if($_SERVER['REQUEST_METHOD']==='POST'){ $this->model('Review')->add((int)$_SESSION['user']['id'],(int)$_POST['tour_id'],max(1,min(5,(int)$_POST['rating'])),trim($_POST['content']??''));$_SESSION['flash']='Đã gửi đánh giá.';$this->redirect('/tour?id='.(int)$_POST['tour_id']); } $this->redirect('/tours'); }
}
