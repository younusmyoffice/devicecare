import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../core/config.dart';
import '../services/payments.dart';
import '../state/session.dart';
import '../widgets/ui.dart';

class CheckoutScreen extends ConsumerStatefulWidget {
  const CheckoutScreen({super.key});

  @override
  ConsumerState<CheckoutScreen> createState() => _CheckoutScreenState();
}

class _CheckoutScreenState extends ConsumerState<CheckoutScreen> {
  final _form = GlobalKey<FormState>();
  final _name = TextEditingController();
  final _phone = TextEditingController();
  final _email = TextEditingController();
  final _line1 = TextEditingController();
  final _line2 = TextEditingController();
  final _city = TextEditingController();
  final _state = TextEditingController();
  final _pincode = TextEditingController();

  String _method = 'cod';
  bool _busy = false;

  @override
  void initState() {
    super.initState();
    final profile = ref.read(sessionProvider).profile;
    _name.text = profile?.name ?? '';
    _phone.text = profile?.phone ?? '';
    _email.text = profile?.email ?? '';
  }

  @override
  void dispose() {
    for (final controller in [_name, _phone, _email, _line1, _line2, _city, _state, _pincode]) {
      controller.dispose();
    }
    super.dispose();
  }

  Future<void> _placeOrder() async {
    if (!(_form.currentState?.validate() ?? false)) return;

    final session = ref.read(sessionProvider);
    final repository = ref.read(repositoryProvider);
    setState(() => _busy = true);

    try {
      final response = await repository.placeOrder({
        'payment_method': _method,
        'customer_name': _name.text.trim(),
        'customer_phone': _phone.text.trim(),
        if (_email.text.trim().isNotEmpty) 'customer_email': _email.text.trim(),
        'delivery_type': 'shipping',
        'shipping_address': {
          'name': _name.text.trim(),
          'phone': _phone.text.trim(),
          'line1': _line1.text.trim(),
          'line2': _line2.text.trim(),
          'city': _city.text.trim(),
          'state': _state.text.trim(),
          'pincode': _pincode.text.trim(),
        },
      });

      final order = response['data'] as Map<String, dynamic>;
      final orderCode = '${order['code']}';

      if (_method != 'cod') {
        final payment = response['payment'] as Map<String, dynamic>? ?? {};

        await payOrder(
          repository: repository,
          context: context,
          orderCode: orderCode,
          gateway: _method,
          production: AppConfig.cashfreeProduction,
          amountPaise: (payment['amount'] as Map?)?['paise'] as int? ?? 0,
          customerName: _name.text.trim(),
          customerPhone: _phone.text.trim(),
          razorpayKey: payment['key']?.toString(),
          razorpayOrderId: payment['order_id']?.toString(),
          paymentSessionId: payment['payment_session_id']?.toString(),
        );
      }

      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(session.t('order_placed'))),
      );
      context.go('/orders');
    } catch (error) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('$error')));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final locale = ref.watch(sessionProvider).locale;

    return Scaffold(
      appBar: AppBar(title: Text(tr(locale, 'checkout'))),
      body: Form(
        key: _form,
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            Text(tr(locale, 'address'), style: Theme.of(context).textTheme.titleMedium),
            const SizedBox(height: 10),
            _field(_name, 'Full name', required: true),
            _field(_phone, tr(locale, 'phone'), required: true, keyboard: TextInputType.phone),
            _field(_email, 'Email (optional)', keyboard: TextInputType.emailAddress),
            _field(_line1, 'Address line 1', required: true),
            _field(_line2, 'Address line 2'),
            Row(
              children: [
                Expanded(child: _field(_city, tr(locale, 'city'), required: true)),
                const SizedBox(width: 10),
                Expanded(child: _field(_state, 'State', required: true)),
              ],
            ),
            _field(_pincode, tr(locale, 'pincode'), required: true, keyboard: TextInputType.number, digits: 6),
            const SizedBox(height: 16),
            Text(tr(locale, 'payment'), style: Theme.of(context).textTheme.titleMedium),
            const SizedBox(height: 8),
            for (final option in {
              'cod': tr(locale, 'cod'),
              'razorpay': 'Razorpay',
              'cashfree': 'Cashfree',
            }.entries)
              RadioListTile<String>(
                value: option.key,
                groupValue: _method,
                title: Text(option.value),
                contentPadding: EdgeInsets.zero,
                onChanged: (value) => setState(() => _method = value ?? 'cod'),
              ),
            const SizedBox(height: 16),
            FilledButton(
              onPressed: _busy ? null : _placeOrder,
              child: _busy ? const CircularProgressIndicator() : Text(tr(locale, 'place_order')),
            ),
          ],
        ),
      ),
    );
  }

  Widget _field(
    TextEditingController controller,
    String label, {
    bool required = false,
    TextInputType? keyboard,
    int? digits,
  }) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: TextFormField(
        controller: controller,
        keyboardType: keyboard,
        decoration: InputDecoration(labelText: label),
        validator: (value) {
          if (required && (value == null || value.trim().isEmpty)) return 'Required';
          if (digits != null && (value == null || value.trim().length != digits)) return 'Enter $digits digits';
          return null;
        },
      ),
    );
  }
}
