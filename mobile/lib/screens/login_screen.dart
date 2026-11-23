import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../core/theme.dart';
import '../state/session.dart';
import '../widgets/ui.dart';

class LoginScreen extends ConsumerStatefulWidget {
  const LoginScreen({super.key});

  @override
  ConsumerState<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends ConsumerState<LoginScreen> {
  final _phone = TextEditingController();
  final _code = TextEditingController();
  final _name = TextEditingController();

  bool _otpSent = false;
  bool _busy = false;
  String? _error;
  String? _hint;

  @override
  void dispose() {
    _phone.dispose();
    _code.dispose();
    _name.dispose();
    super.dispose();
  }

  Future<void> _sendOtp() async {
    final phone = _phone.text.replaceAll(RegExp(r'[^0-9]'), '');
    if (phone.length != 10) {
      setState(() => _error = 'Enter a 10-digit mobile number');
      return;
    }

    setState(() {
      _busy = true;
      _error = null;
    });

    try {
      final debug = await ref.read(repositoryProvider).sendOtp(phone);
      setState(() {
        _otpSent = true;
        _hint = debug?['code']?.toString();
      });
    } catch (error) {
      setState(() => _error = '$error');
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _verify() async {
    setState(() {
      _busy = true;
      _error = null;
    });

    try {
      final (token, profile) = await ref.read(repositoryProvider).verify(
            _phone.text.replaceAll(RegExp(r'[^0-9]'), ''),
            _code.text.trim(),
            name: _name.text.trim(),
          );

      await ref.read(sessionProvider).signIn(token, profile);
      if (mounted) context.go('/');
    } catch (error) {
      setState(() => _error = '$error');
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final locale = ref.watch(sessionProvider).locale;

    return Scaffold(
      appBar: AppBar(),
      body: ListView(
        padding: const EdgeInsets.all(24),
        children: [
          const Icon(Icons.verified_user_outlined, size: 56, color: AppTheme.brand),
          const SizedBox(height: 16),
          Text(tr(locale, 'sign_in'), style: Theme.of(context).textTheme.headlineSmall),
          const SizedBox(height: 6),
          Text(tr(locale, 'welcome_sub'), style: Theme.of(context).textTheme.bodySmall),
          const SizedBox(height: 24),
          TextField(
            controller: _phone,
            keyboardType: TextInputType.phone,
            enabled: !_otpSent,
            decoration: InputDecoration(labelText: tr(locale, 'phone'), prefixText: '+91 '),
          ),
          if (_otpSent) ...[
            const SizedBox(height: 12),
            TextField(
              controller: _code,
              keyboardType: TextInputType.number,
              decoration: InputDecoration(labelText: tr(locale, 'otp'), helperText: _hint == null ? null : 'Local test OTP: $_hint'),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: _name,
              textCapitalization: TextCapitalization.words,
              decoration: const InputDecoration(labelText: 'Your name (new users)'),
            ),
          ],
          if (_error != null) ...[
            const SizedBox(height: 12),
            Text(_error!, style: TextStyle(color: Theme.of(context).colorScheme.error)),
          ],
          const SizedBox(height: 20),
          FilledButton(
            onPressed: _busy ? null : (_otpSent ? _verify : _sendOtp),
            child: _busy
                ? const CircularProgressIndicator()
                : Text(tr(locale, _otpSent ? 'verify' : 'send_otp')),
          ),
          if (_otpSent)
            TextButton(
              onPressed: _busy
                  ? null
                  : () => setState(() {
                        _otpSent = false;
                        _code.clear();
                      }),
              child: const Text('Change number'),
            ),
        ],
      ),
    );
  }
}
