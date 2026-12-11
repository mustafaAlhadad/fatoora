import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';

import '../api_client.dart';
import '../categories.dart';
import '../format.dart';
import '../models.dart';
import 'expense_screen.dart';

class HomeScreen extends StatefulWidget {
  const HomeScreen({super.key, required this.api});

  final ApiClient api;

  @override
  State<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> {
  final _picker = ImagePicker();
  DateTime _month = DateTime(DateTime.now().year, DateTime.now().month);
  late Future<(MonthSummary, List<Expense>)> _data;
  bool _scanning = false;

  @override
  void initState() {
    super.initState();
    _load();
  }

  void _load() {
    final key = monthKey(_month);
    setState(() {
      _data = Future.wait([widget.api.summary(key), widget.api.expenses(key)])
          .then((r) => (r[0] as MonthSummary, r[1] as List<Expense>));
    });
  }

  void _changeMonth(int delta) {
    _month = DateTime(_month.year, _month.month + delta);
    _load();
  }

  Future<void> _scan(ImageSource source) async {
    final photo = await _picker.pickImage(source: source, maxWidth: 2000, imageQuality: 85);
    if (photo == null) return;

    setState(() => _scanning = true);
    try {
      final expense = await widget.api.scanReceipt(photo);
      if (!mounted) return;
      await _open(expense);
    } on ApiException catch (e) {
      _showError(e.message);
    } catch (_) {
      _showError('تعذر الاتصال بالخادم');
    } finally {
      if (mounted) setState(() => _scanning = false);
    }
  }

  Future<void> _open(Expense expense) async {
    final changed = await Navigator.push<bool>(
      context,
      MaterialPageRoute(builder: (_) => ExpenseScreen(api: widget.api, expense: expense)),
    );
    // A new scan always changes the list; edits and deletes report back
    if (changed ?? true) _load();
  }

  void _showError(String message) {
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(message)));
  }

  void _chooseSource() {
    showModalBottomSheet(
      context: context,
      builder: (context) => SafeArea(
        child: Wrap(children: [
          ListTile(
            leading: const Icon(Icons.photo_camera),
            title: const Text('تصوير فاتورة'),
            onTap: () {
              Navigator.pop(context);
              _scan(ImageSource.camera);
            },
          ),
          ListTile(
            leading: const Icon(Icons.photo_library),
            title: const Text('اختيار من المعرض'),
            onTap: () {
              Navigator.pop(context);
              _scan(ImageSource.gallery);
            },
          ),
        ]),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('فاتورة'),
        bottom: PreferredSize(
          preferredSize: const Size.fromHeight(48),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              IconButton(icon: const Icon(Icons.chevron_right), onPressed: () => _changeMonth(-1)),
              Text(formatMonth(_month), style: Theme.of(context).textTheme.titleMedium),
              IconButton(icon: const Icon(Icons.chevron_left), onPressed: () => _changeMonth(1)),
            ],
          ),
        ),
      ),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: _scanning ? null : _chooseSource,
        icon: _scanning
            ? const SizedBox.square(dimension: 20, child: CircularProgressIndicator(strokeWidth: 2))
            : const Icon(Icons.document_scanner),
        label: Text(_scanning ? 'جارٍ قراءة الفاتورة…' : 'فاتورة جديدة'),
      ),
      body: FutureBuilder(
        future: _data,
        builder: (context, snapshot) {
          if (snapshot.connectionState != ConnectionState.done) {
            return const Center(child: CircularProgressIndicator());
          }
          if (snapshot.hasError) {
            return _ErrorView(message: snapshot.error.toString(), onRetry: _load);
          }
          final (summary, expenses) = snapshot.data!;
          return RefreshIndicator(
            onRefresh: () async => _load(),
            child: ListView(
              padding: const EdgeInsets.fromLTRB(16, 16, 16, 96),
              children: [
                _SummaryCard(summary: summary),
                const SizedBox(height: 16),
                if (expenses.isEmpty)
                  const Padding(
                    padding: EdgeInsets.symmetric(vertical: 48),
                    child: Text('لا توجد مصروفات في هذا الشهر.\nصوّر أول فاتورة لتبدأ.',
                        textAlign: TextAlign.center),
                  )
                else
                  ...expenses.map((e) => _ExpenseTile(expense: e, onTap: () => _open(e))),
              ],
            ),
          );
        },
      ),
    );
  }
}

class _SummaryCard extends StatelessWidget {
  const _SummaryCard({required this.summary});

  final MonthSummary summary;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final maxTotal = summary.byCategory.isEmpty ? 1.0 : summary.byCategory.first.total;

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text('إجمالي المصروفات', style: theme.textTheme.labelLarge),
            Text(formatMoney(summary.total), style: theme.textTheme.headlineMedium),
            const SizedBox(height: 4),
            Text(
              '${summary.count} فاتورة · ضريبة القيمة المضافة ${formatMoney(summary.vatTotal)}',
              style: theme.textTheme.bodySmall,
            ),
            if (summary.needsReview > 0) ...[
              const SizedBox(height: 8),
              Chip(
                avatar: const Icon(Icons.error_outline, size: 18),
                label: Text('${summary.needsReview} بحاجة لمراجعة'),
              ),
            ],
            if (summary.byCategory.isNotEmpty) const Divider(height: 28),
            for (final row in summary.byCategory) ...[
              _CategoryBar(row: row, fraction: row.total / maxTotal),
              const SizedBox(height: 10),
            ],
          ],
        ),
      ),
    );
  }
}

class _CategoryBar extends StatelessWidget {
  const _CategoryBar({required this.row, required this.fraction});

  final CategoryTotal row;
  final double fraction;

  @override
  Widget build(BuildContext context) {
    final cat = categoryFor(row.category);
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(children: [
          Icon(cat.icon, size: 18, color: cat.color),
          const SizedBox(width: 6),
          Expanded(child: Text(cat.label)),
          Text(formatMoney(row.total)),
        ]),
        const SizedBox(height: 4),
        ClipRRect(
          borderRadius: BorderRadius.circular(4),
          child: LinearProgressIndicator(
            value: fraction.clamp(0, 1),
            minHeight: 6,
            color: cat.color,
            backgroundColor: cat.color.withValues(alpha: 0.15),
          ),
        ),
      ],
    );
  }
}

class _ExpenseTile extends StatelessWidget {
  const _ExpenseTile({required this.expense, required this.onTap});

  final Expense expense;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final cat = categoryFor(expense.category);
    return Card(
      child: ListTile(
        onTap: onTap,
        leading: CircleAvatar(
          backgroundColor: cat.color.withValues(alpha: 0.15),
          child: Icon(cat.icon, color: cat.color),
        ),
        title: Text(expense.merchant, maxLines: 1, overflow: TextOverflow.ellipsis),
        subtitle: Text('${cat.label} · ${formatDate(expense.invoiceDate)}'),
        trailing: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          crossAxisAlignment: CrossAxisAlignment.end,
          children: [
            Text(formatMoney(expense.total, expense.currency),
                style: const TextStyle(fontWeight: FontWeight.w600)),
            if (expense.needsReview)
              Text('بحاجة لمراجعة',
                  style: TextStyle(color: Theme.of(context).colorScheme.error, fontSize: 12)),
          ],
        ),
      ),
    );
  }
}

class _ErrorView extends StatelessWidget {
  const _ErrorView({required this.message, required this.onRetry});

  final String message;
  final VoidCallback onRetry;

  @override
  Widget build(BuildContext context) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(mainAxisSize: MainAxisSize.min, children: [
          const Icon(Icons.cloud_off, size: 48),
          const SizedBox(height: 12),
          Text(message, textAlign: TextAlign.center),
          const SizedBox(height: 12),
          FilledButton(onPressed: onRetry, child: const Text('إعادة المحاولة')),
        ]),
      ),
    );
  }
}
