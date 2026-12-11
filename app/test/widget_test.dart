import 'dart:convert';

import 'package:fatoora_app/api_client.dart';
import 'package:fatoora_app/main.dart';
import 'package:fatoora_app/models.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:intl/date_symbol_data_local.dart';

const _expenseJson = {
  'id': 1,
  'merchant': 'الدانوب',
  'vat_number': '300123456700003',
  'invoice_date': '2026-11-02',
  'subtotal': '200.00',
  'vat_amount': '30.00',
  'total': '230.00',
  'currency': 'SAR',
  'category': 'groceries',
  'items': [
    {'name': 'حليب', 'quantity': 2, 'total': 14.5}
  ],
  'needs_review': false,
  'review_notes': [],
};

const _summaryJson = {
  'month': '2026-11',
  'total': 230,
  'vat_total': 30,
  'count': 1,
  'needs_review': 0,
  'by_category': [
    {'category': 'groceries', 'total': 230, 'count': 1}
  ],
};

http.Response _json(Object body, [int status = 200]) => http.Response.bytes(
      utf8.encode(jsonEncode(body)),
      status,
      headers: {'content-type': 'application/json'},
    );

void main() {
  setUpAll(() => initializeDateFormatting('ar'));

  test('parses Laravel decimal strings into numbers', () {
    final e = Expense.fromJson(_expenseJson);
    expect(e.total, 230.0);
    expect(e.vatAmount, 30.0);
    expect(e.items.single.name, 'حليب');
    expect(e.invoiceDate, DateTime(2026, 11, 2));
  });

  test('API errors surface the server message', () async {
    final api = ApiClient(
      baseUrl: 'http://test/api',
      client: MockClient((_) async => _json({'message': 'الصورة لا تبدو فاتورة أو إيصالاً'}, 422)),
    );
    expect(
      () => api.expenses('2026-11'),
      throwsA(isA<ApiException>().having((e) => e.message, 'message', 'الصورة لا تبدو فاتورة أو إيصالاً')),
    );
  });

  testWidgets('home screen shows monthly total and expenses', (tester) async {
    final api = ApiClient(
      baseUrl: 'http://test/api',
      client: MockClient((request) async =>
          request.url.path.endsWith('/summary') ? _json(_summaryJson) : _json([_expenseJson])),
    );

    await tester.pumpWidget(FatooraApp(api: api));
    await tester.pumpAndSettle();

    expect(find.text('الدانوب'), findsOneWidget);
    expect(find.text('230.00 ر.س'), findsWidgets);
    expect(find.text('بقالة'), findsWidgets);
  });
}
