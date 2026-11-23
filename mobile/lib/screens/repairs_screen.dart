import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../models/models.dart';
import '../state/session.dart';
import '../widgets/ui.dart';

class RepairsScreen extends ConsumerWidget {
  const RepairsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final session = ref.watch(sessionProvider);
    final locale = session.locale;

    if (!session.signedIn) {
      return Scaffold(
        appBar: AppBar(title: Text(tr(locale, 'repairs'))),
        body: SignedOutPrompt(
          message: tr(locale, 'sign_in'),
          actionLabel: tr(locale, 'sign_in'),
          onAction: () => context.push('/login'),
        ),
      );
    }

    final future = ref.watch(repairsProvider);

    return Scaffold(
      appBar: AppBar(
        title: Text(tr(locale, 'repairs')),
        actions: [
          IconButton(
            icon: const Icon(Icons.add_circle_outline),
            onPressed: () => context.push('/repairs/book'),
          ),
        ],
      ),
      body: FutureBuilder<List<RepairSummary>>(
        future: future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) return const Loading();
          if (snapshot.hasError) {
            return AppErrorView(
              message: '${snapshot.error}',
              onRetry: () => ref.invalidate(repairsProvider),
            );
          }

          final repairs = snapshot.data ?? [];
          if (repairs.isEmpty) {
            return AppEmpty(
              icon: Icons.build_outlined,
              title: tr(locale, 'no_repairs'),
              actionLabel: tr(locale, 'book_repair'),
              onAction: () => context.push('/repairs/book'),
            );
          }

          return RefreshIndicator(
            onRefresh: () async => ref.invalidate(repairsProvider),
            child: ListView.separated(
              padding: const EdgeInsets.all(16),
              itemCount: repairs.length,
              separatorBuilder: (_, __) => const SizedBox(height: 10),
              itemBuilder: (context, index) {
                final repair = repairs[index];
                return Card(
                  child: ListTile(
                    title: Text(repair.device),
                    subtitle: Text('${repair.code} · ${formatDate(repair.createdAt)}'),
                    trailing: StatusChip(label: repair.statusLabel),
                    onTap: () => _showTracking(context, ref, repair.code),
                  ),
                );
              },
            ),
          );
        },
      ),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: () => context.push('/repairs/book'),
        icon: const Icon(Icons.build),
        label: Text(tr(locale, 'book_repair')),
      ),
    );
  }

  Future<void> _showTracking(BuildContext context, WidgetRef ref, String code) async {
    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      builder: (context) => _RepairTrackingSheet(code: code),
    );
  }
}

final repairsProvider = FutureProvider.autoDispose<List<RepairSummary>>((ref) {
  return ref.watch(repositoryProvider).repairs();
});

class _RepairTrackingSheet extends ConsumerWidget {
  const _RepairTrackingSheet({required this.code});

  final String code;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final locale = ref.watch(sessionProvider).locale;

    return FutureBuilder<Map<String, dynamic>>(
      future: ref.watch(repairDetailProvider(code)),
      builder: (context, snapshot) {
        return DraggableScrollableSheet(
          expand: false,
          initialChildSize: 0.6,
          maxChildSize: 0.9,
          builder: (context, controller) => ListView(
            controller: controller,
            padding: const EdgeInsets.all(20),
            children: [
              Row(
                children: [
                  Expanded(child: Text(code, style: Theme.of(context).textTheme.titleLarge)),
                  IconButton(onPressed: () => Navigator.pop(context), icon: const Icon(Icons.close)),
                ],
              ),
              if (snapshot.connectionState == ConnectionState.waiting)
                const Loading()
              else if (snapshot.hasError)
                AppErrorView(message: '${snapshot.error}')
              else ...[
                for (final row in {
                  tr(locale, 'status'): '${snapshot.data?['status_label']}',
                  tr(locale, 'device_category'): '${snapshot.data?['device']}',
                  tr(locale, 'total'): '${(snapshot.data?['total'] as Map?)?['formatted'] ?? ''}',
                  tr(locale, 'payment'): '${snapshot.data?['payment_status']}',
                }.entries)
                  KeyValueRow(label: row.key, value: row.value),
                const SizedBox(height: 12),
                Text('Timeline', style: Theme.of(context).textTheme.titleMedium),
                for (final entry in (snapshot.data?['timeline'] as List? ?? []))
                  ListTile(
                    dense: true,
                    contentPadding: EdgeInsets.zero,
                    leading: const Icon(Icons.check_circle_outline, size: 20),
                    title: Text('${(entry as Map)['status']}'),
                    subtitle: Text('${entry['note'] ?? ''}'),
                  ),
              ],
            ],
          ),
        );
      },
    );
  }
}

final repairDetailProvider = FutureProvider.autoDispose.family<Map<String, dynamic>, String>((ref, code) {
  return ref.watch(repositoryProvider).repair(code);
});
