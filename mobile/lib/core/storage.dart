import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:shared_preferences/shared_preferences.dart';

class AppStorage {
  AppStorage(this._secure);

  final FlutterSecureStorage _secure;
  static const _tokenKey = 'sanctum_token';
  static const _localeKey = 'locale';
  static const _staffKey = 'staff_mode';

  Future<String?> token() => _secure.read(key: _tokenKey);

  Future<void> saveToken(String? token) async {
    if (token == null || token.isEmpty) {
      await _secure.delete(key: _tokenKey);
    } else {
      await _secure.write(key: _tokenKey, value: token);
    }
  }

  Future<String> locale() async {
    final prefs = await SharedPreferences.getInstance();
    return prefs.getString(_localeKey) ?? 'en';
  }

  Future<void> saveLocale(String locale) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_localeKey, locale);
  }

  Future<bool> staffMode() async {
    final prefs = await SharedPreferences.getInstance();
    return prefs.getBool(_staffKey) ?? false;
  }

  Future<void> saveStaffMode(bool enabled) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setBool(_staffKey, enabled);
  }
}
