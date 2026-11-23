import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../state/session.dart';
import '../../widgets/ui.dart';

class StaffPickupsScreen extends ConsumerStatefulWidget {
  const StaffPickupsScreen({super.key});

  @override
  ConsumerState<StaffPickupsScreen> createState() => _StaffPickupsScreenState();
}

class _StaffPickupsScreenState extends ConsumerState<StaffPickupsScreen> {
  late Future<Map<String, dynamic>> _future;
  bool _busy = false;

  @override
  void initState() {
    super.initState();
    _future = ref.read(repositoryProvider).staffPickups();
  }

  void _reload() => setState(() => _future = ref.read(repositoryProvider).staffPickups());

  Future<void> _weigh(Map<String, dynamic> pickup) async {
    final items = (pickup['items'] as List? ?? []).whereType<Map<String, dynamic>>().toList();
    final controllers = {for (final item in items) item['id'] as int: TextEditingController(text: '${item['qty_estimated'] ?? ''}')};

    final confirmed = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: Text('Weigh ${pickup['code']}'),
        content: SizedBox(
          width: double.maxFinite,
          child: ListView(
            shrinkWrap: true,
            children: [
              for (final item in items)
                Padding(
                  padding: const EdgeInsets.only(bottom: 10),
                  child: TextField(
                    controller: controllers[item['id']],
                    keyboardType: const TextInputType.numberWithOptions(decimal: true),
                    decoration: InputDecoration(labelText: '${item['name']} (${item['unit']})'),
                  ),
                ),
            ],
          ),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context, false), child: const Text('Cancel')),
          FilledButton(onPressed: () => Navigator.pop(context, true), child: const Text('Save weights')),
        ],
      ),
    );

    if (confirmed != true) return;

    setState(() => _busy = true);
    try {
      await ref.read(repositoryProvider).staffWeigh('${pickup['code']}', [
        for (final item in items)
          {
            'id': item['id'],
            'qty': double.tryParse(controllers[item['id']]!.text.trim()) ?? 0,
          },
      ]);
      _reload();
    } catch (error) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('$error')));
    } finally {
      for (final controller in controllers.values) {
        controller.dispose();
      }
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _pay(Map<String, dynamic> pickup) async {
    final reference = TextEditingController();
    final vpa = TextEditingController();
    String method = 'cash';

    final confirmed = await showDialog<bool>(
      context: context,
      builder: (context) => StatefulBuilder(
        builder: (context, setModalState) => AlertDialog(
          title: Text('Pay ${(pickup['final_amount'] as Map?)?['formatted'] ?? ''}'),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              DropdownButtonFormField<String>(
                value: method,
                decoration: const InputDecoration(labelText: 'Method'),
                items: const [
                  DropdownMenuItem(value: 'cash', child: Text('Cash')),
                  DropdownMenuItem(value: 'upi', child: Text('UPI')),
                  DropdownMenuItem(value: 'bank', child: Text('Bank transfer')),
                ],
                onChanged: (value) => setModalState(() => method = value ?? 'cash'),
              ),
              const SizedBox(height: 10),
              if (method == 'upi')
                TextField(controller: vpa, decoration: const InputDecoration(labelText: 'UPI ID (name@bank)')),
              TextField(controller: reference, decoration: const InputDecoration(labelText: 'Reference / notes')),
            ],
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(context, false), child: const Text('Cancel')),
            FilledButton(onPressed: () => Navigator.pop(context, true), child: const Text('Confirm payout')),
          ],
        ),
      ),
    );

    if (confirmed != true) return;

    setState(() => _busy = true);
    try {
      await ref.read(repositoryProvider).staffPayPickup('${pickup['code']}', {
        'method': method,
        'reference': reference.text.trim(),
        'beneficiary': {
          'name': '${pickup['customer_name']}',
          'phone': '${pickup['customer_phone']}',
          if (vpa.text.trim().isNotEmpty) 'vpa': vpa.text.trim(),
        },
      });
      _reload();
    } catch (error) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('$error')));
    } finally {
      reference.dispose();
      vpa.dispose();
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final locale = ref.watch(sessionProvider).locale;

    return Scaffold(
      appBar: AppBar(title: const Text('Pickups')),
      body: FutureBuilder<Map<String, dynamic>>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) return const Loading();
          if (snapshot.hasError) return AppErrorView(message: '${snapshot.error}', onRetry: _reload);

          final pickups = (snapshot.data?['data'] as List? ?? []).whereType<Map<String, dynamic>>().toList();
          if (pickups.isEmpty) {
            return AppEmpty(icon: Icons.recycling, title: tr(locale, 'no_orders'));
          }

          return RefreshIndicator(
            onRefresh: () async => _reload(),
            child: ListView.separated(
              padding: const EdgeInsets.all(16),
              itemCount: pickups.length,
              separatorBuilder: (_, __) => const SizedBox(height: 10),
              itemBuilder: (context, index) {
                final pickup = pickups[index];
                final status = '${pickup['status']}';
                final collected = pickup['final_amount'] is Map && ((pickup['final_amount'] as Map)['paise'] as int? ?? 0) > 0;

                return Card(
                  child: Padding(
                    padding: const EdgeInsets.all(14),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            Expanded(child: Text('${pickup['code']} · ${pickup['customer_name']}')),
                            StatusChip(label: '${pickup['status_label']}'),
                          ],
                        ),
                        const SizedBox(height: 4),
                        Text('${pickup['customer_phone']} · ${pickup['pincode'] ?? ''}', style: Theme.of(context).textTheme.bodySmall),
                        Text('Estimated ${(pickup['estimated_amount'] as Map?)?['formatted'] ?? ''}',
                            style: Theme.of(context).textTheme.bodySmall),
                        const SizedBox(height: 10),
                        Row(
                          children: [
                            OutlinedButton(
                              onPressed: _busy || status == 'paid' ? null : () => _weigh(pickup),
                              child: const Text('Weigh'),
                            ),
                            const SizedBox(width: 8),
                            FilledButton(
                              onPressed: _busy || !collected || status == 'paid' ? null : () => _pay(pickup),
                              child: const Text('Pay'),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                );
              },
            ),
          );
        },
      ),
    );
  }
}
