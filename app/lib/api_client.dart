import 'dart:convert';

import 'package:http/http.dart' as http;
import 'package:http_parser/http_parser.dart';
import 'package:image_picker/image_picker.dart';

import 'config.dart';
import 'models.dart';

class ApiException implements Exception {
  ApiException(this.message);

  final String message;

  @override
  String toString() => message;
}

class ApiClient {
  ApiClient({http.Client? client, this.baseUrl = apiBaseUrl}) : _http = client ?? http.Client();

  final http.Client _http;
  final String baseUrl;

  static const _headers = {'Accept': 'application/json', 'Content-Type': 'application/json'};

  Future<List<Expense>> expenses(String month) async {
    final data = await _get('/expenses?month=$month') as List;
    return data.map((e) => Expense.fromJson(e as Map<String, dynamic>)).toList();
  }

  Future<MonthSummary> summary(String month) async =>
      MonthSummary.fromJson(await _get('/summary?month=$month') as Map<String, dynamic>);

  /// Upload a receipt photo; the server reads it with AI and returns the saved expense.
  Future<Expense> scanReceipt(XFile photo) async {
    final request = http.MultipartRequest('POST', Uri.parse('$baseUrl/receipts'))
      ..headers['Accept'] = 'application/json'
      ..files.add(http.MultipartFile.fromBytes(
        'receipt',
        await photo.readAsBytes(),
        filename: photo.name,
        contentType: _mediaType(photo),
      ));

    final response = await http.Response.fromStream(await _http.send(request));
    return Expense.fromJson(_decode(response) as Map<String, dynamic>);
  }

  Future<Expense> update(int id, Map<String, dynamic> fields) async {
    final response = await _http.patch(
      Uri.parse('$baseUrl/expenses/$id'),
      headers: _headers,
      body: jsonEncode(fields),
    );
    return Expense.fromJson(_decode(response) as Map<String, dynamic>);
  }

  Future<void> delete(int id) async {
    _decode(await _http.delete(Uri.parse('$baseUrl/expenses/$id'), headers: _headers));
  }

  String receiptImageUrl(int id) => '$baseUrl/expenses/$id/receipt';

  Future<Object?> _get(String path) async =>
      _decode(await _http.get(Uri.parse('$baseUrl$path'), headers: _headers));

  Object? _decode(http.Response response) {
    final body = response.body.isEmpty ? null : jsonDecode(utf8.decode(response.bodyBytes));
    if (response.statusCode >= 200 && response.statusCode < 300) return body;

    // Laravel returns {"message": "..."} for both validation and app errors
    final message = body is Map && body['message'] is String
        ? body['message'] as String
        : 'خطأ في الخادم (${response.statusCode})';
    throw ApiException(message);
  }

  static MediaType _mediaType(XFile photo) {
    final name = photo.name.toLowerCase();
    if (name.endsWith('.png')) return MediaType('image', 'png');
    if (name.endsWith('.webp')) return MediaType('image', 'webp');
    return MediaType('image', 'jpeg');
  }
}
