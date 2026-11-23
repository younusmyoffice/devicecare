class AppConfig {
  static const apiBaseUrl = String.fromEnvironment(
    'API_BASE_URL',
    defaultValue: 'http://10.0.2.2:8899/api/v1',
  );

  /// Mirrors CASHFREE_ENV on the Laravel side (set with --dart-define).
  static const cashfreeProduction = bool.fromEnvironment('CASHFREE_PRODUCTION');

  static const appName = 'DeviceCare';
  static const supportPhone = '+91 90000 00000';

  static Uri webUri(String path) {
    final base = apiBaseUrl.replaceFirst('/api/v1', '');
    return Uri.parse('$base$path');
  }
}
