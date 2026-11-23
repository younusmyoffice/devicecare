import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../core/theme.dart';
import '../models/models.dart';
import '../state/session.dart';
import '../widgets/ui.dart';

class HomeScreen extends ConsumerWidget {
  const HomeScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final session = ref.watch(sessionProvider);
    final repository = ref.watch(repositoryProvider);
    final locale = session.locale;

    return Scaffold(
      appBar: AppBar(
        title: Text(tr(locale, 'app_name')),
        actions: [
          IconButton(
            tooltip: tr(locale, 'notifications'),
            onPressed: () => context.push('/notifications'),
            icon: const Icon(Icons.notifications_none_rounded),
          ),
          IconButton(
            tooltip: tr(locale, 'language'),
            onPressed: () => session.setLocale(locale == 'en' ? 'hi' : 'en'),
            icon: const Icon(Icons.translate_rounded),
          ),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: () async => ref.invalidate(homeProductsProvider),
        child: ListView(
          padding: const EdgeInsets.fromLTRB(16, 4, 16, 24),
          children: [
            _Hero(session: session),
            const SizedBox(height: 16),
            GridView.count(
              crossAxisCount: 2,
              shrinkWrap: true,
              physics: const NeverScrollableScrollPhysics(),
              mainAxisSpacing: 12,
              crossAxisSpacing: 12,
              childAspectRatio: 1.55,
              children: [
                _QuickAction(
                  icon: Icons.build_circle_outlined,
                  label: tr(locale, 'book_repair'),
                  onTap: () => context.push('/repairs/book'),
                ),
                _QuickAction(
                  icon: Icons.laptop_mac_outlined,
                  label: tr(locale, 'shop_laptops'),
                  onTap: () => context.go('/shop'),
                ),
                _QuickAction(
                  icon: Icons.currency_rupee_rounded,
                  label: tr(locale, 'buyback'),
                  onTap: () => context.push('/buyback'),
                ),
                _QuickAction(
                  icon: Icons.recycling_rounded,
                  label: tr(locale, 'scrap_title'),
                  onTap: () => context.push('/scrap'),
                ),
              ],
            ),
            if (session.isStaff) ...[
              const SizedBox(height: 12),
              Card(
                child: ListTile(
                  leading: const Icon(Icons.badge_outlined),
                  title: Text(tr(locale, 'staff_mode')),
                  subtitle: Text(tr(locale, 'assigned_repairs')),
                  trailing: const Icon(Icons.chevron_right),
                  onTap: () => context.push('/staff'),
                ),
              ),
            ],
            SectionHeader(
              title: tr(locale, 'featured'),
              action: tr(locale, 'view_all'),
              onAction: () => context.go('/shop'),
            ),
            SizedBox(
              height: 264,
              child: FutureBuilder<List<Product>>(
                future: ref.watch(homeProductsProvider),
                builder: (context, snapshot) {
                  if (snapshot.connectionState == ConnectionState.waiting) return const Loading();
                  if (snapshot.hasError) {
                    return AppErrorView(message: '${snapshot.error}', onRetry: () => ref.invalidate(homeProductsProvider));
                  }

                  final products = snapshot.data ?? [];
                  if (products.isEmpty) {
                    return AppEmpty(icon: Icons.laptop_mac, title: tr(locale, 'no_orders'));
                  }

                  return ListView.separated(
                    scrollDirection: Axis.horizontal,
                    itemCount: products.length,
                    separatorBuilder: (_, __) => const SizedBox(width: 12),
                    itemBuilder: (context, index) => SizedBox(
                      width: 200,
                      child: _ProductCard(product: products[index]),
                    ),
                  );
                },
              ),
            ),
            const SizedBox(height: 20),
            Card(
              child: Padding(
                padding: const EdgeInsets.all(16),
                child: Row(
                  children: [
                    const Icon(Icons.build_outlined, color: AppTheme.brand),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(tr(locale, 'amc'), style: Theme.of(context).textTheme.titleSmall),
                          Text(tr(locale, 'welcome_sub'), style: Theme.of(context).textTheme.bodySmall),
                        ],
                      ),
                    ),
                    TextButton(
                      onPressed: () => _showAmc(context, ref),
                      child: Text(tr(locale, 'view_all')),
                    ),
                  ],
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  void _showAmc(BuildContext context, WidgetRef ref) {
    final session = ref.read(sessionProvider);
    if (!session.signedIn) {
      context.push('/login');
      return;
    }
    context.push('/account');
  }
}

final homeProductsProvider = FutureProvider.autoDispose<List<Product>>((ref) {
  return ref.watch(repositoryProvider).products(sort: 'popular');
});

class _Hero extends StatelessWidget {
  const _Hero({required this.session});

  final Session session;

  @override
  Widget build(BuildContext context) {
    final locale = session.locale;

    return Container(
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          colors: [AppTheme.brand, Color(0xFF115E59)],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(22),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            session.signedIn ? 'Hi, ${session.profile?.name.split(' ').first ?? ''}' : tr(locale, 'welcome'),
            style: const TextStyle(color: Colors.white, fontSize: 22, fontWeight: FontWeight.w700),
          ),
          const SizedBox(height: 6),
          Text(tr(locale, 'welcome_sub'), style: const TextStyle(color: Colors.white70)),
          const SizedBox(height: 16),
          Row(
            children: [
              Expanded(
                child: FilledButton(
                  style: FilledButton.styleFrom(backgroundColor: Colors.white, foregroundColor: AppTheme.brand),
                  onPressed: () => GoRouter.of(context).push('/repairs/book'),
                  child: Text(tr(locale, 'book_repair')),
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: OutlinedButton(
                  style: OutlinedButton.styleFrom(
                    foregroundColor: Colors.white,
                    side: const BorderSide(color: Colors.white54),
                    minimumSize: const Size.fromHeight(50),
                  ),
                  onPressed: () => GoRouter.of(context).push('/scrap'),
                  child: Text(tr(locale, 'scrap_value')),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _QuickAction extends StatelessWidget {
  const _QuickAction({required this.icon, required this.label, required this.onTap});

  final IconData icon;
  final String label;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: Colors.white,
      borderRadius: BorderRadius.circular(18),
      child: InkWell(
        borderRadius: BorderRadius.circular(18),
        onTap: onTap,
        child: Container(
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(18),
            border: Border.all(color: const Color(0xFFE2E8F0)),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Icon(icon, color: AppTheme.brand),
              Text(label, style: const TextStyle(fontWeight: FontWeight.w600)),
            ],
          ),
        ),
      ),
    );
  }
}

class _ProductCard extends StatelessWidget {
  const _ProductCard({required this.product});

  final Product product;

  @override
  Widget build(BuildContext context) {
    return Card(
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: () => GoRouter.of(context).push('/product/${product.slug}'),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            SizedBox(
              height: 120,
              width: double.infinity,
              child: product.photo.isEmpty
                  ? const ColoredBox(color: Color(0xFFF1F5F9), child: Icon(Icons.laptop_mac, size: 40))
                  : CachedNetworkImage(imageUrl: mediaUrl(product.photo), fit: BoxFit.cover),
            ),
            Padding(
              padding: const EdgeInsets.all(10),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(product.title, maxLines: 2, overflow: TextOverflow.ellipsis, style: const TextStyle(fontWeight: FontWeight.w600)),
                  const SizedBox(height: 4),
                  Text('${product.condition} · ${product.specs['ram'] ?? ''} ${product.specs['storage'] ?? ''}',
                      style: Theme.of(context).textTheme.bodySmall),
                  const SizedBox(height: 6),
                  Text(product.priceLabel, style: const TextStyle(fontWeight: FontWeight.w700, color: AppTheme.brand)),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}
