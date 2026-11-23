import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:url_launcher/url_launcher.dart';

import '../models/models.dart';
import '../state/session.dart';
import '../widgets/ui.dart';

class OrdersScreen extends ConsumerStatefulWidget {
  const OrdersScreen({super.key});

  @override
  ConsumerState<OrdersScreen> createState() => _OrdersScreenState();
}

class _OrdersScreenState extends ConsumerState<OrdersScreen> {
  late Future<List<OrderSummary>> _future;

  @override
  void initState() {
    super.initState();
    _future = ref.read(repositoryProvider).orders();
  }

  @override
  Widget build(BuildContext context) {
    final locale = ref.watch(sessionProvider).locale;

    return Scaffold(
      appBar: AppBar(title: Text(tr(locale, 'orders'))),
      body: FutureBuilder<List<OrderSummary>>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) return const Loading();
          if (snapshot.hasError) {
            return AppErrorView(
              message: '${snapshot.error}',
              onRetry: () => setState(() => _future = ref.read(repositoryProvider).orders()),
            );
          }

          final orders = snapshot.data ?? [];
          if (orders.isEmpty) {
            return AppEmpty(
              icon: Icons.receipt_long_outlined,
              title: tr(locale, 'no_orders'),
              actionLabel: tr(locale, 'shop_laptops'),
              onAction: () => context.go('/shop'),
            );
          }

          return RefreshIndicator(
            onRefresh: () async => setState(() => _future = ref.read(repositoryProvider).orders()),
            child: ListView.separated(
              padding: const EdgeInsets.all(16),
              itemCount: orders.length,
              separatorBuilder: (_, __) => const SizedBox(height: 10),
              itemBuilder: (context, index) {
                final order = orders[index];
                return Card(
                  child: Padding(
                    padding: const EdgeInsets.all(14),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            Expanded(
                              child: Text(order.code, style: const TextStyle(fontWeight: FontWeight.w700)),
                            ),
                            StatusChip(label: order.statusLabel),
                          ],
                        ),
                        const SizedBox(height: 6),
                        Text('${order.items.length} item(s) · ${formatDate(order.createdAt)}'),
                        const SizedBox(height: 8),
                        Row(
                          children: [
                            Text(order.total, style: const TextStyle(fontWeight: FontWeight.w600)),
                            const Spacer(),
                            StatusChip(
                              label: order.paymentStatus,
                              color: order.paymentStatus == 'paid' ? Colors.green : Colors.orange,
                            ),
                            if (order.invoiceUrl != null)
                              IconButton(
                                tooltip: 'Invoice',
                                onPressed: () => launchUrl(Uri.parse(mediaUrl(order.invoiceUrl!))),
                                icon: const Icon(Icons.picture_as_pdf_outlined),
                              ),
                          ],
                        ),
                      ],
                    ),
                  ),
                );
              },
            ),
          );
        },
      ),
    );
  }
}
