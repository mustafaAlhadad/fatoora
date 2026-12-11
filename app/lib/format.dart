import 'package:intl/intl.dart';

final _money = NumberFormat('#,##0.00', 'en');

String formatMoney(double value, [String currency = 'SAR']) =>
    '${_money.format(value)} ${currency == 'SAR' ? 'ر.س' : currency}';

String formatDate(DateTime date) => DateFormat('d MMMM yyyy', 'ar').format(date);

String formatMonth(DateTime month) => DateFormat('MMMM yyyy', 'ar').format(month);

String monthKey(DateTime month) => DateFormat('yyyy-MM').format(month);

String dateKey(DateTime date) => DateFormat('yyyy-MM-dd').format(date);
