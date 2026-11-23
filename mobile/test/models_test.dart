import 'package:devicecare_mobile/l10n/strings.dart';
import 'package:devicecare_mobile/models/models.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  group('Product.fromJson', () {
    test('reads nested money and specs', () {
      final product = Product.fromJson({
        'id': 7,
        'slug': 'thinkpad-t480',
        'title': 'Lenovo ThinkPad T480',
        'brand': 'Lenovo',
        'condition_label': 'Refurbished',
        'price': {'paise': 2499900, 'formatted': '₹24,999.00'},
        'mrp': {'paise': 4999900, 'formatted': '₹49,999.00'},
        'in_stock': true,
        'photos': ['/storage/products/t480.webp'],
        'specs': {'cpu': 'i5-8350U', 'ram': '16 GB', 'storage': '512 GB SSD', 'screen_size': '14"'},
        'warranty_months': 6,
      });

      expect(product.id, 7);
      expect(product.priceLabel, '₹24,999.00');
      expect(product.specs['ram'], '16 GB');
      expect(product.photo, '/storage/products/t480.webp');
      expect(product.inStock, isTrue);
    });
  });

  group('CartData.fromJson', () {
    test('parses lines, totals and coupon', () {
      final cart = CartData.fromJson({
        'items': [
          {'id': 1, 'product_id': 7, 'title': 'T480', 'qty': 2, 'price': {'paise': 100, 'formatted': '₹1.00'}},
        ],
        'coupon': {'code': 'WELCOME10'},
        'totals': {
          'subtotal': {'formatted': '₹200.00'},
          'discount': {'formatted': '₹20.00'},
          'total': {'formatted': '₹180.00'},
        },
      });

      expect(cart.lines, hasLength(1));
      expect(cart.lines.first.qty, 2);
      expect(cart.coupon, 'WELCOME10');
      expect(cart.total, '₹180.00');
      expect(cart.isEmpty, isFalse);
    });

    test('empty payload is treated as an empty cart', () {
      expect(CartData.fromJson({}).isEmpty, isTrue);
    });
  });

  test('OrderSummary falls back to the raw status label', () {
    final order = OrderSummary.fromJson({
      'code': 'ORD-1001',
      'status': 'placed',
      'payment_status': 'pending',
      'payment_method': 'cod',
      'amounts': {'total': {'formatted': '₹1,000.00'}},
      'created_at': '2026-11-20T10:00:00+00:00',
    });

    expect(order.statusLabel, 'placed');
    expect(order.total, '₹1,000.00');
    expect(order.invoiceUrl, isNull);
  });

  test('Profile recognises staff types', () {
    final staff = Profile.fromJson({'name': 'Ravi', 'phone': '9000000002', 'type': 'technician'});
    final customer = Profile.fromJson({'name': 'Demo', 'phone': '9000000004', 'type': 'customer'});

    expect(staff.isStaff, isTrue);
    expect(customer.isStaff, isFalse);
  });

  test('English and Hindi string maps stay in sync', () {
    final english = appStrings['en']!;
    final hindi = appStrings['hi']!;

    expect(hindi.keys.toSet(), english.keys.toSet());
    for (final entry in english.entries) {
      expect(hindi[entry.key], isNotEmpty, reason: 'Missing Hindi value for ${entry.key}');
    }
  });
}
