import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../core/theme.dart';
import '../state/session.dart';
import '../widgets/ui.dart';

class BuybackScreen extends ConsumerStatefulWidget {
  const BuybackScreen({super.key});

  @override
  ConsumerState<BuybackScreen> createState() => _BuybackScreenState();
}

class _BuybackScreenState extends ConsumerState<BuybackScreen> {
  final _name = TextEditingController();
  final _phone = TextEditingController();
  final _line1 = TextEditingController();
  final _pincode = TextEditingController();
  final _imei = TextEditingController();

  List<Map<String, dynamic>> _models = [];
  int? _modelId;
  Map<String, dynamic>? _quote;
  bool _loading = true;
  bool _busy = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    final profile = ref.read(sessionProvider).profile;
    _name.text = profile?.name ?? '';
    _phone.text = profile?.phone ?? '';
    _load();
  }

  Future<void> _load() async {
    try {
      final models = await ref.read(repositoryProvider).buybackModels();
      if (mounted) {
        setState(() {
          _models = models;
          _loading = false;
        });
      }
    } catch (error) {
      if (mounted) {
        setState(() {
          _error = '$error';
          _loading = false;
        });
      }
    }
  }

  Future<void> _estimate() async {
    if (_modelId == null) return;

    setState(() => _busy = true);
    try {
      final quote = await ref.read(repositoryProvider).buybackQuote(_modelId!, {});
      if (mounted) setState(() => _quote = quote);
    } catch (error) {
      if (mounted) setState(() => _error = '$error');
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _request() async {
    if (_modelId == null || _quote == null) return;

    final session = ref.read(sessionProvider);
    if (!session.signedIn) {
      setState(() => _error = 'Sign in to request a pickup.');
      return;
    }

    if (_line1.text.trim().isEmpty || _pincode.text.trim().length != 6) {
      setState(() => _error = 'Enter the pickup address and pincode.');
      return;
    }

    setState(() {
      _busy = true;
      _error = null;
    });

    try {
      final request = await ref.read(repositoryProvider).requestBuyback({
        'device_model_id': _modelId,
        'answers': <String, int>{},
        'seller_name': _name.text.trim(),
        'seller_phone': _phone.text.trim(),
        'address': {'line1': _line1.text.trim(), 'pincode': _pincode.text.trim()},
        'pincode': _pincode.text.trim(),
        if (_imei.text.trim().isNotEmpty) 'imei': _imei.text.trim(),
      });

      if (!mounted) return;
      await showDialog<void>(
        context: context,
        builder: (context) => AlertDialog(
          title: const Text('Pickup requested'),
          content: Text('Your buyback code is ${request['code']}. An agent will inspect the device and confirm the final price.'),
          actions: [
            TextButton(
              onPressed: () {
                Navigator.pop(context);
                Navigator.pop(context);
              },
              child: const Text('Done'),
            ),
          ],
        ),
      );
    } catch (error) {
      if (mounted) setState(() => _error = '$error');
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  void dispose() {
    for (final controller in [_name, _phone, _line1, _pincode, _imei]) {
      controller.dispose();
    }
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final locale = ref.watch(sessionProvider).locale;

    return Scaffold(
      appBar: AppBar(title: Text(tr(locale, 'buyback_title'))),
      body: _loading
          ? const Loading()
          : ListView(
              padding: const EdgeInsets.all(16),
              children: [
                Card(
                  child: Padding(
                    padding: const EdgeInsets.all(16),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(tr(locale, 'buyback_title'), style: Theme.of(context).textTheme.titleMedium),
                        const SizedBox(height: 6),
                        Text('Original bill, charger and working condition get you the best price.',
                            style: Theme.of(context).textTheme.bodySmall),
                        const SizedBox(height: 12),
                        DropdownButtonFormField<int>(
                          value: _modelId,
                          decoration: const InputDecoration(labelText: 'Device model'),
                          items: [
                            for (final model in _models)
                              DropdownMenuItem(value: model['id'] as int, child: Text('${model['name']}')),
                          ],
                          onChanged: (value) => setState(() {
                            _modelId = value;
                            _quote = null;
                          }),
                        ),
                        const SizedBox(height: 12),
                        FilledButton(
                          onPressed: _modelId == null || _busy ? null : _estimate,
                          child: Text(tr(locale, 'estimate')),
                        ),
                      ],
                    ),
                  ),
                ),
                if (_quote != null) ...[
                  const SizedBox(height: 12),
                  Card(
                    child: Padding(
                      padding: const EdgeInsets.all(16),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(tr(locale, 'estimated_value'), style: Theme.of(context).textTheme.bodySmall),
                          Text(
                            '${(_quote!['estimate'] as Map?)?['formatted'] ?? ''}',
                            style: const TextStyle(fontSize: 26, fontWeight: FontWeight.w700, color: AppTheme.brand),
                          ),
                          const SizedBox(height: 6),
                          Text('Floor ${(_quote!['floor'] as Map?)?['formatted'] ?? ''} after inspection',
                              style: Theme.of(context).textTheme.bodySmall),
                        ],
                      ),
                    ),
                  ),
                  const SizedBox(height: 16),
                  Text(tr(locale, 'address'), style: Theme.of(context).textTheme.titleMedium),
                  const SizedBox(height: 10),
                  TextField(controller: _name, decoration: const InputDecoration(labelText: 'Full name')),
                  const SizedBox(height: 10),
                  TextField(controller: _phone, keyboardType: TextInputType.phone, decoration: InputDecoration(labelText: tr(locale, 'phone'))),
                  const SizedBox(height: 10),
                  TextField(controller: _line1, decoration: const InputDecoration(labelText: 'Pickup address')),
                  const SizedBox(height: 10),
                  TextField(controller: _pincode, keyboardType: TextInputType.number, decoration: InputDecoration(labelText: tr(locale, 'pincode'))),
                  const SizedBox(height: 10),
                  TextField(controller: _imei, decoration: const InputDecoration(labelText: 'IMEI / Serial (optional)')),
                  const SizedBox(height: 16),
                  FilledButton(
                    onPressed: _busy ? null : _request,
                    child: _busy ? const CircularProgressIndicator() : Text(tr(locale, 'request_pickup')),
                  ),
                ],
                if (_error != null) ...[
                  const SizedBox(height: 12),
                  Text(_error!, style: TextStyle(color: Theme.of(context).colorScheme.error)),
                ],
              ],
            ),
    );
  }
}
