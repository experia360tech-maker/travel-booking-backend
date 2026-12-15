<?php

namespace App\Http\Controllers;

use App\DashboardInsights;
use Dompdf\Dompdf;
use Illuminate\Http\Request;
use Shuchkin\SimpleXLSXGen;

class ReportController extends Controller
{
    public function download(Request $request, string $format, DashboardInsights $insights)
    {
        abort_unless($request->user()->is_admin, 403);
        $request->validate(['period' => 'sometimes|in:daily,weekly,monthly']);
        $period = $request->input('period', 'daily');
        $rows = [['Period start (IST)', 'Bookings', 'Cancelled', 'Reserved INR', 'Cancelled INR']];
        foreach ($insights->trend($period) as $date => $row) {
            $rows[] = [$date, $row['bookings'], $row['cancelled'], $row['reserved']/100, $row['voided']/100];
        }

        if ($format === 'xlsx') {
            $content = (string) SimpleXLSXGen::fromArray($rows, 'Bookings');
            $mime = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
        } else {
            $pdf = new Dompdf();
            $pdf->loadHtml(view('admin.report', compact('period','rows'))->render());
            $pdf->render();
            $content = $pdf->output();
            $mime = 'application/pdf';
        }

        return response($content, 200, ['Content-Type' => $mime,
            'Content-Disposition' => 'attachment; filename="wayline-'.$period.'.'.$format.'"']);
    }
}
