import 'dart:convert';
import 'dart:typed_data';
import 'package:camera/camera.dart';
import 'package:image_picker/image_picker.dart';

class CameraService {
  final ImagePicker _picker = ImagePicker();

  /// Mendeteksi daftar kamera yang tersedia pada perangkat (Android / Web / iOS).
  /// Mengembalikan list kosong jika platform tidak mendukung atau izin ditolak.
  Future<List<CameraDescription>> getAvailableCameras() async {
    try {
      return await availableCameras();
    } catch (_) {
      return const [];
    }
  }

  /// Mengambil swafoto menggunakan aplikasi kamera bawaan perangkat (strictly Camera, bukan galeri).
  Future<String?> captureSelfieDataUrl() async {
    try {
      final file = await _picker.pickImage(
        source: ImageSource.camera,
        preferredCameraDevice: CameraDevice.front,
        maxWidth: 640,
        imageQuality: 65,
      );
      if (file == null) return null;
      final bytes = await file.readAsBytes();
      if (bytes.isEmpty) return null;
      return encodeJpegDataUrl(bytes);
    } catch (_) {
      return null;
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
