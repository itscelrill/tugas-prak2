import 'dart:convert';
import 'dart:typed_data';
import 'package:camera/camera.dart';
import 'image_compress_stub.dart' if (dart.library.js_interop) 'image_compress_web.dart';

class CameraService {
  List<CameraDescription>? _cachedCameras;

  /// Mendeteksi daftar kamera live yang tersedia pada perangkat (Android / Web / Windows / iOS)
  /// dan menyimpan cache agar pembukaan kamera berikutnya (pulang/lembur) berlangsung instan.
  Future<List<CameraDescription>> getAvailableCameras({bool forceRefresh = false}) async {
    final cached = _cachedCameras;
    if (!forceRefresh && cached != null && cached.isNotEmpty) {
      return cached;
    }
    try {
      final list = await availableCameras();
      if (list.isNotEmpty) {
        _cachedCameras = list;
      }
      return list;
    } catch (_) {
      return const [];
    }
  }

  String encodeJpegDataUrl(List<int> bytes) {
    return 'data:image/jpeg;base64,${base64Encode(bytes)}';
  }

  /// Mengompres foto besar menjadi JPEG <= 480px di browser agar upload presensi sangat cepat.
  Future<String> encodeCompactJpegDataUrl(Uint8List bytes) async {
    if (bytes.length > 90000) {
      final compacted = await compressJpegToDataUrlPlatform(bytes);
      if (compacted != null && compacted.isNotEmpty) {
        return compacted;
      }
    }
    return encodeJpegDataUrl(bytes);
  }

  static Uint8List? decodeDataUrl(String? url) {
    if (url == null || url.trim().isEmpty) return null;
    final raw = url.contains(',') ? url.split(',').last : url;
    try {
      return base64Decode(raw);
    } catch (_) {
      return null;
    }
  }
}
