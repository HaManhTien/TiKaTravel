<?php
class BookingController extends Controller {
    public function create(): void {
        $this->requireLogin();
        if($_SERVER['REQUEST_METHOD']==='POST'){ try { $id=$this->model('Booking')->create((int)$_SESSION['user']['id'],(int)$_POST['tour_id'],max(1,(int)$_POST['quantity']),$_POST['departure_date'],$_POST['payment_method']??'cash'); $_SESSION['flash']='Đặt tour thành công. Mã đặt tour #'.$id.'. Trạng thái: chờ xác nhận.'; $this->redirect('/bookings'); } catch(Throwable $e){$_SESSION['flash']=$e->getMessage();$this->redirect('/tours');} }
        $this->redirect('/tours');
    }
    public function history(): void { $this->requireLogin();$this->view('bookings/history',['bookings'=>$this->model('Booking')->byUser((int)$_SESSION['user']['id'])]); }
}
