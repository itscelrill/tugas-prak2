import 'package:pdf/pdf.dart';
import 'package:pdf/widgets.dart' as pw;
import 'package:printing/printing.dart';
import '../../core/constants/app_constants.dart';
import '../../core/utils/date_time_utils.dart';
import '../models/attendance_record.dart';
import '../models/branch_policy.dart';

class PdfExportService {
  static Future<void> printAttendanceReport({
    required List<AttendanceRecord> records,
    required BranchPolicy policy,
    required String titleSubtitle,
    required String printedBy,
  }) async {
    final doc = pw.Document();

    final rows = records.map((r) {
      final eval = DateTimeUtils.evaluateAttendance(
        checkIn: r.checkIn,
        checkOut: r.checkOut,
        policyCheckIn: policy.checkinTime,
        lateToleranceMinutes: policy.lateTolerance,
        policyCheckOut: policy.checkoutTime,
      );
      return [
        DateTimeUtils.formatDateId(r.date),
        r.name,
        r.checkIn ?? '-',
        eval.checkInStatus,
        r.checkOut ?? '-',
        eval.checkOutStatus,
        r.overtimeCheckIn ?? '-',
        r.overtimeCheckOut ?? '-',
        DateTimeUtils.formatDuration(eval.workDurationMinutes),
      ];
    }).toList();

    doc.addPage(
      pw.MultiPage(
        pageFormat: PdfPageFormat.a4.landscape,
        margin: const pw.EdgeInsets.all(24),
        build: (context) => [
          pw.Container(
            padding: const pw.EdgeInsets.only(bottom: 12),
            decoration: const pw.BoxDecoration(
              border: pw.Border(bottom: pw.BorderSide(color: PdfColors.blue900, width: 1.5)),
            ),
            child: pw.Row(
              mainAxisAlignment: pw.MainAxisAlignment.spaceBetween,
              children: [
                pw.Column(
                  crossAxisAlignment: pw.CrossAxisAlignment.start,
                  children: [
                    pw.Text(
                      'PT BANK MANDIRI TASPEN - KCP CIBINONG',
                      style: pw.TextStyle(
                        fontSize: 15,
                        fontWeight: pw.FontWeight.bold,
                        color: PdfColors.blue900,
                      ),
                    ),
                    pw.SizedBox(height: 2),
                    pw.Text(
                      'Laporan Kehadiran Karyawan (SinerGo) - $titleSubtitle',
                      style: const pw.TextStyle(fontSize: 11, color: PdfColors.grey700),
                    ),
                  ],
                ),
                pw.Text(
                  'Dicetak: ${DateTimeUtils.formatDateId(DateTimeUtils.toIsoDate(DateTimeUtils.nowWib()))}\nOleh: $printedBy',
                  textAlign: pw.TextAlign.right,
                  style: const pw.TextStyle(fontSize: 9, color: PdfColors.grey700),
                ),
              ],
            ),
          ),
          pw.SizedBox(height: 14),
          pw.TableHelper.fromTextArray(
            headers: const [
              'Tanggal',
              'Nama Pegawai',
              'Masuk',
              'Status Masuk',
              'Pulang',
              'Status Pulang',
              'Mulai Lembur',
              'Selesai Lembur',
              'Durasi Kerja',
            ],
            data: rows,
            headerStyle: pw.TextStyle(
              fontWeight: pw.FontWeight.bold,
              color: PdfColors.white,
              fontSize: 9,
            ),
            headerDecoration: const pw.BoxDecoration(color: PdfColors.blue900),
            cellStyle: const pw.TextStyle(fontSize: 8.5),
            cellPadding: const pw.EdgeInsets.symmetric(horizontal: 6, vertical: 5),
            oddRowDecoration: const pw.BoxDecoration(color: PdfColors.grey100),
          ),
          pw.SizedBox(height: 18),
          pw.Align(
            alignment: pw.Alignment.centerRight,
            child: pw.Text(
              '${AppConstants.branchName} • Sumber Database: ${AppConstants.dbName}',
              style: const pw.TextStyle(fontSize: 8, color: PdfColors.grey600),
            ),
          ),
        ],
      ),
    );

    await Printing.layoutPdf(
      onLayout: (format) async => doc.save(),
      name: 'Laporan_Absensi_SinerGo_Mandiri_Taspen.pdf',
    );
  }
}
