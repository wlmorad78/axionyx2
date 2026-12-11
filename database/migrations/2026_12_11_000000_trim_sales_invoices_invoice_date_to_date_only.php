<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * إزالة الوقت من عمود sales_invoices.invoice_date.
 *
 * قبل التعديل كانت القيمة متخزّنة كـ "2026-12-10 00:00:00" (لأن قاعدة SQLite
 * بتخزّن قيم الـ date cast بصيغة الاتصال Y-m-d H:i:s). الوقت كان دايرًا صفر
 * لأن الساعة الحقيقية متخزّنة في العمود المنفصل invoice_time، فالقصّ ده
 * بدون أي فقدان بيانات.
 *
 * الشرط أدناه بيقصّ الصفوف اللي نصها بالظبط "YYYY-MM-DD 00:00:00" فقط،
 * أي صيغة تانية بتسيبها زي ما هي.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            UPDATE sales_invoices
               SET invoice_date = SUBSTR(invoice_date, 1, 10)
             WHERE LENGTH(invoice_date) = 19
               AND SUBSTR(invoice_date, 11, 9) = ' 00:00:00'
               AND invoice_date LIKE '____-__-__%'
        ");
    }

    public function down(): void
    {
        DB::statement("
            UPDATE sales_invoices
               SET invoice_date = invoice_date || ' 00:00:00'
             WHERE LENGTH(invoice_date) = 10
               AND invoice_date LIKE '____-__-__'
        ");
    }
};
