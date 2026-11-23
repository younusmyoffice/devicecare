import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../core/theme.dart';
import '../state/session.dart';
import '../widgets/ui.dart';

class AccountScreen extends ConsumerWidget {
  const AccountScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final session = ref.watch(sessionProvider);
    final locale = session.locale;

    if (!session.signedIn) {
      return Scaffold(
        appBar: AppBar(title: Text(tr(locale, 'account'))),
        body: SignedOutPrompt(
          message: tr(locale, 'sign_in'),
          actionLabel: tr(locale, 'sign_in'),
          onAction: () => context.push('/login'),
        ),
      );
    }

    final profile = session.profile;

    return Scaffold(
      appBar: AppBar(title: Text(tr(locale, 'account'))),
      body: RefreshIndicator(
        onRefresh: () => session.refreshProfile(),
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            Card(
              child: Padding(
                padding: const EdgeInsets.all(16),
                child: Row(
                  children: [
                    CircleAvatar(
                      radius: 26,
                      backgroundColor: AppTheme.brand.withOpacity(0.12),
                      child: Text(
                        (profile?.name.isNotEmpty ?? false) ? profile!.name.substring(0, 1).toUpperCase() : 'D',
                        style: const TextStyle(color: AppTheme.brand, fontWeight: FontWeight.w700),
                      ),
                    ),
                    const SizedBox(width: 14),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(profile?.name ?? '', style: Theme.of(context).textTheme.titleMedium),
                          Text(profile?.phone ?? '', style: Theme.of(context).textTheme.bodySmall),
                          if (profile?.referralCode.isNotEmpty ?? false)
                            Text('Referral: ${profile!.referralCode}', style: Theme.of(context).textTheme.bodySmall),
                        ],
                      ),
                    ),
                    Column(
                      children: [
                        Text('${profile?.rewardPoints ?? 0}', style: const TextStyle(fontWeight: FontWeight.w700, color: AppTheme.brand)),
                        Text('points', style: Theme.of(context).textTheme.bodySmall),
                      ],
                    ),
                  ],
                ),
              ),
            ),
            const SizedBox(height: 12),
            const _SummaryTiles(),
            const SizedBox(height: 12),
            Card(
              child: Column(
                children: [
                  ListTile(
                    leading: const Icon(Icons.receipt_long_outlined),
                    title: Text(tr(locale, 'orders')),
                    trailing: const Icon(Icons.chevron_right),
                    onTap: () => context.push('/orders'),
                  ),
                  ListTile(
                    leading: const Icon(Icons.build_outlined),
                    title: Text(tr(locale, 'repair_bookings')),
                    trailing: const Icon(Icons.chevron_right),
                    onTap: () => context.go('/repairs'),
                  ),
                  ListTile(
                    leading: const Icon(Icons.currency_rupee_rounded),
                    title: Text(tr(locale, 'buyback')),
                    trailing: const Icon(Icons.chevron_right),
                    onTap: () => context.push('/buyback'),
                  ),
                  ListTile(
                    leading: const Icon(Icons.recycling_outlined),
                    title: Text(tr(locale, 'scrap_title')),
                    trailing: const Icon(Icons.chevron_right),
                    onTap: () => context.push('/scrap'),
                  ),
                  ListTile(
                    leading: const Icon(Icons.notifications_none_rounded),
                    title: Text(tr(locale, 'notifications')),
                    trailing: const Icon(Icons.chevron_right),
                    onTap: () => context.push('/notifications'),
                  ),
                  ListTile(
                    leading: const Icon(Icons.workspace_premium_outlined),
                    title: Text(tr(locale, 'amc')),
                    trailing: const Icon(Icons.chevron_right),
                    onTap: () => _showAmc(context, ref),
                  ),
                  ListTile(
                    leading: const Icon(Icons.location_on_outlined),
                    title: Text(tr(locale, 'address')),
                    trailing: const Icon(Icons.chevron_right),
                    onTap: () => _showAddresses(context, ref),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 12),
            Card(
              child: Column(
                children: [
                  ListTile(
                    leading: const Icon(Icons.translate_rounded),
                    title: Text(tr(locale, 'language')),
                    subtitle: Text(locale == 'en' ? tr(locale, 'english') : tr(locale, 'hindi')),
                    onTap: () => session.setLocale(locale == 'en' ? 'hi' : 'en'),
                  ),
                  if (profile?.isStaff ?? false)
                    ListTile(
                      leading: const Icon(Icons.badge_outlined),
                      title: Text(tr(locale, 'staff_mode')),
                      trailing: const Icon(Icons.chevron_right),
                      onTap: () => context.push('/staff'),
                    ),
                ],
              ),
            ),
            const SizedBox(height: 12),
            OutlinedButton(
              onPressed: () async {
                await session.signOut();
                if (context.mounted) context.go('/');
              },
              child: Text(tr(locale, 'sign_out')),
            ),
          ],
        ),
      ),
    );
  }

  Future<void> _showAmc(BuildContext context, WidgetRef ref) async {
    final contracts = await ref.read(repositoryProvider).amcContracts();
    if (!context.mounted) return;

    await showDialog<void>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('AMC contracts'),
        content: SizedBox(
          width: double.maxFinite,
          child: contracts.isEmpty
              ? const Text('No AMC contracts yet.')
              : ListView(
                  shrinkWrap: true,
                  children: [
                    for (final contract in contracts)
                      ListTile(
                        contentPadding: EdgeInsets.zero,
                        title: Text('${contract['plan'] ?? 'AMC'} · ${contract['code']}'),
                        subtitle: Text('${contract['status']} until ${contract['end_date'] ?? ''}'),
                      ),
                  ],
                ),
        ),
        actions: [TextButton(onPressed: () => Navigator.pop(context), child: const Text('Close'))],
      ),
    );
  }

  Future<void> _showAddresses(BuildContext context, WidgetRef ref) async {
    final addresses = await ref.read(repositoryProvider).addresses();
    if (!context.mounted) return;

    await showDialog<void>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Saved addresses'),
        content: SizedBox(
          width: double.maxFinite,
          child: addresses.isEmpty
              ? const Text('No saved addresses yet.')
              : ListView(
                  shrinkWrap: true,
                  children: [
                    for (final address in addresses)
                      ListTile(
                        contentPadding: EdgeInsets.zero,
                        title: Text('${address['label'] ?? 'Address'} · ${address['name']}'),
                        subtitle: Text('${address['line1']}, ${address['city'] ?? ''} ${address['pincode']}'),
                      ),
                  ],
                ),
        ),
        actions: [TextButton(onPressed: () => Navigator.pop(context), child: const Text('Close'))],
      ),
    );
  }
}

class _SummaryTiles extends ConsumerWidget {
  const _SummaryTiles();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    return FutureBuilder<Map<String, dynamic>>(
      future: ref.watch(summaryProvider),
      builder: (context, snapshot) {
        final data = snapshot.data ?? {};
        int count(String key, String field) => ((data[key] as Map?)?[field] as int?) ?? 0;

        return Row(
          children: [
            Expanded(child: _Stat(label: 'Repairs', value: count('repairs', 'active'))),
            const SizedBox(width: 10),
            Expanded(child: _Stat(label: 'Orders', value: count('orders', 'active'))),
            const SizedBox(width: 10),
            Expanded(child: _Stat(label: 'Buybacks', value: count('buybacks', 'pending'))),
          ],
        );
      },
    );
  }
}

class _Stat extends StatelessWidget {
  const _Stat({required this.label, required this.value});

  final String label;
  final int value;

  @override
  Widget build(BuildContext context) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: 14, horizontal: 8),
        child: Column(
          children: [
            Text('$value', style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w700, color: AppTheme.brand)),
            Text(label, style: Theme.of(context).textTheme.bodySmall),
          ],
        ),
      ),
    );
  }
}

final summaryProvider = FutureProvider.autoDispose<Map<String, dynamic>>((ref) {
  return ref.watch(repositoryProvider).summary();
});
