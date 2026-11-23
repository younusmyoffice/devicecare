import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:image_picker/image_picker.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../core/theme.dart';
import '../../state/session.dart';
import '../../widgets/ui.dart';

class StaffJobScreen extends ConsumerStatefulWidget {
  const StaffJobScreen({super.key, required this.code});

  final String code;

  @override
  ConsumerState<StaffJobScreen> createState() => _StaffJobScreenState();
}

class _StaffJobScreenState extends ConsumerState<StaffJobScreen> {
  late Future<Map<String, dynamic>> _future;
  bool _busy = false;

  @override
  void initState() {
    super.initState();
    _future = _load();
  }

  Future<Map<String, dynamic>> _load() => ref.read(repositoryProvider).staffJob(widget.code);

  void _reload() => setState(() => _future = _load());

  Future<void> _updateStatus(String status) async {
    final note = await _promptText('Note for "$status" (optional)');
    setState(() => _busy = true);
    try {
      await ref.read(repositoryProvider).staffUpdateStatus(widget.code, status, note: note);
      _reload();
    } catch (error) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('$error')));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _addPhotos() async {
    final files = await ImagePicker().pickMultiImage(imageQuality: 70);
    if (files.isEmpty) return;

    setState(() => _busy = true);
    try {
      await ref.read(repositoryProvider).staffUploadPhotos(widget.code, files.map((file) => file.path).toList());
      _reload();
    } catch (error) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('$error')));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<String?> _promptText(String label) async {
    final controller = TextEditingController();
    final value = await showDialog<String>(
      context: context,
      builder: (context) => AlertDialog(
        title: Text(label),
        content: TextField(controller: controller, maxLines: 3),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context), child: const Text('Cancel')),
          FilledButton(onPressed: () => Navigator.pop(context, controller.text.trim()), child: const Text('Save')),
        ],
      ),
    );
    controller.dispose();
    return value;
  }

  @override
  Widget build(BuildContext context) {
    final locale = ref.watch(sessionProvider).locale;

    return Scaffold(
      appBar: AppBar(title: Text(widget.code)),
      body: FutureBuilder<Map<String, dynamic>>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) return const Loading();
          if (snapshot.hasError) return AppErrorView(message: '${snapshot.error}', onRetry: _reload);

          final job = snapshot.data?['data'] as Map<String, dynamic>? ?? {};
          final address = job['address'] as Map<String, dynamic>? ?? {};
          final statuses = (job['allowed_statuses'] as List? ?? []).map((e) => '$e').toList();

          return ListView(
            padding: const EdgeInsets.all(16),
            children: [
              Row(
                children: [
                  Expanded(child: Text('${job['device']}', style: Theme.of(context).textTheme.titleLarge)),
                  StatusChip(label: '${job['status_label']}'),
                ],
              ),
              const SizedBox(height: 8),
              Text('${job['customer_name'] ?? ''} · ${job['customer_phone'] ?? ''}'),
              if (address.isNotEmpty)
                Text('${address['line1'] ?? ''}, ${address['pincode'] ?? ''}', style: Theme.of(context).textTheme.bodySmall),
              const SizedBox(height: 10),
              Row(
                children: [
                  if (job['customer_phone'] != null)
                    OutlinedButton.icon(
                      onPressed: () => launchUrl(Uri.parse('tel:${job['customer_phone']}')),
                      icon: const Icon(Icons.call, size: 18),
                      label: Text(tr(locale, 'call_us')),
                    ),
                  const SizedBox(width: 8),
                  OutlinedButton.icon(
                    onPressed: _busy ? null : _addPhotos,
                    icon: const Icon(Icons.photo_camera_outlined, size: 18),
                    label: const Text('Photos'),
                  ),
                ],
              ),
              const SizedBox(height: 16),
              Text(tr(locale, 'status'), style: Theme.of(context).textTheme.titleMedium),
              const SizedBox(height: 8),
              Wrap(
                spacing: 8,
                runSpacing: 8,
                children: [
                  for (final status in statuses)
                    ActionChip(
                      label: Text(status.replaceAll('_', ' ')),
                      onPressed: _busy ? null : () => _updateStatus(status),
                    ),
                ],
              ),
              const SizedBox(height: 16),
              Card(
                child: Padding(
                  padding: const EdgeInsets.all(14),
                  child: Column(
                    children: [
                      KeyValueRow(label: 'Quote', value: '${(job['quote'] as Map?)?['formatted'] ?? '—'}'),
                      KeyValueRow(label: 'Total', value: '${(job['total'] as Map?)?['formatted'] ?? '—'}'),
                      KeyValueRow(label: 'Mode', value: '${job['service_mode'] ?? ''}'),
                      if ((job['diagnosis'] ?? '').toString().isNotEmpty)
                        KeyValueRow(label: 'Diagnosis', value: '${job['diagnosis']}'),
                    ],
                  ),
                ),
              ),
              if ((job['photos'] as List? ?? []).isNotEmpty) ...[
                const SizedBox(height: 16),
                Text('Photos', style: Theme.of(context).textTheme.titleMedium),
                const SizedBox(height: 8),
                Wrap(
                  spacing: 8,
                  runSpacing: 8,
                  children: [
                    for (final photo in job['photos'] as List)
                      ClipRRect(
                        borderRadius: BorderRadius.circular(12),
                        child: Image.network(mediaUrl('$photo'), width: 96, height: 96, fit: BoxFit.cover),
                      ),
                  ],
                ),
              ],
              const SizedBox(height: 16),
              Text('Timeline', style: Theme.of(context).textTheme.titleMedium),
              for (final entry in (job['timeline'] as List? ?? []))
                ListTile(
                  dense: true,
                  contentPadding: EdgeInsets.zero,
                  leading: const Icon(Icons.check_circle_outline, color: AppTheme.brand, size: 20),
                  title: Text('${(entry as Map)['status']}'.replaceAll('_', ' ')),
                  subtitle: Text('${entry['note'] ?? ''}'),
                ),
            ],
          );
        },
      ),
    );
  }
}
