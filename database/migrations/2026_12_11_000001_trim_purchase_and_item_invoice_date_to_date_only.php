<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * إزالة الوقت من عمودي:
 *   - purchase_invoices.invoice_date
 *   - sales_invoice_items.invoice_date
 *
 * نفس سبب مايجريشن 2026_12_11_000000: قاعدة SQLite بتخزّن قيم الـ date cast
 * بصيغة الاتصال (Y-m-d H:i:s) فيظهر "2026-10-01 00:00:00". الوقت كان دايرًا
 * صفر دايمًا (الساعة الحقيقية في عمود invoice_time)، فالقصّ ده بدون فقدان بيانات.
 *
 * الشرط أدناه بيشتغل فقط على الصفوف اللي نصها بالظبط "YYYY-MM-DD 00:00:00"؛
 * أي قيمة تانية (NULL / فاضية / صيغة مختلفة) بتسيبها زي ما هي.
 */
return new class extends Migration
{
    private const TABLES = ['purchase_invoices', 'sales_invoice_items'];

    private const SQL_TRIM = '
        UPDATE {table}
           SET invoice_date = SUBSTR(invoice_date, 1, 10)
         WHERE LENGTH(invoice_date) = 19
           AND SUBSTR(invoice_date, 11, 9) = \' 00:00:00\'
           AND invoice_date LIKE \'____-__-__%\'
    ';

    private const SQL_RESTORE = '
        UPDATE {table}
           SET invoice_date = invoice_date || \' 00:00:00\'
         WHERE LENGTH(invoice_date) = 10
           AND invoice_date LIKE \'____-__-__\'
    ';

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            DB::statement(str_replace('{table}', $table, self::SQL_TRIM));
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            DB::statement(str_replace('{table}', $table, self::SQL_RESTORE));
        }
    }
};
