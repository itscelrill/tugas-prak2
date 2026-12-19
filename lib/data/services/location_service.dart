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
  Future<LocationCaptureResult> captureCurrentLocation({
    required int geofenceRadiusMeters,
  }) async {
    try {
      final serviceEnabled = await Geolocator.isLocationServiceEnabled();
      if (!serviceEnabled) {
        return _fallbackOffice('Layanan GPS nonaktif; menggunakan lokasi KCP Cibinong.');
      }

      var permission = await Geolocator.checkPermission();
      if (permission == LocationPermission.denied) {
        permission = await Geolocator.requestPermission();
      }
      if (permission == LocationPermission.denied ||
          permission == LocationPermission.deniedForever) {
        return _fallbackOffice('Izin lokasi ditolak; menggunakan lokasi cabang terdaftar.');
      }

      final pos = await Geolocator.getCurrentPosition(
        locationSettings: const LocationSettings(
          accuracy: LocationAccuracy.high,
          timeLimit: Duration(seconds: 7),
        ),
      );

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
    } catch (_) {
      return _fallbackOffice('GPS perangkat tidak tersedia; menggunakan lokasi KCP Cibinong.');
    }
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
