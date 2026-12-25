import 'dart:convert';
import 'dart:typed_data';
import 'package:camera/camera.dart';

class CameraService {
  /// Mendeteksi daftar kamera live yang tersedia pada perangkat (Android / Web / Windows / iOS).
  /// Mengembalikan list kosong jika platform tidak mendukung, kamera tidak ada, atau izin ditolak.
  Future<List<CameraDescription>> getAvailableCameras() async {
    try {
      return await availableCameras();
    } catch (_) {
      return const [];
    }
  }

  String encodeJpegDataUrl(List<int> bytes) {
    return 'data:image/jpeg;base64,${base64Encode(bytes)}';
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
