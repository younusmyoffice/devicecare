import 'package:dio/dio.dart';

import '../core/api_client.dart';
import '../models/models.dart';

/// Every call the app makes to `/api/v1`, in one place.
class Repository {
  Repository(this.api);

  final ApiClient api;

  Future<Map<String, dynamic>?> sendOtp(String phone) async {
    final body = await api.post('/auth/otp', data: {'phone': phone});
    return body['debug_code'] == null ? null : {'code': body['debug_code']};
  }

  Future<(String, Profile)> verify(String phone, String code, {String? name}) async {
    final body = await api.post('/auth/verify', data: {
      'phone': phone,
      'code': code,
      if (name != null && name.isNotEmpty) 'name': name,
    });

    return ('${body['token']}', Profile.fromJson(body['user'] as Map<String, dynamic>));
  }

  Future<void> logout() => api.post('/auth/logout');

  Future<Profile> me() async => Profile.fromJson(await api.get('/me'));

  Future<Map<String, dynamic>> summary() => api.get('/me/summary');

  Future<Map<String, dynamic>> rewards() => api.get('/me/rewards');

  Future<void> updateProfile(Map<String, dynamic> data) => api.patch('/me', data: data);

  Future<List<Map<String, dynamic>>> addresses() async {
    final body = await api.get('/me/addresses');
    return _list(body);
  }

  Future<void> addAddress(Map<String, dynamic> data) => api.post('/me/addresses', data: data);

  Future<void> deleteAddress(int id) => api.delete('/me/addresses/$id');

  Future<List<Product>> products({String? q, String? brand, String sort = 'newest', int page = 1}) async {
    final body = await api.get('/products', query: {
      'page': page,
      if (q != null && q.isNotEmpty) 'q': q,
      if (brand != null && brand.isNotEmpty) 'brand': brand,
      'sort': sort,
    });

    return _list(body).map(Product.fromJson).toList();
  }

  Future<Product> product(String slug) async => Product.fromJson(await api.get('/products/$slug'));

  Future<List<Map<String, dynamic>>> categories() async => _list(await api.get('/catalog/categories'));

  Future<List<Map<String, dynamic>>> brands({int? categoryId}) async =>
      _list(await api.get('/catalog/brands', query: {if (categoryId != null) 'category_id': categoryId}));

  Future<List<Map<String, dynamic>>> models({int? categoryId, int? brandId, String? q}) async =>
      _list(await api.get('/catalog/models', query: {
        if (categoryId != null) 'category_id': categoryId,
        if (brandId != null) 'brand_id': brandId,
        if (q != null && q.isNotEmpty) 'q': q,
      }));

  Future<List<Map<String, dynamic>>> cities() async => _list(await api.get('/catalog/cities'));

  Future<Map<String, dynamic>> repairPrices(int modelId, {int? cityId}) async =>
      api.get('/repair/prices', query: {
        'device_model_id': modelId,
        if (cityId != null) 'city_id': cityId,
      });

  Future<Map<String, dynamic>> scrapRates({int? cityId}) async =>
      api.get('/scrap/rates', query: {if (cityId != null) 'city_id': cityId});

  Future<CartData> cart() async => CartData.fromJson(await api.get('/cart'));

  Future<CartData> addToCart(int productId, {int qty = 1}) async =>
      CartData.fromJson(await api.post('/cart/items', data: {'product_id': productId, 'qty': qty}));

  Future<CartData> updateCartItem(int itemId, int qty) async =>
      CartData.fromJson(await api.patch('/cart/items/$itemId', data: {'qty': qty}));

  Future<CartData> removeCartItem(int itemId) async =>
      CartData.fromJson(await api.delete('/cart/items/$itemId'));

  Future<CartData> applyCoupon(String code) async =>
      CartData.fromJson(await api.post('/cart/coupon', data: {'code': code}));

  Future<CartData> removeCoupon() async => CartData.fromJson(await api.delete('/cart/coupon'));

  Future<List<OrderSummary>> orders() async =>
      _list(await api.get('/orders')).map(OrderSummary.fromJson).toList();

  Future<Map<String, dynamic>> order(String code) async => api.get('/orders/$code');

  Future<Map<String, dynamic>> placeOrder(Map<String, dynamic> payload) async =>
      api.post('/orders', data: payload);

  Future<Map<String, dynamic>> initPayment(String orderCode, String gateway) async =>
      api.post('/orders/$orderCode/payments', data: {'gateway': gateway});

  Future<Map<String, dynamic>> verifyPayment(
    String orderCode,
    String gateway,
    String paymentId, {
    String? signature,
  }) async =>
      api.post('/orders/$orderCode/payments/verify', data: {
        'gateway': gateway,
        'gateway_payment_id': paymentId,
        if (signature != null) 'signature': signature,
      });

  Future<List<RepairSummary>> repairs() async =>
      _list(await api.get('/repair/bookings')).map(RepairSummary.fromJson).toList();

  Future<Map<String, dynamic>> repair(String code) async => api.get('/repair/bookings/$code');

  Future<Map<String, dynamic>> bookRepair(Map<String, dynamic> payload) async =>
      api.post('/repair/bookings', data: payload);

  Future<List<Map<String, dynamic>>> buybackModels() async => _list(await api.get('/buyback/models'));

  Future<Map<String, dynamic>> buybackQuote(int modelId, Map<String, int> answers) async =>
      api.post('/buyback/quote', data: {'device_model_id': modelId, 'answers': answers});

  Future<Map<String, dynamic>> requestBuyback(Map<String, dynamic> payload) async =>
      api.post('/buyback/requests', data: payload);

  Future<List<Map<String, dynamic>>> buybacks() async => _list(await api.get('/me/buybacks'));

  Future<Map<String, dynamic>> requestScrapPickup(Map<String, dynamic> payload) async =>
      api.post('/scrap/pickups', data: payload);

  Future<List<Map<String, dynamic>>> pickups() async => _list(await api.get('/me/pickups'));

  Future<List<Map<String, dynamic>>> notifications() async => _list(await api.get('/me/notifications'));

  Future<List<Map<String, dynamic>>> amcContracts() async => _list(await api.get('/me/amc'));

  Future<void> registerDevice(String token, {String platform = 'android'}) =>
      api.post('/me/devices', data: {'token': token, 'platform': platform});

  Future<void> review(String productSlug, int rating, String? comment) => api.post('/reviews', data: {
        'product_slug': productSlug,
        'rating': rating,
        if (comment != null && comment.isNotEmpty) 'comment': comment,
      });

  // Staff mode -------------------------------------------------------------

  Future<Map<String, dynamic>> staffJobs({String scope = 'active'}) =>
      api.get('/staff/jobs', query: {'scope': scope});

  Future<Map<String, dynamic>> staffJob(String code) async => api.get('/staff/jobs/$code');

  Future<Map<String, dynamic>> staffUpdateStatus(String code, String status, {String? note, String? diagnosis}) =>
      api.patch('/staff/jobs/$code/status', data: {
        'status': status,
        if (note != null && note.isNotEmpty) 'note': note,
        if (diagnosis != null && diagnosis.isNotEmpty) 'diagnosis': diagnosis,
      });

  Future<Map<String, dynamic>> staffUploadPhotos(String code, List<String> paths) async {
    final form = FormData();
    for (final path in paths) {
      form.files.add(MapEntry('photos[]', await MultipartFile.fromFile(path)));
    }

    return api.post('/staff/jobs/$code/photos', data: form);
  }

  Future<Map<String, dynamic>> staffVisits({bool open = true}) =>
      api.get('/staff/visits', query: {'open': open ? 1 : 0});

  Future<Map<String, dynamic>> staffCheckIn(int visitId) => api.post('/staff/visits/$visitId/check-in');

  Future<Map<String, dynamic>> staffCompleteVisit(int visitId, String otp, Map<String, dynamic> extra) =>
      api.post('/staff/visits/$visitId/complete', data: {'otp': otp, ...extra});

  Future<Map<String, dynamic>> staffPickups({bool open = true}) =>
      api.get('/staff/pickups', query: {'open': open ? 1 : 0});

  Future<Map<String, dynamic>> staffWeigh(String code, List<Map<String, dynamic>> items) =>
      api.post('/staff/pickups/$code/weigh', data: {'items': items});

  Future<Map<String, dynamic>> staffPayPickup(String code, Map<String, dynamic> payload) =>
      api.post('/staff/pickups/$code/pay', data: payload);

  static List<Map<String, dynamic>> _list(Map<String, dynamic> body) {
    final data = body['data'];
    if (data is List) return data.whereType<Map<String, dynamic>>().toList();
    if (body['items'] is List) return (body['items'] as List).whereType<Map<String, dynamic>>().toList();
    return [];
  }
}
