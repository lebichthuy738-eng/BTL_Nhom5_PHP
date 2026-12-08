<?php
/** MODULE E - Dashboard tổng quan, hiển thị khác nhau theo quyền. */
class DashboardController extends Controller
{
    public function index(): void
    {
        $today = date('Y-m-d');
        $admin = Auth::isAdmin();
        $uid = $admin ? null : Auth::id();
        $this->render('dashboard/index', [
            'admin'  => $admin,
            'today'  => Report::summary($today, $today, $uid),
            'month'  => $admin ? Report::summary(date('Y-m-01'), $today) : null,
            'recent' => Report::recentSales($uid, 10),
            'alerts' => $admin ? ['low' => count(Alert::lowStock()), 'exp' => count(Alert::expiring())] : null,
        ]);
    }
}
