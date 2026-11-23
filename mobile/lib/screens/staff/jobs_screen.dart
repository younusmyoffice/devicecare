import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../state/session.dart';
import '../../widgets/ui.dart';

class StaffJobsScreen extends ConsumerStatefulWidget {
  const StaffJobsScreen({super.key});

  @override
  ConsumerState<StaffJobsScreen> createState() => _StaffJobsScreenState();
}

class _StaffJobsScreenState extends ConsumerState<StaffJobsScreen> {
  String _scope = 'active';
  late Future<Map<String, dynamic>> _future;

  @override
  void initState() {
    super.initState();
    _future = ref.read(repositoryProvider).staffJobs(scope: _scope);
  }

  void _reload() => setState(() => _future = ref.read(repositoryProvider).staffJobs(scope: _scope));

  @override
  Widget build(BuildContext context) {
    final locale = ref.watch(sessionProvider).locale;

    return Scaffold(
      appBar: AppBar(
        title: Text(tr(locale, 'staff_mode')),
        actions: [
          IconButton(
            tooltip: tr(locale, 'amc_visits'),
            onPressed: () => context.push('/staff/visits'),
            icon: const Icon(Icons.event_available_outlined),
          ),
          IconButton(
            tooltip: 'Pickups',
            onPressed: () => context.push('/staff/pickups'),
            icon: const Icon(Icons.recycling_outlined),
          ),
        ],
      ),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.all(16),
            child: SegmentedButton<String>(
              segments: [
                ButtonSegment(value: 'active', label: Text(tr(locale, 'assigned_repairs'))),
                ButtonSegment(value: 'today', label: Text('Today')),
              ],
              selected: {_scope},
              onSelectionChanged: (value) {
                _scope = value.first;
                _reload();
              },
            ),
          ),
          Expanded(
            child: FutureBuilder<Map<String, dynamic>>(
              future: _future,
              builder: (context, snapshot) {
                if (snapshot.connectionState == ConnectionState.waiting) return const Loading();
                if (snapshot.hasError) return AppErrorView(message: '${snapshot.error}', onRetry: _reload);

                final jobs = (snapshot.data?['data'] as List? ?? []).whereType<Map<String, dynamic>>().toList();
                if (jobs.isEmpty) {
                  return AppEmpty(icon: Icons.check_circle_outline, title: 'No jobs right now');
                }

                return RefreshIndicator(
                  onRefresh: () async => _reload(),
                  child: ListView.separated(
                    padding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
                    itemCount: jobs.length,
                    separatorBuilder: (_, __) => const SizedBox(height: 10),
                    itemBuilder: (context, index) {
                      final job = jobs[index];
                      return Card(
                        child: ListTile(
                          title: Text('${job['device']}'),
                          subtitle: Text('${job['code']} · ${job['customer_name'] ?? ''}\n${job['slot_date'] ?? 'No slot'}'),
                          isThreeLine: true,
                          trailing: StatusChip(label: '${job['status_label']}'),
                          onTap: () async {
                            await context.push('/staff/job/${job['code']}');
                            _reload();
                          },
                        ),
                      );
                    },
                  ),
                );
              },
            ),
          ),
        ],
      ),
    );
  }
}
