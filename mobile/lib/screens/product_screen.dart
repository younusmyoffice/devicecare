import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../core/theme.dart';
import '../models/models.dart';
import '../state/session.dart';
import '../widgets/ui.dart';

class ProductScreen extends ConsumerStatefulWidget {
  const ProductScreen({super.key, required this.slug});

  final String slug;

  @override
  ConsumerState<ProductScreen> createState() => _ProductScreenState();
}

class _ProductScreenState extends ConsumerState<ProductScreen> {
  late Future<Product> _future;
  bool _busy = false;

  @override
  void initState() {
    super.initState();
    _future = ref.read(repositoryProvider).product(widget.slug);
  }

  Future<void> _addToCart(Product product) async {
    final session = ref.read(sessionProvider);
    if (!session.signedIn) {
      context.push('/login');
      return;
    }

    setState(() => _busy = true);
    try {
      await ref.read(repositoryProvider).addToCart(product.id);
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(tr(session.locale, 'success'))));
    } catch (error) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('$error')));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final locale = ref.watch(sessionProvider).locale;

    return Scaffold(
      appBar: AppBar(
        actions: [
          IconButton(icon: const Icon(Icons.shopping_cart_outlined), onPressed: () => context.push('/cart')),
        ],
      ),
      body: FutureBuilder<Product>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) return const Loading();
          if (snapshot.hasError) {
            return AppErrorView(
              message: '${snapshot.error}',
              onRetry: () => setState(() => _future = ref.read(repositoryProvider).product(widget.slug)),
            );
          }

          final product = snapshot.data!;

          return Column(
            children: [
              Expanded(
                child: ListView(
                  children: [
                    SizedBox(
                      height: 260,
                      child: product.photos.isEmpty
                          ? const ColoredBox(color: Color(0xFFF1F5F9), child: Center(child: Icon(Icons.laptop_mac, size: 72)))
                          : PageView(
                              children: [
                                for (final photo in product.photos)
                                  CachedNetworkImage(imageUrl: mediaUrl(photo), fit: BoxFit.contain),
                              ],
                            ),
                    ),
                    Padding(
                      padding: const EdgeInsets.all(16),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(product.title, style: Theme.of(context).textTheme.titleLarge),
                          const SizedBox(height: 6),
                          Row(
                            children: [
                              Text(product.priceLabel, style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w700, color: AppTheme.brand)),
                              const SizedBox(width: 10),
                              if (product.mrpPaise > product.pricePaise)
                                Text(product.mrpLabel, style: const TextStyle(decoration: TextDecoration.lineThrough)),
                            ],
                          ),
                          const SizedBox(height: 8),
                          Wrap(
                            spacing: 8,
                            children: [
                              StatusChip(label: product.condition),
                              StatusChip(label: '${product.warrantyMonths} mo warranty', color: AppTheme.accent),
                              StatusChip(label: product.inStock ? 'In stock' : tr(locale, 'out_of_stock')),
                            ],
                          ),
                          const SizedBox(height: 16),
                          Text('Specifications', style: Theme.of(context).textTheme.titleMedium),
                          const SizedBox(height: 8),
                          for (final entry in {
                            'Processor': product.specs['cpu'],
                            'RAM': product.specs['ram'],
                            'Storage': product.specs['storage'],
                            'Display': product.specs['screen'],
                          }.entries)
                            if (entry.value != null && entry.value!.isNotEmpty)
                              KeyValueRow(label: entry.key, value: entry.value!),
                          KeyValueRow(label: 'Brand', value: product.brand),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
              SafeArea(
                child: Padding(
                  padding: const EdgeInsets.fromLTRB(16, 8, 16, 12),
                  child: Row(
                    children: [
                      Expanded(
                        child: OutlinedButton(
                          onPressed: product.inStock && !_busy ? () => _addToCart(product) : null,
                          child: Text(tr(locale, 'add_to_cart')),
                        ),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: FilledButton(
                          onPressed: product.inStock && !_busy
                              ? () async {
                                  await _addToCart(product);
                                  if (!mounted) return;
                                  if (ref.read(sessionProvider).signedIn) context.push('/cart');
                                }
                              : null,
                          child: Text(tr(locale, 'checkout')),
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ],
          );
        },
      ),
    );
  }
}
