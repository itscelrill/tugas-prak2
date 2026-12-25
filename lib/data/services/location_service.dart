import 'package:flutter/foundation.dart';
import 'package:geolocator/geolocator.dart';
import '../../core/constants/app_constants.dart';
import '../../core/utils/date_time_utils.dart';
import '../models/attendance_record.dart';

class LocationCaptureResult {
  final AttendanceLocation location;
  final bool gpsUsed;
  final String statusNote;

  const LocationCaptureResult({
    required this.location,
    required this.gpsUsed,
    required this.statusNote,
  });
}

class LocationService {
  static const Duration _cacheTtl = Duration(seconds: 90);

  LocationCaptureResult? _cachedResult;
  int? _cachedRadius;
  DateTime? _cachedAt;
  Future<LocationCaptureResult>? _inFlight;

  void prefetchLocation({required int geofenceRadiusMeters}) {
    if (_hasFreshCache(geofenceRadiusMeters) || _inFlight != null) return;
    captureCurrentLocation(geofenceRadiusMeters: geofenceRadiusMeters);
  }

  bool _hasFreshCache(int geofenceRadiusMeters) {
    final cached = _cachedResult;
    final at = _cachedAt;
    if (cached == null || at == null) return false;
    if (_cachedRadius != geofenceRadiusMeters) return false;
    return DateTime.now().difference(at) < _cacheTtl;
  }

  Future<LocationCaptureResult> captureCurrentLocation({
    required int geofenceRadiusMeters,
  }) async {
    if (_hasFreshCache(geofenceRadiusMeters)) {
      return _cachedResult!;
    }

    final pending = _inFlight;
    if (pending != null) {
      return pending;
    }

    final future = _resolveLocation(geofenceRadiusMeters);
    _inFlight = future;
    try {
      final result = await future;
      _cachedResult = result;
      _cachedRadius = geofenceRadiusMeters;
      _cachedAt = DateTime.now();
      return result;
    } finally {
      if (identical(_inFlight, future)) {
        _inFlight = null;
      }
    }
  }

  Future<LocationCaptureResult> _resolveLocation(int geofenceRadiusMeters) async {
    try {
      final serviceEnabled = await Geolocator.isLocationServiceEnabled()
          .timeout(const Duration(seconds: 1));
      if (!serviceEnabled) {
        return _fallbackOffice('Layanan GPS nonaktif; menggunakan lokasi KCP Cibinong.');
      }

      var permission = await Geolocator.checkPermission()
          .timeout(const Duration(seconds: 1));
      if (permission == LocationPermission.denied) {
        permission = await Geolocator.requestPermission()
            .timeout(const Duration(seconds: 4));
      }
      if (permission == LocationPermission.denied ||
          permission == LocationPermission.deniedForever) {
        return _fallbackOffice('Izin lokasi ditolak; menggunakan lokasi cabang terdaftar.');
      }

      if (!kIsWeb) {
        final lastKnown = await Geolocator.getLastKnownPosition();
        if (lastKnown != null) {
          final age = DateTime.now().difference(lastKnown.timestamp);
          if (age < const Duration(minutes: 3)) {
            return _buildResult(lastKnown, geofenceRadiusMeters);
          }
        }
      }

      final pos = await Geolocator.getCurrentPosition(
        locationSettings: const LocationSettings(
          accuracy: LocationAccuracy.medium,
          timeLimit: Duration(seconds: 2),
        ),
      ).timeout(const Duration(milliseconds: 2500));

      return _buildResult(pos, geofenceRadiusMeters);
    } catch (_) {
      return _fallbackOffice('GPS perangkat tidak tersedia; menggunakan lokasi KCP Cibinong.');
    }
  }

  LocationCaptureResult _buildResult(Position pos, int geofenceRadiusMeters) {
    final distance = DateTimeUtils.distanceMetersFromOffice(pos.latitude, pos.longitude);
    final inside = distance <= geofenceRadiusMeters;
    return LocationCaptureResult(
      gpsUsed: true,
      statusNote: inside
          ? 'GPS terdeteksi ($distance m — dalam radius ${geofenceRadiusMeters}m)'
          : 'GPS terdeteksi ($distance m — di luar radius ${geofenceRadiusMeters}m)',
      location: AttendanceLocation(
        latitude: pos.latitude,
        longitude: pos.longitude,
        accuracy: pos.accuracy,
        distance: distance,
        isOffice: inside,
        locationName: AppConstants.branchName,
        address: AppConstants.branchAddress,
      ),
    );
  }

  LocationCaptureResult _fallbackOffice(String reason) {
    return LocationCaptureResult(
      gpsUsed: false,
      statusNote: reason,
      location: const AttendanceLocation(
        latitude: AppConstants.officeLatitude,
        longitude: AppConstants.officeLongitude,
        accuracy: 15.0,
        distance: 0,
        isOffice: true,
        locationName: AppConstants.branchName,
        address: AppConstants.branchAddress,
      ),
    );
  }
}
