class UserAccount {
  final String id;
  final String username;
  final String fullName;
  final String? nip;
  final String email;
  final String phone;
  final String? avatar;
  final String? gender;
  final String? domicile;
  final String? birthDate;
  final String? specialization;
  final String? endOfTenure;
  final String? institution;
  final bool isPhoneVerified;
  final bool isEmailVerified;
  final String role;
  final String passwordSalt;
  final String passwordHash;

  const UserAccount({
    required this.id,
    required this.username,
    required this.fullName,
    this.nip,
    required this.email,
    required this.phone,
    this.avatar,
    this.gender,
    this.domicile,
    this.birthDate,
    this.specialization,
    this.endOfTenure,
    this.institution,
    this.isPhoneVerified = false,
    this.isEmailVerified = true,
    this.role = 'karyawan',
    this.passwordSalt = '',
    this.passwordHash = '',
  });

  bool get isAdminOrSupervisor {
    final r = role.toLowerCase().trim();
    if (r == 'kepala_cabang' || r == 'admin' || r == 'atasan' || r == 'supervisor') {
      return true;
    }
    final spec = (specialization ?? '').toLowerCase();
    return spec.contains('branch manager') ||
        spec.contains('kepala cabang') ||
        spec.contains('kcp') ||
        spec.contains('administrator') ||
        spec.contains('pimpinan');
  }

  String get initials {
    final parts = fullName.trim().split(RegExp(r'\s+'));
    if (parts.isEmpty || parts.first.isEmpty) return 'SG';
    if (parts.length == 1) {
      return parts.first.substring(0, parts.first.length >= 2 ? 2 : 1).toUpperCase();
    }
    return '${parts.first[0]}${parts[1][0]}'.toUpperCase();
  }

  factory UserAccount.fromJson(Map<String, dynamic> json) {
    bool asBool(dynamic val, {bool fallback = false}) {
      if (val is bool) return val;
      if (val is num) return val != 0;
      if (val is String) return val == '1' || val.toLowerCase() == 'true';
      return fallback;
    }

    return UserAccount(
      id: (json['id'] ?? '').toString(),
      username: (json['username'] ?? '').toString(),
      fullName: (json['full_name'] ?? json['name'] ?? 'Karyawan').toString(),
      nip: json['nip']?.toString(),
      email: (json['email'] ?? '').toString(),
      phone: (json['phone'] ?? '').toString(),
      avatar: json['avatar']?.toString(),
      gender: json['gender']?.toString(),
      domicile: json['domicile']?.toString(),
      birthDate: json['birth_date']?.toString(),
      specialization: json['specialization']?.toString(),
      endOfTenure: json['end_of_tenure']?.toString(),
      institution: json['institution']?.toString(),
      isPhoneVerified: asBool(json['is_phone_verified']),
      isEmailVerified: asBool(json['is_email_verified'], fallback: true),
      role: (json['role'] ?? 'karyawan').toString(),
      passwordSalt: (json['password_salt'] ?? '').toString(),
      passwordHash: (json['password_hash'] ?? '').toString(),
    );
  }

  Map<String, dynamic> toJson({bool passwordUpdated = false}) {
    return {
      'id': id,
      'username': username,
      'full_name': fullName,
      'nip': nip,
      'email': email,
      'phone': phone,
      'avatar': avatar,
      'gender': gender,
      'domicile': domicile,
      'birth_date': birthDate,
      'specialization': specialization,
      'end_of_tenure': endOfTenure,
      'institution': institution,
      'is_phone_verified': isPhoneVerified ? 1 : 0,
      'is_email_verified': isEmailVerified ? 1 : 0,
      'role': role,
      'password_salt': passwordSalt,
      'password_hash': passwordHash,
      if (passwordUpdated) 'password_updated': true,
    };
  }

  UserAccount copyWith({
    String? fullName,
    String? nip,
    String? email,
    String? phone,
    String? avatar,
    String? gender,
    String? domicile,
    String? birthDate,
    String? specialization,
    String? endOfTenure,
    String? institution,
    String? role,
    String? passwordSalt,
    String? passwordHash,
  }) {
    return UserAccount(
      id: id,
      username: username,
      fullName: fullName ?? this.fullName,
      nip: nip ?? this.nip,
      email: email ?? this.email,
      phone: phone ?? this.phone,
      avatar: avatar ?? this.avatar,
      gender: gender ?? this.gender,
      domicile: domicile ?? this.domicile,
      birthDate: birthDate ?? this.birthDate,
      specialization: specialization ?? this.specialization,
      endOfTenure: endOfTenure ?? this.endOfTenure,
      institution: institution ?? this.institution,
      isPhoneVerified: isPhoneVerified,
      isEmailVerified: isEmailVerified,
      role: role ?? this.role,
      passwordSalt: passwordSalt ?? this.passwordSalt,
      passwordHash: passwordHash ?? this.passwordHash,
    );
  }
}
