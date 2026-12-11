/// Laravel's decimal cast sends amounts as strings ("230.00"), so parse defensively.
double? _toDouble(Object? v) => switch (v) {
      null => null,
      num n => n.toDouble(),
      String s => double.tryParse(s),
      _ => null,
    };

class ExpenseItem {
  ExpenseItem({required this.name, required this.quantity, required this.total});

  final String name;
  final double quantity;
  final double total;

  factory ExpenseItem.fromJson(Map<String, dynamic> json) => ExpenseItem(
        name: json['name'] as String? ?? '',
        quantity: _toDouble(json['quantity']) ?? 1,
        total: _toDouble(json['total']) ?? 0,
      );
}

class Expense {
  Expense({
    required this.id,
    required this.merchant,
    required this.invoiceDate,
    required this.total,
    required this.category,
    this.vatNumber,
    this.subtotal,
    this.vatAmount,
    this.currency = 'SAR',
    this.items = const [],
    this.needsReview = false,
    this.reviewNotes = const [],
  });

  final int id;
  final String merchant;
  final String? vatNumber;
  final DateTime invoiceDate;
  final double? subtotal;
  final double? vatAmount;
  final double total;
  final String currency;
  final String category;
  final List<ExpenseItem> items;
  final bool needsReview;
  final List<String> reviewNotes;

  factory Expense.fromJson(Map<String, dynamic> json) => Expense(
        id: json['id'] as int,
        merchant: json['merchant'] as String,
        vatNumber: json['vat_number'] as String?,
        invoiceDate: DateTime.parse(json['invoice_date'] as String),
        subtotal: _toDouble(json['subtotal']),
        vatAmount: _toDouble(json['vat_amount']),
        total: _toDouble(json['total']) ?? 0,
        currency: json['currency'] as String? ?? 'SAR',
        category: json['category'] as String? ?? 'other',
        items: (json['items'] as List? ?? [])
            .map((e) => ExpenseItem.fromJson(e as Map<String, dynamic>))
            .toList(),
        needsReview: json['needs_review'] as bool? ?? false,
        reviewNotes: (json['review_notes'] as List? ?? []).cast<String>(),
      );
}

class CategoryTotal {
  CategoryTotal(this.category, this.total, this.count);

  final String category;
  final double total;
  final int count;
}

class MonthSummary {
  MonthSummary({
    required this.total,
    required this.vatTotal,
    required this.count,
    required this.needsReview,
    required this.byCategory,
  });

  final double total;
  final double vatTotal;
  final int count;
  final int needsReview;
  final List<CategoryTotal> byCategory;

  factory MonthSummary.fromJson(Map<String, dynamic> json) => MonthSummary(
        total: _toDouble(json['total']) ?? 0,
        vatTotal: _toDouble(json['vat_total']) ?? 0,
        count: json['count'] as int? ?? 0,
        needsReview: json['needs_review'] as int? ?? 0,
        byCategory: (json['by_category'] as List? ?? [])
            .map((e) => CategoryTotal(
                  e['category'] as String,
                  _toDouble(e['total']) ?? 0,
                  e['count'] as int? ?? 0,
                ))
            .toList(),
      );
}
