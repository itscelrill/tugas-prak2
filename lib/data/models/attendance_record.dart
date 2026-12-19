class AttendanceLocation {
  final double? latitude;
  final double? longitude;
  final double? accuracy;
  final int? distance;
  final bool isOffice;
  final String? locationName;
  final String? address;

  const AttendanceLocation({
    this.latitude,
    this.longitude,
    this.accuracy,
    this.distance,
    this.isOffice = true,
    this.locationName,
    this.address,
  });

  factory AttendanceLocation.fromJson(Map<String, dynamic> json) {
    double? toDouble(dynamic v) => v is num ? v.toDouble() : double.tryParse(v?.toString() ?? '');
    int? toInt(dynamic v) => v is num ? v.round() : int.tryParse(v?.toString() ?? '');
    return AttendanceLocation(
      latitude: toDouble(json['latitude']),
      longitude: toDouble(json['longitude']),
      accuracy: toDouble(json['accuracy']),
      distance: toInt(json['distance']),
      isOffice: json['isOffice'] == true || json['isOffice'] == 1,
      locationName: json['locationName']?.toString(),
      address: json['address']?.toString(),
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'latitude': latitude,
      'longitude': longitude,
      'accuracy': accuracy,
      'distance': distance,
      'isOffice': isOffice,
      'locationName': locationName,
      'address': address,
    };
  }
}

class AttendanceRecord {
  final String id;
  final String userId;
  final String name;
  final String date;
  final String? checkIn;
  final String? checkOut;
  final String? overtimeCheckIn;
  final String? overtimeCheckOut;
  final String note;
  final String? checkInPhoto;
  final String? checkOutPhoto;
  final String? overtimeCheckInPhoto;
  final String? overtimeCheckOutPhoto;
  final AttendanceLocation? checkInLocation;
  final AttendanceLocation? checkOutLocation;
  final AttendanceLocation? overtimeCheckInLocation;
  final AttendanceLocation? overtimeCheckOutLocation;

  const AttendanceRecord({
    required this.id,
    required this.userId,
    required this.name,
    required this.date,
    this.checkIn,
    this.checkOut,
    this.overtimeCheckIn,
    this.overtimeCheckOut,
    this.note = '',
    this.checkInPhoto,
    this.checkOutPhoto,
    this.overtimeCheckInPhoto,
    this.overtimeCheckOutPhoto,
    this.checkInLocation,
    this.checkOutLocation,
    this.overtimeCheckInLocation,
    this.overtimeCheckOutLocation,
  });

  static AttendanceLocation? _parseLoc(dynamic raw) {
    if (raw is Map<String, dynamic>) {
      return AttendanceLocation.fromJson(raw);
    }
    if (raw is Map) {
      return AttendanceLocation.fromJson(Map<String, dynamic>.from(raw));
    }
    return null;
  }

  factory AttendanceRecord.fromJson(Map<String, dynamic> json) {
    return AttendanceRecord(
      id: (json['id'] ?? '').toString(),
      userId: (json['userId'] ?? json['user_id'] ?? '').toString(),
      name: (json['name'] ?? json['employee_name'] ?? 'Karyawan').toString(),
      date: (json['date'] ?? '').toString(),
      checkIn: json['checkIn']?.toString() ?? json['check_in']?.toString(),
      checkOut: json['checkOut']?.toString() ?? json['check_out']?.toString(),
      overtimeCheckIn: json['overtimeCheckIn']?.toString() ?? json['overtime_check_in']?.toString(),
      overtimeCheckOut: json['overtimeCheckOut']?.toString() ?? json['overtime_check_out']?.toString(),
      note: (json['note'] ?? '').toString(),
      checkInPhoto: json['checkInPhoto']?.toString(),
      checkOutPhoto: json['checkOutPhoto']?.toString(),
      overtimeCheckInPhoto: json['overtimeCheckInPhoto']?.toString(),
      overtimeCheckOutPhoto: json['overtimeCheckOutPhoto']?.toString(),
      checkInLocation: _parseLoc(json['checkInLocation']),
      checkOutLocation: _parseLoc(json['checkOutLocation']),
      overtimeCheckInLocation: _parseLoc(json['overtimeCheckInLocation']),
      overtimeCheckOutLocation: _parseLoc(json['overtimeCheckOutLocation']),
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'userId': userId,
      'name': name,
      'date': date,
      'checkIn': checkIn,
      'checkOut': checkOut,
      'overtimeCheckIn': overtimeCheckIn,
      'overtimeCheckOut': overtimeCheckOut,
      'note': note,
      'checkInPhoto': checkInPhoto,
      'checkOutPhoto': checkOutPhoto,
      'overtimeCheckInPhoto': overtimeCheckInPhoto,
      'overtimeCheckOutPhoto': overtimeCheckOutPhoto,
      'checkInLocation': checkInLocation?.toJson(),
      'checkOutLocation': checkOutLocation?.toJson(),
      'overtimeCheckInLocation': overtimeCheckInLocation?.toJson(),
      'overtimeCheckOutLocation': overtimeCheckOutLocation?.toJson(),
    };
  }

  AttendanceRecord copyWith({
    String? checkIn,
    String? checkOut,
    String? overtimeCheckIn,
    String? overtimeCheckOut,
    String? note,
    String? checkInPhoto,
    String? checkOutPhoto,
    String? overtimeCheckInPhoto,
    String? overtimeCheckOutPhoto,
    AttendanceLocation? checkInLocation,
    AttendanceLocation? checkOutLocation,
    AttendanceLocation? overtimeCheckInLocation,
    AttendanceLocation? overtimeCheckOutLocation,
  }) {
    return AttendanceRecord(
      id: id,
      userId: userId,
      name: name,
      date: date,
      checkIn: checkIn ?? this.checkIn,
      checkOut: checkOut ?? this.checkOut,
      overtimeCheckIn: overtimeCheckIn ?? this.overtimeCheckIn,
      overtimeCheckOut: overtimeCheckOut ?? this.overtimeCheckOut,
      note: note ?? this.note,
      checkInPhoto: checkInPhoto ?? this.checkInPhoto,
      checkOutPhoto: checkOutPhoto ?? this.checkOutPhoto,
      overtimeCheckInPhoto: overtimeCheckInPhoto ?? this.overtimeCheckInPhoto,
      overtimeCheckOutPhoto: overtimeCheckOutPhoto ?? this.overtimeCheckOutPhoto,
      checkInLocation: checkInLocation ?? this.checkInLocation,
      checkOutLocation: checkOutLocation ?? this.checkOutLocation,
      overtimeCheckInLocation: overtimeCheckInLocation ?? this.overtimeCheckInLocation,
      overtimeCheckOutLocation: overtimeCheckOutLocation ?? this.overtimeCheckOutLocation,
    );
  }
}
