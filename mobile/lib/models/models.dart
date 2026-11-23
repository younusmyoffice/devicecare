int _int(dynamic value) => value is int ? value : int.tryParse('${value ?? 0}') ?? 0;

String _str(dynamic value, [String fallback = '']) => value == null ? fallback : '$value';

class Product {
  Product({
    required this.id,
    required this.slug,
    required this.title,
    required this.brand,
    required this.pricePaise,
    required this.priceLabel,
    required this.mrpPaise,
    required this.mrpLabel,
    required this.inStock,
    required this.photos,
    required this.condition,
    required this.specs,
    required this.warrantyMonths,
  });

  factory Product.fromJson(Map<String, dynamic> json) {
    final price = json['price'] as Map<String, dynamic>? ?? {};
    final mrp = json['mrp'] as Map<String, dynamic>? ?? {};
    final specs = json['specs'] as Map<String, dynamic>? ?? {};
    return Product(
      id: _int(json['id']),
      slug: _str(json['slug']),
      title: _str(json['title']),
      brand: _str(json['brand']),
      pricePaise: _int(price['paise']),
      priceLabel: _str(price['formatted']),
      mrpPaise: _int(mrp['paise']),
      mrpLabel: _str(mrp['formatted']),
      inStock: json['in_stock'] == true,
      photos: (json['photos'] as List? ?? []).map((e) => '$e').toList(),
      condition: _str(json['condition_label']),
      specs: {
        'cpu': _str(specs['cpu']),
        'ram': _str(specs['ram']),
        'storage': _str(specs['storage']),
        'screen': _str(specs['screen_size']),
      },
      warrantyMonths: _int(json['warranty_months']),
    );
  }

  final int id;
  final String slug;
  final String title;
  final String brand;
  final int pricePaise;
  final String priceLabel;
  final int mrpPaise;
  final String mrpLabel;
  final bool inStock;
  final List<String> photos;
  final String condition;
  final Map<String, String> specs;
  final int warrantyMonths;

  String get photo => photos.isEmpty ? '' : photos.first;
}

class CartLine {
  CartLine({required this.id, required this.productId, required this.title, required this.qty, required this.priceLabel});

  factory CartLine.fromJson(Map<String, dynamic> json) {
    final price = json['price'] as Map<String, dynamic>? ?? {};
    return CartLine(
      id: _int(json['id']),
      productId: _int(json['product_id']),
      title: _str(json['title']),
      qty: _int(json['qty']),
      priceLabel: _str(price['formatted']),
    );
  }

  final int id;
  final int productId;
  final String title;
  final int qty;
  final String priceLabel;
}

class CartData {
  CartData({required this.lines, required this.subtotal, required this.discount, required this.total, this.coupon});

  factory CartData.fromJson(Map<String, dynamic> json) {
    final totals = json['totals'] as Map<String, dynamic>? ?? {};
    return CartData(
      lines: (json['items'] as List? ?? []).map((e) => CartLine.fromJson(e as Map<String, dynamic>)).toList(),
      subtotal: _str((totals['subtotal'] as Map?)?['formatted']),
      discount: _str((totals['discount'] as Map?)?['formatted']),
      total: _str((totals['total'] as Map?)?['formatted']),
      coupon: (json['coupon'] as Map?)?['code']?.toString(),
    );
  }

  final List<CartLine> lines;
  final String subtotal;
  final String discount;
  final String total;
  final String? coupon;

  bool get isEmpty => lines.isEmpty;
}

class OrderSummary {
  OrderSummary({
    required this.code,
    required this.status,
    required this.statusLabel,
    required this.paymentStatus,
    required this.paymentMethod,
    required this.total,
    required this.createdAt,
    required this.items,
    required this.invoiceUrl,
  });

  factory OrderSummary.fromJson(Map<String, dynamic> json) {
    final amounts = json['amounts'] as Map<String, dynamic>? ?? {};
    return OrderSummary(
      code: _str(json['code']),
      status: _str(json['status']),
      statusLabel: _str(json['status_label'], _str(json['status'])),
      paymentStatus: _str(json['payment_status']),
      paymentMethod: _str(json['payment_method']),
      total: _str((amounts['total'] as Map?)?['formatted']),
      createdAt: DateTime.tryParse(_str(json['created_at'])) ?? DateTime.now(),
      items: (json['items'] as List? ?? []).map((e) => e as Map<String, dynamic>).toList(),
      invoiceUrl: json['invoice_url']?.toString(),
    );
  }

  final String code;
  final String status;
  final String statusLabel;
  final String paymentStatus;
  final String paymentMethod;
  final String total;
  final DateTime createdAt;
  final List<Map<String, dynamic>> items;
  final String? invoiceUrl;
}

class RepairSummary {
  RepairSummary({required this.code, required this.status, required this.statusLabel, required this.device, required this.createdAt});

  factory RepairSummary.fromJson(Map<String, dynamic> json) {
    return RepairSummary(
      code: _str(json['code']),
      status: _str(json['status']),
      statusLabel: _str(json['status_label'], _str(json['status'])),
      device: _str(json['device'] ?? json['device_name'], 'Device'),
      createdAt: DateTime.tryParse(_str(json['created_at'])) ?? DateTime.now(),
    );
  }

  final String code;
  final String status;
  final String statusLabel;
  final String device;
  final DateTime createdAt;
}

class Profile {
  Profile({required this.name, required this.phone, required this.email, required this.rewardPoints, required this.type, required this.referralCode});

  factory Profile.fromJson(Map<String, dynamic> json) {
    return Profile(
      name: _str(json['name']),
      phone: _str(json['phone']),
      email: _str(json['email']),
      rewardPoints: _int(json['reward_points']),
      type: _str(json['type'], 'customer'),
      referralCode: _str(json['referral_code']),
    );
  }

  final String name;
  final String phone;
  final String email;
  final int rewardPoints;
  final String type;
  final String referralCode;

  bool get isStaff => type == 'technician' || type == 'agent' || type == 'admin' || type == 'manager';
}
