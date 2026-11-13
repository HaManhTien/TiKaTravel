<!doctype html>
<html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'TeKaTravel - Khám phá hành trình') ?></title><link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css"></head><body>
<header class="site-header"><div class="container nav"><a class="brand" href="<?= BASE_URL ?>/"><span class="brand-mark">T</span><span>TeKa<span class="brand-accent">Travel</span><small>Đi để trải nghiệm</small></span></a>
<nav><a href="<?= BASE_URL ?>/tours">Khám phá tour</a><?php if(!empty($_SESSION['user'])): ?><a href="<?= BASE_URL ?>/bookings">Đơn đặt tour</a><?php if($_SESSION['user']['role']==='admin'): ?><a href="<?= BASE_URL ?>/admin">Quản trị</a><?php endif; ?><span class="welcome">Xin chào, <?= e($_SESSION['user']['name']) ?></span><a class="btn btn-outline" href="<?= BASE_URL ?>/auth/logout">Đăng xuất</a><?php else: ?><a href="<?= BASE_URL ?>/auth/login">Đăng nhập</a><a class="btn btn-primary" href="<?= BASE_URL ?>/auth/register">Đăng ký</a><?php endif; ?></nav></div></header>
<main><?php flash(); ?>
