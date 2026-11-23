import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import 'core/theme.dart';
import 'screens/account_screen.dart';
import 'screens/buyback_screen.dart';
import 'screens/cart_screen.dart';
import 'screens/catalog_screen.dart';
import 'screens/checkout_screen.dart';
import 'screens/home_screen.dart';
import 'screens/login_screen.dart';
import 'screens/notifications_screen.dart';
import 'screens/orders_screen.dart';
import 'screens/product_screen.dart';
import 'screens/repair_book_screen.dart';
import 'screens/repairs_screen.dart';
import 'screens/scrap_screen.dart';
import 'screens/staff/job_detail_screen.dart';
import 'screens/staff/jobs_screen.dart';
import 'screens/staff/pickups_screen.dart';
import 'screens/staff/visits_screen.dart';
import 'state/session.dart';
import 'widgets/ui.dart';

final routerProvider = Provider<GoRouter>((ref) {
  final rootKey = GlobalKey<NavigatorState>();

  return GoRouter(
    navigatorKey: rootKey,
    initialLocation: '/',
    routes: [
      StatefulShellRoute.indexedStack(
        builder: (context, state, navigationShell) => AppShell(navigationShell: navigationShell),
        branches: [
          StatefulShellBranch(routes: [
            GoRoute(path: '/', builder: (context, state) => const HomeScreen()),
          ]),
          StatefulShellBranch(routes: [
            GoRoute(path: '/shop', builder: (context, state) => const CatalogScreen()),
          ]),
          StatefulShellBranch(routes: [
            GoRoute(path: '/repairs', builder: (context, state) => const RepairsScreen()),
          ]),
          StatefulShellBranch(routes: [
            GoRoute(path: '/account', builder: (context, state) => const AccountScreen()),
          ]),
        ],
      ),
      GoRoute(path: '/login', builder: (context, state) => const LoginScreen()),
      GoRoute(path: '/product/:slug', builder: (context, state) => ProductScreen(slug: state.pathParameters['slug']!)),
      GoRoute(path: '/cart', builder: (context, state) => const CartScreen()),
      GoRoute(path: '/checkout', builder: (context, state) => const CheckoutScreen()),
      GoRoute(path: '/orders', builder: (context, state) => const OrdersScreen()),
      GoRoute(path: '/repairs/book', builder: (context, state) => const RepairBookScreen()),
      GoRoute(path: '/buyback', builder: (context, state) => const BuybackScreen()),
      GoRoute(path: '/scrap', builder: (context, state) => const ScrapScreen()),
      GoRoute(path: '/notifications', builder: (context, state) => const NotificationsScreen()),
      GoRoute(path: '/staff', builder: (context, state) => const StaffJobsScreen()),
      GoRoute(path: '/staff/job/:code', builder: (context, state) => StaffJobScreen(code: state.pathParameters['code']!)),
      GoRoute(path: '/staff/visits', builder: (context, state) => const StaffVisitsScreen()),
      GoRoute(path: '/staff/pickups', builder: (context, state) => const StaffPickupsScreen()),
    ],
  );
});

class DeviceCareApp extends ConsumerWidget {
  const DeviceCareApp({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final router = ref.watch(routerProvider);
    final locale = ref.watch(sessionProvider).locale;

    return MaterialApp.router(
      title: 'DeviceCare',
      debugShowCheckedModeBanner: false,
      theme: AppTheme.light(),
      routerConfig: router,
      locale: Locale(locale),
      supportedLocales: const [Locale('en'), Locale('hi')],
      localizationsDelegates: const [
        GlobalMaterialLocalizations.delegate,
        GlobalWidgetsLocalizations.delegate,
        GlobalCupertinoLocalizations.delegate,
      ],
    );
  }
}

class AppShell extends ConsumerWidget {
  const AppShell({super.key, required this.navigationShell});

  final StatefulNavigationShell navigationShell;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final locale = ref.watch(sessionProvider).locale;

    return Scaffold(
      body: navigationShell,
      bottomNavigationBar: NavigationBar(
        selectedIndex: navigationShell.currentIndex,
        onDestinationSelected: (index) => navigationShell.goBranch(index, initialLocation: index == navigationShell.currentIndex),
        destinations: [
          NavigationDestination(icon: const Icon(Icons.home_outlined), selectedIcon: const Icon(Icons.home), label: tr(locale, 'home')),
          NavigationDestination(icon: const Icon(Icons.laptop_mac_outlined), selectedIcon: const Icon(Icons.laptop_mac), label: tr(locale, 'shop')),
          NavigationDestination(icon: const Icon(Icons.build_outlined), selectedIcon: const Icon(Icons.build), label: tr(locale, 'repairs')),
          NavigationDestination(icon: const Icon(Icons.person_outline), selectedIcon: const Icon(Icons.person), label: tr(locale, 'account')),
        ],
      ),
    );
  }
}
