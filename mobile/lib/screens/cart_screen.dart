import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../models/models.dart';
import '../state/session.dart';
import '../widgets/ui.dart';

class CartScreen extends ConsumerStatefulWidget {
  const CartScreen({super.key});

  @override
  ConsumerState<CartScreen> createState() => _CartScreenState();
}

class _CartScreenState extends ConsumerState<CartScreen> {
  late Future<CartData> _future;
  final _coupon = TextEditingController();
  bool _busy = false;

  @override
  void initState() {
    super.initState();
    _future = ref.read(repositoryProvider).cart();
  }

  void _reload([CartData? data]) {
    setState(() => _future = data == null ? ref.read(repositoryProvider).cart() : Future.value(data));
  }

  Future<void> _run(Future<CartData> Function() action) async {
    setState(() => _busy = true);
    try {
      final cart = await action();
      if (mounted) _reload(cart);
    } catch (error) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('$error')));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  void dispose() {
    _coupon.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final session = ref.watch(sessionProvider);
    final locale = session.locale;

    if (!session.signedIn) {
      return Scaffold(
        appBar: AppBar(title: Text(tr(locale, 'cart'))),
        body: SignedOutPrompt(
          message: tr(locale, 'sign_in'),
          actionLabel: tr(locale, 'sign_in'),
          onAction: () => context.push('/login'),
        ),
      );
    }

    return Scaffold(
      appBar: AppBar(title: Text(tr(locale, 'cart'))),
      body: FutureBuilder<CartData>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) return const Loading();
          if (snapshot.hasError) return AppErrorView(message: '${snapshot.error}', onRetry: _reload);

          final cart = snapshot.data!;
          if (cart.isEmpty) {
            return AppEmpty(
              icon: Icons.shopping_cart_outlined,
              title: tr(locale, 'empty_cart'),
              actionLabel: tr(locale, 'shop_laptops'),
              onAction: () => context.go('/shop'),
            );
          }

          return Column(
            children: [
              Expanded(
                child: ListView.separated(
                  padding: const EdgeInsets.all(16),
                  itemCount: cart.lines.length,
                  separatorBuilder: (_, __) => const SizedBox(height: 10),
                  itemBuilder: (context, index) {
                    final line = cart.lines[index];
                    return Card(
                      child: Padding(
                        padding: const EdgeInsets.all(12),
                        child: Row(
                          children: [
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(line.title, style: const TextStyle(fontWeight: FontWeight.w600)),
                                  const SizedBox(height: 4),
                                  Text(line.priceLabel),
                                ],
                              ),
                            ),
                            IconButton(
                              onPressed: _busy || line.qty <= 1
                                  ? null
                                  : () => _run(() => ref.read(repositoryProvider).updateCartItem(line.id, line.qty - 1)),
                              icon: const Icon(Icons.remove_circle_outline),
                            ),
                            Text('${line.qty}'),
                            IconButton(
                              onPressed: _busy ? null : () => _run(() => ref.read(repositoryProvider).updateCartItem(line.id, line.qty + 1)),
                              icon: const Icon(Icons.add_circle_outline),
                            ),
                            IconButton(
                              onPressed: _busy ? null : () => _run(() => ref.read(repositoryProvider).removeCartItem(line.id)),
                              icon: const Icon(Icons.delete_outline),
                            ),
                          ],
                        ),
                      ),
                    );
                  },
                ),
              ),
              Container(
                padding: const EdgeInsets.all(16),
                decoration: const BoxDecoration(
                  color: Colors.white,
                  border: Border(top: BorderSide(color: Color(0xFFE2E8F0))),
                ),
                child: Column(
                  children: [
                    Row(
                      children: [
                        Expanded(
                          child: TextField(
                            controller: _coupon,
                            decoration: InputDecoration(hintText: 'Coupon code', isDense: true),
                          ),
                        ),
                        const SizedBox(width: 8),
                        OutlinedButton(
                          onPressed: _busy
                              ? null
                              : () => _run(() {
                                    if (cart.coupon != null) {
                                      _coupon.clear();
                                      return ref.read(repositoryProvider).removeCoupon();
                                    }
                                    return ref.read(repositoryProvider).applyCoupon(_coupon.text.trim());
                                  }),
                          child: Text(cart.coupon ?? 'Apply'),
                        ),
                      ],
                    ),
                    const SizedBox(height: 8),
                    KeyValueRow(label: 'Subtotal', value: cart.subtotal),
                    if (cart.discount != '₹0.00') KeyValueRow(label: 'Discount', value: '- ${cart.discount}'),
                    KeyValueRow(label: tr(locale, 'total'), value: cart.total),
                    const SizedBox(height: 10),
                    FilledButton(
                      onPressed: _busy ? null : () => context.push('/checkout'),
                      child: Text(tr(locale, 'checkout')),
                    ),
                  ],
                ),
              ),
            ],
          );
        },
      ),
    );
  }
}
