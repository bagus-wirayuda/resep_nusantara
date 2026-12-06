<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\Controller;
use App\Core\Database as DB;
final class LeaderController extends Controller
{
    public function index(): void
    {
        $this->roles('pimpinan');$from=get('from',date('Y-m-01'));$to=get('to',date('Y-m-d'));
        foreach ([$from,$to] as $date) if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$date) || !($d=\DateTimeImmutable::createFromFormat('!Y-m-d',$date)) || $d->format('Y-m-d')!==$date) throw new \App\Core\HttpException(422,'Tanggal laporan tidak valid.');
        if ($from>$to) throw new \App\Core\HttpException(422,'Tanggal awal harus sebelum tanggal akhir.');
        $until=(new \DateTimeImmutable($to))->modify('+1 day')->format('Y-m-d');$params=[$from,$until];
        $stats=DB::one("SELECT COUNT(*) AS orders,COALESCE(SUM(total),0) AS revenue,COALESCE(AVG(total),0) AS average FROM orders WHERE payment_status='Paid' AND order_status<>'Cancelled' AND paid_at>=? AND paid_at<?",$params);
        $stats['sellers']=(int)DB::value("SELECT COUNT(*) FROM users WHERE role='seller' AND is_active=1");
        $expenses=(int)DB::value('SELECT COALESCE(SUM(amount),0) FROM cash_expenses WHERE expense_date>=? AND expense_date<?',$params);
        $stores=DB::all("SELECT s.name,s.city,COUNT(DISTINCT o.id) AS orders,SUM(i.quantity) AS units,SUM(i.line_total) AS revenue FROM order_items i JOIN orders o ON o.id=i.order_id JOIN stores s ON s.user_id=i.seller_user_id WHERE o.payment_status='Paid' AND o.order_status<>'Cancelled' AND o.paid_at>=? AND o.paid_at<? GROUP BY s.id,s.name,s.city ORDER BY revenue DESC",$params);
        $products=DB::all("SELECT i.product_name,SUM(i.quantity) AS units,SUM(i.line_total) AS revenue FROM order_items i JOIN orders o ON o.id=i.order_id WHERE o.payment_status='Paid' AND o.order_status<>'Cancelled' AND o.paid_at>=? AND o.paid_at<? GROUP BY i.product_id,i.product_name ORDER BY revenue DESC LIMIT 10",$params);
        $monthly=DB::all("SELECT DATE_FORMAT(paid_at,'%Y-%m') AS month,COUNT(*) AS orders,SUM(total) AS revenue FROM orders WHERE payment_status='Paid' AND order_status<>'Cancelled' AND paid_at>=? AND paid_at<? GROUP BY month ORDER BY month",$params);
        $pending=['recipes'=>(int)DB::value("SELECT COUNT(*) FROM resep WHERE moderation_status='Pending'"),'products'=>(int)DB::value("SELECT COUNT(*) FROM products WHERE moderation_status='Pending'")];
        if (current_route()==='leader/export') {
            header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="laporan-toko-'.$from.'-'.$to.'.csv"');
            $out=fopen('php://output','w');fwrite($out,"\xEF\xBB\xBF");fputcsv($out,['Toko','Kota','Pesanan','Unit','Penjualan simulasi (Rp)'],',','"','');
            foreach ($stores as $row) { $values=array_values($row);foreach ($values as &$v) if (is_string($v)&&preg_match('/^[=+@\-\t\r]/',$v)) $v="'".$v;unset($v);fputcsv($out,$values,',','"',''); }fclose($out);return;
        }
        $this->view('leader/index',compact('from','to','stats','stores','products','monthly','pending','expenses'),'Laporan pimpinan');
    }
}
