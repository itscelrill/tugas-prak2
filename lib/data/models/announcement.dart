class Announcement {
  final String id;
  final String title;
  final String letterNumber;
  final String category;
  final String? eventDate;
  final String content;
  final String fileName;
  final String filePath;
  final String fileMime;
  final int fileSize;
  final String createdBy;
  final bool isActive;
  final String? createdAt;

  const Announcement({
    required this.id,
    required this.title,
    this.letterNumber = '',
    this.category = 'Pengumuman Operasional',
    this.eventDate,
    this.content = '',
    this.fileName = '',
    this.filePath = '',
    this.fileMime = '',
    this.fileSize = 0,
    this.createdBy = 'Administrator Cabang',
    this.isActive = true,
    this.createdAt,
  });

  factory Announcement.fromJson(Map<String, dynamic> json) {
    final activeRaw = json['isActive'] ?? json['is_active'];
    final active = activeRaw is bool ? activeRaw : (activeRaw is num ? activeRaw != 0 : true);
    final sizeRaw = json['fileSize'] ?? json['file_size'] ?? 0;
    return Announcement(
      id: (json['id'] ?? '').toString(),
      title: (json['title'] ?? '').toString(),
      letterNumber: (json['letterNumber'] ?? json['letter_number'] ?? '').toString(),
      category: (json['category'] ?? 'Pengumuman Operasional').toString(),
      eventDate: json['eventDate']?.toString() ?? json['event_date']?.toString(),
      content: (json['content'] ?? '').toString(),
      fileName: (json['fileName'] ?? json['file_name'] ?? '').toString(),
      filePath: (json['filePath'] ?? json['file_path'] ?? '').toString(),
      fileMime: (json['fileMime'] ?? json['file_mime'] ?? '').toString(),
      fileSize: sizeRaw is num ? sizeRaw.toInt() : (int.tryParse(sizeRaw.toString()) ?? 0),
      createdBy: (json['createdBy'] ?? json['created_by'] ?? 'Administrator Cabang').toString(),
      isActive: active,
      createdAt: json['createdAt']?.toString() ?? json['created_at']?.toString(),
    );
  }
}
