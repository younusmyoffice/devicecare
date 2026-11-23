import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../state/session.dart';
import '../widgets/ui.dart';

class RepairBookScreen extends ConsumerStatefulWidget {
  const RepairBookScreen({super.key});

  @override
  ConsumerState<RepairBookScreen> createState() => _RepairBookScreenState();
}

class _RepairBookScreenState extends ConsumerState<RepairBookScreen> {
  final _name = TextEditingController();
  final _phone = TextEditingController();
  final _line1 = TextEditingController();
  final _pincode = TextEditingController();
  final _notes = TextEditingController();

  List<Map<String, dynamic>> _categories = [];
  List<Map<String, dynamic>> _cities = [];
  List<Map<String, dynamic>> _brands = [];
  List<Map<String, dynamic>> _models = [];
  List<Map<String, dynamic>> _services = [];

  int? _categoryId;
  int? _brandId;
  int? _modelId;
  int? _cityId;
  final Set<int> _serviceIds = {};
  String _mode = 'doorstep';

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
      final results = await Future.wait([repository.categories(), repository.cities()]);
      if (!mounted) return;
      setState(() {
        _categories = results[0];
        _cities = results[1];
        _cityId = _cities.isEmpty ? null : _cities.first['id'] as int?;
        _loading = false;
      });
    } catch (error) {
      if (mounted) setState(() {
        _error = '$error';
        _loading = false;
      });
    }
  }

  Future<void> _loadBrands(int categoryId) async {
    setState(() {
      _categoryId = categoryId;
      _brandId = null;
      _modelId = null;
      _brands = [];
      _models = [];
      _services = [];
    });

    final brands = await ref.read(repositoryProvider).brands(categoryId: categoryId);
    if (mounted) setState(() => _brands = brands);
  }

  Future<void> _loadModels(int brandId) async {
    setState(() {
      _brandId = brandId;
      _modelId = null;
      _models = [];
      _services = [];
    });

    final models = await ref.read(repositoryProvider).models(categoryId: _categoryId, brandId: brandId);
    if (mounted) setState(() => _models = models);
  }

  Future<void> _loadPrices(int modelId) async {
    setState(() {
      _modelId = modelId;
      _services = [];
      _serviceIds.clear();
    });

    final prices = await ref.read(repositoryProvider).repairPrices(modelId, cityId: _cityId);
    if (mounted) {
      setState(() => _services = (prices['services'] as List? ?? []).whereType<Map<String, dynamic>>().toList());
    }
  }

  Future<void> _submit() async {
    if (_categoryId == null || _brandId == null || _serviceIds.isEmpty) {
      setState(() => _error = 'Choose a device and at least one service.');
      return;
    }

    if (_line1.text.trim().isEmpty || _pincode.text.trim().length != 6 || _cityId == null) {
      setState(() => _error = 'Enter your address, city and 6-digit pincode.');
      return;
    }

    setState(() {
      _busy = true;
      _error = null;
    });

    try {
      final job = await ref.read(repositoryProvider).bookRepair({
        'device_category_id': _categoryId,
        'brand_id': _brandId,
        if (_modelId != null) 'device_model_id': _modelId,
        'service_ids': _serviceIds.toList(),
        'service_mode': _mode,
        'customer_name': _name.text.trim(),
        'customer_phone': _phone.text.trim(),
        'address': {
          'line1': _line1.text.trim(),
          'city_id': _cityId,
          'pincode': _pincode.text.trim(),
        },
        'pincode': _pincode.text.trim(),
        if (_notes.text.trim().isNotEmpty) 'notes': _notes.text.trim(),
      });

      if (!mounted) return;
      ref.invalidate(repairsProvider);
      await showDialog<void>(
        context: context,
        builder: (context) => AlertDialog(
          title: const Text('Booking confirmed'),
          content: Text('Your repair code is ${job['code']}. We will call you shortly.'),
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
    for (final controller in [_name, _phone, _line1, _pincode, _notes]) {
      controller.dispose();
    }
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final locale = ref.watch(sessionProvider).locale;

    return Scaffold(
      appBar: AppBar(title: Text(tr(locale, 'book_repair_title'))),
      body: _loading
          ? const Loading()
          : _error != null && _categories.isEmpty
              ? AppErrorView(message: _error!, onRetry: _load)
              : ListView(
                  padding: const EdgeInsets.all(16),
                  children: [
                    DropdownButtonFormField<int>(
                      value: _categoryId,
                      decoration: InputDecoration(labelText: tr(locale, 'device_category')),
                      items: [
                        for (final category in _categories)
                          DropdownMenuItem(value: category['id'] as int, child: Text('${category['name']}')),
                      ],
                      onChanged: (value) => value == null ? null : _loadBrands(value),
                    ),
                    const SizedBox(height: 10),
                    DropdownButtonFormField<int>(
                      value: _brandId,
                      decoration: InputDecoration(labelText: tr(locale, 'brand')),
                      items: [
                        for (final brand in _brands)
                          DropdownMenuItem(value: brand['id'] as int, child: Text('${brand['name']}')),
                      ],
                      onChanged: _categoryId == null ? null : (value) => value == null ? null : _loadModels(value),
                    ),
                    const SizedBox(height: 10),
                    DropdownButtonFormField<int>(
                      value: _modelId,
                      decoration: const InputDecoration(labelText: 'Model'),
                      items: [
                        for (final model in _models)
                          DropdownMenuItem(value: model['id'] as int, child: Text('${model['full_name'] ?? model['name']}')),
                      ],
                      onChanged: _brandId == null ? null : (value) => value == null ? null : _loadPrices(value),
                    ),
                    const SizedBox(height: 10),
                    DropdownButtonFormField<int>(
                      value: _cityId,
                      decoration: InputDecoration(labelText: tr(locale, 'city')),
                      items: [
                        for (final city in _cities)
                          DropdownMenuItem(value: city['id'] as int, child: Text('${city['name']}')),
                      ],
                      onChanged: (value) => setState(() => _cityId = value),
                    ),
                    const SizedBox(height: 16),
                    Text(tr(locale, 'service'), style: Theme.of(context).textTheme.titleMedium),
                    if (_modelId == null)
                      Padding(
                        padding: const EdgeInsets.only(top: 6),
                        child: Text('Pick a model to see service prices', style: Theme.of(context).textTheme.bodySmall),
                      )
                    else
                      for (final service in _services)
                        CheckboxListTile(
                          value: _serviceIds.contains(service['id'] as int),
                          contentPadding: EdgeInsets.zero,
                          title: Text('${service['name']}'),
                          subtitle: Text('${(service['price'] as Map?)?['formatted'] ?? ''} · ${service['warranty_days']} day warranty'),
                          onChanged: (checked) => setState(() {
                            final id = service['id'] as int;
                            if (checked == true) {
                              _serviceIds.add(id);
                            } else {
                              _serviceIds.remove(id);
                            }
                          }),
                        ),
                    const SizedBox(height: 12),
                    SegmentedButton<String>(
                      segments: [
                        ButtonSegment(value: 'doorstep', label: Text(tr(locale, 'doorstep'))),
                        ButtonSegment(value: 'pickup', label: Text(tr(locale, 'pickup'))),
                        ButtonSegment(value: 'walkin', label: Text(tr(locale, 'walkin'))),
                      ],
                      selected: {_mode},
                      onSelectionChanged: (value) => setState(() => _mode = value.first),
                    ),
                    const SizedBox(height: 16),
                    Text(tr(locale, 'address'), style: Theme.of(context).textTheme.titleMedium),
                    const SizedBox(height: 10),
                    TextField(controller: _name, decoration: const InputDecoration(labelText: 'Full name')),
                    const SizedBox(height: 10),
                    TextField(controller: _phone, keyboardType: TextInputType.phone, decoration: InputDecoration(labelText: tr(locale, 'phone'))),
                    const SizedBox(height: 10),
                    TextField(controller: _line1, decoration: const InputDecoration(labelText: 'Address line 1')),
                    const SizedBox(height: 10),
                    TextField(controller: _pincode, keyboardType: TextInputType.number, decoration: InputDecoration(labelText: tr(locale, 'pincode'))),
                    const SizedBox(height: 10),
                    TextField(controller: _notes, maxLines: 3, decoration: InputDecoration(labelText: tr(locale, 'notes'))),
                    if (_error != null) ...[
                      const SizedBox(height: 10),
                      Text(_error!, style: TextStyle(color: Theme.of(context).colorScheme.error)),
                    ],
                    const SizedBox(height: 20),
                    FilledButton(
                      onPressed: _busy ? null : _submit,
                      child: _busy ? const CircularProgressIndicator() : Text(tr(locale, 'confirm_booking')),
                    ),
                  ],
                ),
    );
  }
}
