import 'package:flutter/material.dart';

import '../api_client.dart';
import '../categories.dart';
import '../format.dart';
import '../models.dart';

/// Shows what the AI read from the receipt and lets the user correct it before trusting it.
class ExpenseScreen extends StatefulWidget {
  const ExpenseScreen({super.key, required this.api, required this.expense});

  final ApiClient api;
  final Expense expense;

  @override
  State<ExpenseScreen> createState() => _ExpenseScreenState();
}

class _ExpenseScreenState extends State<ExpenseScreen> {
  final _form = GlobalKey<FormState>();
  late final _merchant = TextEditingController(text: widget.expense.merchant);
  late final _total = TextEditingController(text: widget.expense.total.toStringAsFixed(2));
  late final _vat = TextEditingController(text: widget.expense.vatAmount?.toStringAsFixed(2) ?? '');
  late String _category = widget.expense.category;
  late DateTime _date = widget.expense.invoiceDate;
  bool _saving = false;

  @override
  void dispose() {
    _merchant.dispose();
    _total.dispose();
    _vat.dispose();
    super.dispose();
  }

  Future<void> _save() async {
    if (!_form.currentState!.validate()) return;
    setState(() => _saving = true);
    final total = double.parse(_total.text);
    final vat = _vat.text.isEmpty ? null : double.parse(_vat.text);
    try {
      await widget.api.update(widget.expense.id, {
        'merchant': _merchant.text.trim(),
        'total': total,
        'vat_amount': vat,
        'subtotal': vat == null ? null : double.parse((total - vat).toStringAsFixed(2)),
        'category': _category,
        'invoice_date': dateKey(_date),
      });
      if (mounted) Navigator.pop(context, true);
    } on ApiException catch (e) {
      _snack(e.message);
    } catch (_) {
      _snack('تعذر الحفظ، تحقق من الاتصال');
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  Future<void> _delete() async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('حذف الفاتورة؟'),
        content: const Text('سيتم حذف المصروف وصورة الفاتورة.'),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context, false), child: const Text('إلغاء')),
          FilledButton(onPressed: () => Navigator.pop(context, true), child: const Text('حذف')),
        ],
      ),
    );
    if (confirmed != true) return;
    try {
      await widget.api.delete(widget.expense.id);
      if (mounted) Navigator.pop(context, true);
    } catch (_) {
      _snack('تعذر الحذف');
    }
  }

  Future<void> _pickDate() async {
    final picked = await showDatePicker(
      context: context,
      initialDate: _date,
      firstDate: DateTime(2020),
      lastDate: DateTime.now(),
    );
    if (picked != null) setState(() => _date = picked);
  }

  void _snack(String message) {
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(message)));
  }

  String? _amount(String? v, {bool required = true}) {
    if (v == null || v.isEmpty) return required ? 'مطلوب' : null;
    final n = double.tryParse(v);
    if (n == null || n < 0) return 'رقم غير صالح';
    return null;
  }

  @override
  Widget build(BuildContext context) {
    final e = widget.expense;
    final theme = Theme.of(context);

    return Scaffold(
      appBar: AppBar(
        title: const Text('مراجعة الفاتورة'),
        actions: [IconButton(icon: const Icon(Icons.delete_outline), onPressed: _delete)],
      ),
      body: Form(
        key: _form,
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            if (e.needsReview || e.reviewNotes.isNotEmpty)
              Card(
                color: theme.colorScheme.errorContainer,
                child: Padding(
                  padding: const EdgeInsets.all(12),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text('تحقق من هذه النقاط:', style: theme.textTheme.titleSmall),
                      for (final note in e.reviewNotes) Text('• $note'),
                    ],
                  ),
                ),
              ),
            const SizedBox(height: 8),
            ClipRRect(
              borderRadius: BorderRadius.circular(8),
              child: Image.network(
                widget.api.receiptImageUrl(e.id),
                height: 220,
                fit: BoxFit.cover,
                errorBuilder: (_, _, _) => const SizedBox.shrink(),
              ),
            ),
            const SizedBox(height: 16),
            TextFormField(
              controller: _merchant,
              decoration: const InputDecoration(labelText: 'المتجر', border: OutlineInputBorder()),
              validator: (v) => (v == null || v.trim().isEmpty) ? 'مطلوب' : null,
            ),
            const SizedBox(height: 12),
            Row(children: [
              Expanded(
                child: TextFormField(
                  controller: _total,
                  keyboardType: const TextInputType.numberWithOptions(decimal: true),
                  decoration: const InputDecoration(labelText: 'الإجمالي', border: OutlineInputBorder()),
                  validator: _amount,
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: TextFormField(
                  controller: _vat,
                  keyboardType: const TextInputType.numberWithOptions(decimal: true),
                  decoration: const InputDecoration(labelText: 'ضريبة القيمة المضافة', border: OutlineInputBorder()),
                  validator: (v) => _amount(v, required: false),
                ),
              ),
            ]),
            const SizedBox(height: 12),
            DropdownButtonFormField<String>(
              initialValue: _category,
              decoration: const InputDecoration(labelText: 'التصنيف', border: OutlineInputBorder()),
              items: [
                for (final c in categories)
                  DropdownMenuItem(
                    value: c.key,
                    child: Row(children: [Icon(c.icon, color: c.color, size: 20), const SizedBox(width: 8), Text(c.label)]),
                  ),
              ],
              onChanged: (v) => setState(() => _category = v ?? _category),
            ),
            const SizedBox(height: 12),
            ListTile(
              shape: RoundedRectangleBorder(
                side: BorderSide(color: theme.colorScheme.outline),
                borderRadius: BorderRadius.circular(4),
              ),
              leading: const Icon(Icons.event),
              title: Text(formatDate(_date)),
              subtitle: const Text('تاريخ الفاتورة'),
              onTap: _pickDate,
            ),
            if (e.vatNumber != null) ...[
              const SizedBox(height: 12),
              Text('الرقم الضريبي للمنشأة: ${e.vatNumber}', style: theme.textTheme.bodySmall),
            ],
            if (e.items.isNotEmpty) ...[
              const SizedBox(height: 20),
              Text('الأصناف', style: theme.textTheme.titleSmall),
              for (final item in e.items)
                ListTile(
                  dense: true,
                  contentPadding: EdgeInsets.zero,
                  title: Text(item.name),
                  subtitle: Text('الكمية: ${item.quantity % 1 == 0 ? item.quantity.toInt() : item.quantity}'),
                  trailing: Text(formatMoney(item.total, e.currency)),
                ),
            ],
            const SizedBox(height: 24),
            FilledButton.icon(
              onPressed: _saving ? null : _save,
              icon: const Icon(Icons.check),
              label: Text(_saving ? 'جارٍ الحفظ…' : 'حفظ'),
            ),
          ],
        ),
      ),
    );
  }
}
