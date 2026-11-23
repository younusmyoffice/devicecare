import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../state/session.dart';
import '../../widgets/ui.dart';

class StaffVisitsScreen extends ConsumerStatefulWidget {
  const StaffVisitsScreen({super.key});

  @override
  ConsumerState<StaffVisitsScreen> createState() => _StaffVisitsScreenState();
}

class _StaffVisitsScreenState extends ConsumerState<StaffVisitsScreen> {
  late Future<Map<String, dynamic>> _future;
  bool _busy = false;

  @override
  void initState() {
    super.initState();
    _future = ref.read(repositoryProvider).staffVisits();
  }

  void _reload() => setState(() => _future = ref.read(repositoryProvider).staffVisits());

  Future<void> _checkIn(int id) async {
    setState(() => _busy = true);
    try {
      await ref.read(repositoryProvider).staffCheckIn(id);
      _reload();
    } catch (error) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('$error')));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _complete(int id) async {
    final otp = TextEditingController();
    final notes = TextEditingController();

    final confirmed = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Customer sign-off'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            TextField(
              controller: otp,
              keyboardType: TextInputType.number,
              decoration: const InputDecoration(labelText: 'Customer OTP'),
            ),
            const SizedBox(height: 10),
            TextField(controller: notes, maxLines: 2, decoration: const InputDecoration(labelText: 'Notes')),
          ],
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context, false), child: const Text('Cancel')),
          FilledButton(onPressed: () => Navigator.pop(context, true), child: const Text('Complete')),
        ],
      ),
    );

    if (confirmed != true) return;

    setState(() => _busy = true);
    try {
      await ref.read(repositoryProvider).staffCompleteVisit(id, otp.text.trim(), {
        if (notes.text.trim().isNotEmpty) 'notes': notes.text.trim(),
      });
      _reload();
    } catch (error) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('$error')));
    } finally {
      otp.dispose();
      notes.dispose();
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final locale = ref.watch(sessionProvider).locale;

    return Scaffold(
      appBar: AppBar(title: Text(tr(locale, 'amc_visits'))),
      body: FutureBuilder<Map<String, dynamic>>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) return const Loading();
          if (snapshot.hasError) return AppErrorView(message: '${snapshot.error}', onRetry: _reload);

          final visits = (snapshot.data?['data'] as List? ?? []).whereType<Map<String, dynamic>>().toList();
          if (visits.isEmpty) return AppEmpty(icon: Icons.event_available, title: 'No open visits');

          return RefreshIndicator(
            onRefresh: () async => _reload(),
            child: ListView.separated(
              padding: const EdgeInsets.all(16),
              itemCount: visits.length,
              separatorBuilder: (_, __) => const SizedBox(height: 10),
              itemBuilder: (context, index) {
                final visit = visits[index];
                final checkedIn = visit['has_check_in'] == true;
                final completed = visit['status'] == 'completed';

                return Card(
                  child: Padding(
                    padding: const EdgeInsets.all(14),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            Expanded(child: Text('${visit['plan'] ?? 'AMC'} · ${visit['contract_code'] ?? ''}')),
                            StatusChip(label: '${visit['status']}'),
                          ],
                        ),
                        const SizedBox(height: 4),
                        Text('${visit['customer_name'] ?? ''} · ${visit['scheduled_for'] ?? ''}'),
                        const SizedBox(height: 10),
                        if (!completed)
                          Row(
                            children: [
                              if (!checkedIn)
                                FilledButton(
                                  onPressed: _busy ? null : () => _checkIn(visit['id'] as int),
                                  child: const Text('Check in'),
                                )
                              else
                                Expanded(
                                  child: FilledButton(
                                    onPressed: _busy ? null : () => _complete(visit['id'] as int),
                                    child: const Text('Complete with OTP'),
                                  ),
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
