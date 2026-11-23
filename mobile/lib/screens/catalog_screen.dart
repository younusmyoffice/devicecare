import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../models/models.dart';
import '../state/session.dart';
import '../widgets/ui.dart';

class CatalogScreen extends ConsumerStatefulWidget {
  const CatalogScreen({super.key});

  @override
  ConsumerState<CatalogScreen> createState() => _CatalogScreenState();
}

class _CatalogScreenState extends ConsumerState<CatalogScreen> {
  final _search = TextEditingController();
  String _sort = 'newest';
  late Future<List<Product>> _future;

  @override
  void initState() {
    super.initState();
    _future = _load();
  }

  Future<List<Product>> _load() =>
      ref.read(repositoryProvider).products(q: _search.text.trim(), sort: _sort);

  void _reload() => setState(() => _future = _load());

  @override
  void dispose() {
    _search.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final locale = ref.watch(sessionProvider).locale;

    return Scaffold(
      appBar: AppBar(
        title: Text(tr(locale, 'shop')),
        actions: [
          IconButton(
            icon: const Icon(Icons.shopping_cart_outlined),
            onPressed: () => context.push('/cart'),
          ),
        ],
      ),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 0, 16, 8),
            child: TextField(
              controller: _search,
              textInputAction: TextInputAction.search,
              onSubmitted: (_) => _reload(),
              decoration: InputDecoration(
                hintText: tr(locale, 'search'),
                prefixIcon: const Icon(Icons.search),
                suffixIcon: IconButton(icon: const Icon(Icons.tune), onPressed: _showSort),
              ),
            ),
          ),
          Expanded(
            child: FutureBuilder<List<Product>>(
              future: _future,
              builder: (context, snapshot) {
                if (snapshot.connectionState == ConnectionState.waiting) return const Loading();
                if (snapshot.hasError) return AppErrorView(message: '${snapshot.error}', onRetry: _reload);

                final products = snapshot.data ?? [];
                if (products.isEmpty) {
                  return AppEmpty(
                    icon: Icons.search_off_rounded,
                    title: tr(locale, 'empty_cart'),
                    actionLabel: tr(locale, 'retry'),
                    onAction: _reload,
                  );
                }

                return GridView.builder(
                  padding: const EdgeInsets.all(16),
                  gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
                    crossAxisCount: 2,
                    mainAxisSpacing: 12,
                    crossAxisSpacing: 12,
                    childAspectRatio: 0.68,
                  ),
                  itemCount: products.length,
                  itemBuilder: (context, index) => _ProductTile(product: products[index], locale: locale),
                );
              },
            ),
          ),
        ],
      ),
    );
  }

  void _showSort() {
    showModalBottomSheet<void>(
      context: context,
      builder: (context) => SafeArea(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            for (final option in const {
              'newest': 'Newest first',
              'price_asc': 'Price: low to high',
              'price_desc': 'Price: high to low',
              'popular': 'Popular',
            }.entries)
              ListTile(
                title: Text(option.value),
                trailing: _sort == option.key ? const Icon(Icons.check) : null,
                onTap: () {
                  setState(() {
                    _sort = option.key;
                    _future = _load();
                  });
                  Navigator.pop(context);
                },
              ),
          ],
        ),
      ),
    );
  }
}

class _ProductTile extends StatelessWidget {
  const _ProductTile({required this.product, required this.locale});

  final Product product;
  final String locale;

  @override
  Widget build(BuildContext context) {
    return Card(
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: () => GoRouter.of(context).push('/product/${product.slug}'),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Expanded(
              child: product.photo.isEmpty
                  ? const ColoredBox(color: Color(0xFFF1F5F9), child: Center(child: Icon(Icons.laptop_mac, size: 40)))
                  : CachedNetworkImage(imageUrl: mediaUrl(product.photo), fit: BoxFit.cover, width: double.infinity),
            ),
            Padding(
              padding: const EdgeInsets.all(10),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(product.title, maxLines: 2, overflow: TextOverflow.ellipsis, style: const TextStyle(fontWeight: FontWeight.w600)),
                  const SizedBox(height: 4),
                  if (product.specs['cpu'] != null && product.specs['cpu']!.isNotEmpty)
                    Text(product.specs['cpu']!, maxLines: 1, overflow: TextOverflow.ellipsis, style: Theme.of(context).textTheme.bodySmall),
                  const SizedBox(height: 6),
                  Text(product.priceLabel, style: const TextStyle(fontWeight: FontWeight.w700)),
                  if (!product.inStock) Text(tr(locale, 'out_of_stock'), style: Theme.of(context).textTheme.bodySmall),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}
