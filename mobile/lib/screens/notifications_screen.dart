import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../state/session.dart';
import '../widgets/ui.dart';

class NotificationsScreen extends ConsumerWidget {
  const NotificationsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final session = ref.watch(sessionProvider);
    final locale = session.locale;

    if (!session.signedIn) {
      return Scaffold(
        appBar: AppBar(title: Text(tr(locale, 'notifications'))),
        body: SignedOutPrompt(
          message: tr(locale, 'sign_in'),
          actionLabel: tr(locale, 'sign_in'),
          onAction: () => context.push('/login'),
        ),
      );
    }

    return Scaffold(
      appBar: AppBar(title: Text(tr(locale, 'notifications'))),
      body: FutureBuilder<List<Map<String, dynamic>>>(
        future: ref.watch(notificationsProvider),
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) return const Loading();
          if (snapshot.hasError) {
            return AppErrorView(message: '${snapshot.error}', onRetry: () => ref.invalidate(notificationsProvider));
          }

          final items = snapshot.data ?? [];
          if (items.isEmpty) {
            return AppEmpty(icon: Icons.notifications_none, title: tr(locale, 'no_orders'));
          }

          return ListView.separated(
            padding: const EdgeInsets.all(16),
            itemCount: items.length,
            separatorBuilder: (_, __) => const Divider(height: 1),
            itemBuilder: (context, index) {
              final item = items[index];
              return ListTile(
                contentPadding: EdgeInsets.zero,
                leading: const Icon(Icons.notifications_active_outlined),
                title: Text('${item['subject'] ?? item['template'] ?? 'Update'}'),
                subtitle: Text('${item['body'] ?? ''}'),
                trailing: Text('${item['channel'] ?? ''}', style: Theme.of(context).textTheme.bodySmall),
              );
            },
          );
        },
      ),
    );
  }
}

final notificationsProvider = FutureProvider.autoDispose<List<Map<String, dynamic>>>((ref) {
  return ref.watch(repositoryProvider).notifications();
});
