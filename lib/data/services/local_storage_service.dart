import 'package:flutter/foundation.dart';
import 'package:shared_preferences/shared_preferences.dart';

class LocalStorageService {
  static const String _keyServerUrl = 'sinergo_server_url_v1';
  static const String _keyActiveUserId = 'sinergo_active_user_id_v1';
  static const String _keyLastIdentifier = 'sinergo_last_identifier_v1';

  static String defaultApiUrl() {
    if (kIsWeb) {
      final base = Uri.base;
      if (base.host.isNotEmpty && (!base.hasPort || base.port == 80 || base.port == 443)) {
        return '${base.origin}/tugas-prak2/backend/api.php';
      }
      return 'http://localhost/tugas-prak2/backend/api.php';
    }
    if (defaultTargetPlatform == TargetPlatform.android) {
      return 'http://10.0.2.2/tugas-prak2/backend/api.php';
    }
    return 'http://127.0.0.1/tugas-prak2/backend/api.php';
  }

  Future<String> getApiUrl() async {
    final prefs = await SharedPreferences.getInstance();
    final saved = prefs.getString(_keyServerUrl)?.trim() ?? '';
    return saved.isNotEmpty ? saved : defaultApiUrl();
  }

  Future<void> setApiUrl(String url) async {
    final prefs = await SharedPreferences.getInstance();
    final cleaned = url.trim();
    if (cleaned.isEmpty) {
      await prefs.remove(_keyServerUrl);
    } else {
      await prefs.setString(_keyServerUrl, cleaned);
    }
  }

  Future<String?> getActiveUserId() async {
    final prefs = await SharedPreferences.getInstance();
    final id = prefs.getString(_keyActiveUserId);
    return (id != null && id.isNotEmpty) ? id : null;
  }

  Future<void> setActiveUserId(String? userId) async {
    final prefs = await SharedPreferences.getInstance();
    if (userId == null || userId.isEmpty) {
      await prefs.remove(_keyActiveUserId);
    } else {
      await prefs.setString(_keyActiveUserId, userId);
    }
  }

  Future<String?> getLastIdentifier() async {
    final prefs = await SharedPreferences.getInstance();
    return prefs.getString(_keyLastIdentifier);
  }

  Future<void> setLastIdentifier(String? identifier) async {
    final prefs = await SharedPreferences.getInstance();
    if (identifier == null || identifier.trim().isEmpty) {
      await prefs.remove(_keyLastIdentifier);
    } else {
      await prefs.setString(_keyLastIdentifier, identifier.trim());
    }
  }
}
