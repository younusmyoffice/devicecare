import 'dart:async';

import 'package:flutter/foundation.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';

import '../core/api_client.dart';
import '../core/storage.dart';
import '../data/repository.dart';
import '../models/models.dart';

final storageProvider = Provider<AppStorage>((ref) => AppStorage(const FlutterSecureStorage()));

final apiProvider = Provider<ApiClient>((ref) => ApiClient());

final repositoryProvider = Provider<Repository>((ref) => Repository(ref.watch(apiProvider)));

final sessionProvider = ChangeNotifierProvider<Session>((ref) {
  final session = Session(ref.watch(apiProvider), ref.watch(storageProvider), ref.watch(repositoryProvider));
  unawaited(session.restore());
  return session;
});

/// Signed-in user, chosen language and staff-mode flag.
class Session extends ChangeNotifier {
  Session(this.api, this.storage, this.repository);

  final ApiClient api;
  final AppStorage storage;
  final Repository repository;

  String? token;
  Profile? profile;
  String locale = 'en';
  bool staffMode = false;
  bool ready = false;

  bool get signedIn => token != null;
  bool get isStaff => profile?.isStaff ?? false;
  bool get canUseStaffMode => isStaff || staffMode;

  Future<void> restore() async {
    token = await storage.token();
    locale = await storage.locale();
    staffMode = await storage.staffMode();

    if (token != null && token!.isNotEmpty) {
      api.setToken(token);
      try {
        profile = await repository.me();
      } catch (_) {
        await storage.saveToken(null);
        token = null;
        api.setToken(null);
      }
    }

    ready = true;
    notifyListeners();
  }

  Future<void> signIn(String value, Profile user) async {
    token = value;
    profile = user;
    api.setToken(value);
    await storage.saveToken(value);
    notifyListeners();
  }

  Future<void> refreshProfile() async {
    if (token == null) return;
    try {
      profile = await repository.me();
      notifyListeners();
    } catch (_) {
      // Keep the cached profile; the next request surfaces the error.
    }
  }

  Future<void> signOut() async {
    try {
      await repository.logout();
    } catch (_) {
      // Signing out locally is enough when the network is down.
    }
    token = null;
    profile = null;
    api.setToken(null);
    await storage.saveToken(null);
    notifyListeners();
  }

  Future<void> setLocale(String value) async {
    locale = value;
    await storage.saveLocale(value);
    notifyListeners();
  }

  Future<void> setStaffMode(bool enabled) async {
    staffMode = enabled;
    await storage.saveStaffMode(enabled);
    notifyListeners();
  }
}
