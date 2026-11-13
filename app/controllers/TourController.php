<?php
class TourController extends Controller {
    public function index(): void { $q=trim($_GET['q']??''); $this->view('tours/index',['tours'=>$this->model('Tour')->all($q),'q'=>$q]); }
    public function detail(): void { $id=(int)($_GET['id']??0); $tour=$this->model('Tour')->find($id); if(!$tour){http_response_code(404);exit('Không tìm thấy tour.');} $this->view('tours/detail',['tour'=>$tour,'reviews'=>$this->model('Review')->forTour($id)]); }
}
