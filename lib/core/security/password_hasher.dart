import 'dart:convert';
import 'dart:math';
import 'package:flutter/foundation.dart';
import 'package:pointycastle/export.dart';
import '../constants/app_constants.dart';
import 'pbkdf2_platform_stub.dart' if (dart.library.js_interop) 'pbkdf2_platform_web.dart';

class PasswordHashPair {
  final String saltBase64;
  final String hashBase64;

  const PasswordHashPair({
    required this.saltBase64,
    required this.hashBase64,
  });
}

class _Pbkdf2Input {
  final String password;
  final Uint8List saltBytes;
  final int iterations;

  const _Pbkdf2Input({
    required this.password,
    required this.saltBytes,
    required this.iterations,
  });
}

Uint8List _derivePbkdf2Bytes(_Pbkdf2Input input) {
  final derivator = PBKDF2KeyDerivator(HMac(SHA256Digest(), 64));
  derivator.init(Pbkdf2Parameters(input.saltBytes, input.iterations, 32));
  return derivator.process(Uint8List.fromList(utf8.encode(input.password)));
}

/// PBKDF2-HMAC-SHA256 (210.000 iterasi, 256-bit) yang kompatibel 100%
/// dengan WebCrypto di C:\laragon\www\project_absent-main\projeck absent\app.js.
class PasswordHasher {
  static Future<PasswordHashPair> hashNewPassword(String password) async {
    final rng = Random.secure();
    final saltBytes = Uint8List.fromList(
      List<int>.generate(16, (_) => rng.nextInt(256)),
    );
    final hashBytes = await _deriveFast(
      password: password,
      saltBytes: saltBytes,
      iterations: AppConstants.passwordHashIterations,
    );
    return PasswordHashPair(
      saltBase64: base64Encode(saltBytes),
      hashBase64: base64Encode(hashBytes),
    );
  }

  static Future<bool> verifyPassword({
    required String password,
    required String saltBase64,
    required String expectedHashBase64,
  }) async {
    if (saltBase64.isEmpty || expectedHashBase64.isEmpty) return false;
    try {
      final saltBytes = base64Decode(saltBase64.trim());
      final expectedBytes = base64Decode(expectedHashBase64.trim());
      final saltUint8 = Uint8List.fromList(saltBytes);
      final candidateBytes = await _deriveFast(
        password: password,
        saltBytes: saltUint8,
        iterations: AppConstants.passwordHashIterations,
      );
      return _constantTimeEquals(candidateBytes, expectedBytes);
    } catch (_) {
      return false;
    }
  }

  static Future<Uint8List> _deriveFast({
    required String password,
    required Uint8List saltBytes,
    required int iterations,
  }) async {
    final nativeOrWeb = await derivePbkdf2Platform(password, saltBytes, iterations);
    if (nativeOrWeb != null && nativeOrWeb.length == 32) {
      return nativeOrWeb;
    }
    return compute(
      _derivePbkdf2Bytes,
      _Pbkdf2Input(
        password: password,
        saltBytes: saltBytes,
        iterations: iterations,
      ),
    );
  }

  static bool _constantTimeEquals(List<int> a, List<int> b) {
    if (a.length != b.length) return false;
    var diff = 0;
    for (var i = 0; i < a.length; i++) {
      diff |= a[i] ^ b[i];
    }
    return diff == 0;
  }
}
