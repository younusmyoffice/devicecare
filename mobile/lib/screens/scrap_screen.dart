import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../core/theme.dart';
import '../state/session.dart';
import '../widgets/ui.dart';

class ScrapScreen extends ConsumerStatefulWidget {
  const ScrapScreen({super.key});

  @override
  ConsumerState<ScrapScreen> createState() => _ScrapScreenState();
}

class _ScrapScreenState extends ConsumerState<ScrapScreen> {
  final _name = TextEditingController();
  final _phone = TextEditingController();
  final _line1 = TextEditingController();
  final _pincode = TextEditingController();

  List<Map<String, dynamic>> _rates = [];
  List<Map<String, dynamic>> _cities = [];
  final Map<int, double> _quantities = {};
  int? _cityId;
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
      final repository = ref.read(repositoryProvider);
      final cities = await repository.cities();
      final cityId = cities.isEmpty ? null : cities.first['id'] as int;
      final rates = await repository.scrapRates(cityId: cityId);

      if (mounted) {
        setState(() {
          _cities = cities;
          _cityId = cityId;
          _rates = (rates['data'] as List? ?? []).whereType<Map<String, dynamic>>().toList();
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

  Future<void> _changeCity(int? cityId) async {
    setState(() {
      _cityId = cityId;
      _quantities.clear();
      _loading = true;
    });

    try {
      final rates = await ref.read(repositoryProvider).scrapRates(cityId: cityId);
      if (mounted) {
        setState(() {
          _rates = (rates['data'] as List? ?? []).whereType<Map<String, dynamic>>().toList();
          _loading = false;
        });
      }
    } catch (error) {
      if (mounted) setState(() {
        _error = '$error';
        _loading = false;
      });
    }
  }

  double get _estimatedTotal {
    var total = 0.0;
    for (final rate in _rates) {
      final id = rate['id'] as int;
      final qty = _quantities[id] ?? 0;
      total += qty * ((rate['rate'] as Map?)?['paise'] as int? ?? 0);
    }
    return total / 100;
  }

  Future<void> _submit() async {
    if (_quantities.isEmpty) {
      setState(() => _error = 'Add at least one item.');
      return;
    }

    if (_line1.text.trim().isEmpty || _pincode.text.trim().length != 6 || _cityId == null) {
      setState(() => _error = 'Enter the pickup address and 6-digit pincode.');
      return;
    }

    setState(() {
      _busy = true;
      _error = null;
    });

    try {
      final pickup = await ref.read(repositoryProvider).requestScrapPickup({
        'customer_name': _name.text.trim(),
        'customer_phone': _phone.text.trim(),
        'city_id': _cityId,
        'type': 'household',
        'address': {'line1': _line1.text.trim(), 'pincode': _pincode.text.trim()},
        'pincode': _pincode.text.trim(),
        'items': _quantities.map((key, value) => MapEntry('$key', value)),
      });

      if (!mounted) return;
      await showDialog<void>(
        context: context,
        builder: (context) => AlertDialog(
          title: const Text('Pickup booked'),
          content: Text('Pickup code ${pickup['code']}. We will weigh the items and pay you on the spot.'),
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
    for (final controller in [_name, _phone, _line1, _pincode]) {
      controller.dispose();
    }
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final locale = ref.watch(sessionProvider).locale;

    return Scaffold(
      appBar: AppBar(title: Text(tr(locale, 'scrap_title'))),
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
                        Text(tr(locale, 'scrap_title'), style: Theme.of(context).textTheme.titleMedium),
                        const SizedBox(height: 4),
                        Text(tr(locale, 'scrap_sub'), style: Theme.of(context).textTheme.bodySmall),
                        const SizedBox(height: 12),
                        DropdownButtonFormField<int>(
                          value: _cityId,
                          decoration: InputDecoration(labelText: tr(locale, 'city')),
                          items: [
                            for (final city in _cities)
                              DropdownMenuItem(value: city['id'] as int, child: Text('${city['name']}')),
                          ],
                          onChanged: _changeCity,
                        ),
                      ],
                    ),
                  ),
                ),
                const SizedBox(height: 12),
                for (final rate in _rates)
                  Card(
                    child: ListTile(
                      title: Text('${rate['name']}'),
                      subtitle: Text('${(rate['rate'] as Map?)?['formatted'] ?? ''} / ${rate['unit']}'),
                      trailing: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          IconButton(
                            onPressed: () {
                              final id = rate['id'] as int;
                              final next = (_quantities[id] ?? 0) - 1;
                              setState(() {
                                if (next <= 0) {
                                  _quantities.remove(id);
                                } else {
                                  _quantities[id] = next;
                                }
                              });
                            },
                            icon: const Icon(Icons.remove_circle_outline),
                          ),
                          Text('${_quantities[rate['id']] ?? 0}'),
                          IconButton(
                            onPressed: () {
                              final id = rate['id'] as int;
                              setState(() => _quantities[id] = (_quantities[id] ?? 0) + 1);
                            },
                            icon: const Icon(Icons.add_circle_outline),
                          ),
                        ],
                      ),
                    ),
                  ),
                const SizedBox(height: 12),
                Card(
                  child: Padding(
                    padding: const EdgeInsets.all(16),
                    child: Column(
                      children: [
                        Row(
                          children: [
                            Text(tr(locale, 'estimated_value')),
                            const Spacer(),
                            Text('₹${_estimatedTotal.toStringAsFixed(0)}',
                                style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w700, color: AppTheme.brand)),
                          ],
                        ),
                        Text('Final amount is confirmed after weighing.',
                            style: Theme.of(context).textTheme.bodySmall),
                      ],
                    ),
                  ),
                ),
                const SizedBox(height: 12),
                Text(tr(locale, 'address'), style: Theme.of(context).textTheme.titleMedium),
                const SizedBox(height: 10),
                TextField(controller: _name, decoration: const InputDecoration(labelText: 'Full name')),
                const SizedBox(height: 10),
                TextField(controller: _phone, keyboardType: TextInputType.phone, decoration: InputDecoration(labelText: tr(locale, 'phone'))),
                const SizedBox(height: 10),
                TextField(controller: _line1, decoration: const InputDecoration(labelText: 'Pickup address')),
                const SizedBox(height: 10),
                TextField(controller: _pincode, keyboardType: TextInputType.number, decoration: InputDecoration(labelText: tr(locale, 'pincode'))),
                if (_error != null) ...[
                  const SizedBox(height: 10),
                  Text(_error!, style: TextStyle(color: Theme.of(context).colorScheme.error)),
                ],
                const SizedBox(height: 16),
                FilledButton(
                  onPressed: _busy ? null : _submit,
                  child: _busy ? const CircularProgressIndicator() : Text(tr(locale, 'request_pickup')),
                ),
              ],
            ),
    );
  }
}
