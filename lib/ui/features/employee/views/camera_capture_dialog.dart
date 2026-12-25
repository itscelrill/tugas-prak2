import 'dart:typed_data';
import 'package:camera/camera.dart';
import 'package:flutter/material.dart';
import '../../../../core/constants/app_constants.dart';
import '../../../../data/services/camera_service.dart';

class CameraCaptureDialog extends StatefulWidget {
  const CameraCaptureDialog({
    super.key,
    required this.cameraService,
    required this.actionLabel,
    this.autoSubmitOnConfirm = true,
  });

  final CameraService cameraService;
  final String actionLabel;
  final bool autoSubmitOnConfirm;

  static Future<String?> show(
    BuildContext context, {
    required CameraService cameraService,
    required String actionLabel,
    bool autoSubmitOnConfirm = true,
  }) {
    return showGeneralDialog<String>(
      context: context,
      barrierDismissible: false,
      barrierLabel: 'Mode Kamera Live Absensi',
      barrierColor: Colors.black.withValues(alpha: 0.58),
      transitionDuration: const Duration(milliseconds: 240),
      pageBuilder: (_, _, _) => CameraCaptureDialog(
        cameraService: cameraService,
        actionLabel: actionLabel,
        autoSubmitOnConfirm: autoSubmitOnConfirm,
      ),
      transitionBuilder: (_, animation, _, child) {
        final curved = CurvedAnimation(parent: animation, curve: Curves.easeOutBack);
        return FadeTransition(
          opacity: animation,
          child: ScaleTransition(
            scale: Tween<double>(begin: 0.92, end: 1.0).animate(curved),
            child: child,
          ),
        );
      },
    );
  }

  @override
  State<CameraCaptureDialog> createState() => _CameraCaptureDialogState();
}

class _CameraCaptureDialogState extends State<CameraCaptureDialog> {
  List<CameraDescription> _cameras = const [];
  int _selectedCameraIndex = 0;
  CameraController? _controller;
  bool _isInitializing = true;
  bool _isTakingPhoto = false;
  String? _cameraError;
  String? _capturedDataUrl;
  Uint8List? _capturedBytes;

  @override
  void initState() {
    super.initState();
    _initLiveCamera();
  }

  @override
  void dispose() {
    _controller?.dispose();
    super.dispose();
  }

  Future<void> _initLiveCamera({int? forceIndex}) async {
    setState(() {
      _isInitializing = true;
      _cameraError = null;
    });

    final oldController = _controller;
    _controller = null;
    await oldController?.dispose();

    final cameras = _cameras.isEmpty
        ? await widget.cameraService.getAvailableCameras()
        : _cameras;

    if (!mounted) return;
    _cameras = cameras;

    if (cameras.isEmpty) {
      setState(() {
        _isInitializing = false;
        _cameraError =
            'Kamera live tidak terdeteksi pada perangkat ini. Pengambilan foto dari album/galeri dinonaktifkan — pastikan kamera aktif lalu coba lagi.';
      });
      return;
    }

    var idx = forceIndex ?? _selectedCameraIndex;
    if (forceIndex == null) {
      final frontIdx = cameras.indexWhere(
        (c) => c.lensDirection == CameraLensDirection.front,
      );
      if (frontIdx != -1) idx = frontIdx;
    }
    if (idx < 0 || idx >= cameras.length) idx = 0;
    _selectedCameraIndex = idx;

    final ctrl = CameraController(
      cameras[idx],
      ResolutionPreset.low,
      enableAudio: false,
      imageFormatGroup: ImageFormatGroup.jpeg,
    );

    try {
      await ctrl.initialize();
      if (!mounted) {
        await ctrl.dispose();
        return;
      }
      setState(() {
        _controller = ctrl;
        _isInitializing = false;
      });
    } catch (e) {
      await ctrl.dispose();
      if (!mounted) return;
      setState(() {
        _isInitializing = false;
        _cameraError =
            'Izin kamera live ditolak atau gagal dibuka ($e). Aktifkan izin kamera pada perangkat/browser (ambil dari album dinonaktifkan).';
      });
    }
  }

  Future<void> _captureFromLivePreview() async {
    final ctrl = _controller;
    if (ctrl == null || !ctrl.value.isInitialized || _isTakingPhoto) return;
    setState(() => _isTakingPhoto = true);
    try {
      final xfile = await ctrl.takePicture();
      final bytes = await xfile.readAsBytes();
      if (!mounted) return;
      if (bytes.isEmpty) {
        setState(() => _cameraError = 'Hasil foto kosong. Silakan coba ulang.');
        return;
      }
      final dataUrl = await widget.cameraService.encodeCompactJpegDataUrl(bytes);
      if (!mounted) return;
      setState(() {
        _capturedBytes = bytes;
        _capturedDataUrl = dataUrl;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() => _cameraError = 'Gagal mengambil foto live dari kamera: $e');
    } finally {
      if (mounted) setState(() => _isTakingPhoto = false);
    }
  }

  void _retake() {
    setState(() {
      _capturedDataUrl = null;
      _capturedBytes = null;
      _cameraError = null;
    });
    if (_controller == null) {
      _initLiveCamera(forceIndex: _selectedCameraIndex);
    }
  }

  @override
  Widget build(BuildContext context) {
    final ctrl = _controller;
    final hasPreview = ctrl != null && ctrl.value.isInitialized;
    final hasCaptured = _capturedDataUrl != null && _capturedBytes != null;

    return Dialog(
      insetPadding: const EdgeInsets.symmetric(horizontal: 18, vertical: 24),
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
      child: ConstrainedBox(
        constraints: const BoxConstraints(maxWidth: 460),
        child: Padding(
          padding: const EdgeInsets.all(18),
          child: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Row(
                  children: [
                    Container(
                      padding: const EdgeInsets.all(8),
                      decoration: BoxDecoration(
                        color: AppConstants.navyPrimary,
                        borderRadius: BorderRadius.circular(10),
                      ),
                      child: const Icon(
                        Icons.videocam_rounded,
                        color: AppConstants.goldBright,
                        size: 20,
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Text(
                            'Mode Kamera Live Absensi',
                            style: TextStyle(
                              fontSize: 16,
                              fontWeight: FontWeight.w800,
                              color: AppConstants.navyPrimary,
                            ),
                          ),
                          Text(
                            'Wajib foto live untuk ${widget.actionLabel} (tanpa galeri)',
                            style: const TextStyle(
                              fontSize: 12,
                              color: AppConstants.textMuted,
                            ),
                          ),
                        ],
                      ),
                    ),
                    IconButton(
                      tooltip: 'Tutup',
                      onPressed: () => Navigator.of(context).pop(null),
                      icon: const Icon(Icons.close_rounded),
                    ),
                  ],
                ),
                const SizedBox(height: 14),
                ClipRRect(
                  borderRadius: BorderRadius.circular(16),
                  child: Container(
                    height: 300,
                    color: AppConstants.navyDeep,
                    child: Stack(
                      fit: StackFit.expand,
                      children: [
                        if (hasCaptured)
                          Image.memory(_capturedBytes!, fit: BoxFit.cover)
                        else if (_isInitializing)
                          const Center(
                            child: Column(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                CircularProgressIndicator(
                                  color: AppConstants.goldBright,
                                ),
                                SizedBox(height: 10),
                                Text(
                                  'Mengaktifkan kamera live...',
                                  style: TextStyle(color: Colors.white70, fontSize: 12),
                                ),
                              ],
                            ),
                          )
                        else if (hasPreview)
                          Center(child: CameraPreview(ctrl))
                        else
                          Center(
                            child: Padding(
                              padding: const EdgeInsets.all(20),
                              child: Column(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  const Icon(
                                    Icons.videocam_off_outlined,
                                    size: 46,
                                    color: AppConstants.goldBright,
                                  ),
                                  const SizedBox(height: 10),
                                  Text(
                                    _cameraError ??
                                        'Kamera live belum aktif. Berikan izin akses kamera untuk melanjutkan.',
                                    textAlign: TextAlign.center,
                                    style: const TextStyle(
                                      color: Colors.white70,
                                      fontSize: 12,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ),
                        if (!hasCaptured && hasPreview) ...[
                          IgnorePointer(
                            child: Center(
                              child: Container(
                                width: 170,
                                height: 215,
                                decoration: BoxDecoration(
                                  borderRadius: BorderRadius.circular(110),
                                  border: Border.all(
                                    color: AppConstants.goldBright.withValues(alpha: 0.8),
                                    width: 2,
                                  ),
                                ),
                              ),
                            ),
                          ),
                          Positioned(
                            top: 10,
                            left: 10,
                            child: Container(
                              padding: const EdgeInsets.symmetric(
                                horizontal: 10,
                                vertical: 4,
                              ),
                              decoration: BoxDecoration(
                                color: Colors.black54,
                                borderRadius: BorderRadius.circular(999),
                              ),
                              child: const Row(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  Icon(
                                    Icons.fiber_manual_record,
                                    size: 10,
                                    color: Color(0xFF22C55E),
                                  ),
                                  SizedBox(width: 5),
                                  Text(
                                    'Kamera Live Aktif',
                                    style: TextStyle(
                                      color: Colors.white,
                                      fontSize: 11,
                                      fontWeight: FontWeight.w700,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ),
                          if (_cameras.length > 1)
                            Positioned(
                              top: 8,
                              right: 8,
                              child: IconButton.filled(
                                style: IconButton.styleFrom(
                                  backgroundColor: Colors.black54,
                                  foregroundColor: Colors.white,
                                ),
                                tooltip: 'Ganti Kamera Depan/Belakang',
                                onPressed: () {
                                  final next =
                                      (_selectedCameraIndex + 1) % _cameras.length;
                                  _initLiveCamera(forceIndex: next);
                                },
                                icon: const Icon(Icons.cameraswitch_rounded, size: 19),
                              ),
                            ),
                        ],
                        if (hasCaptured)
                          Positioned(
                            top: 10,
                            left: 10,
                            child: Container(
                              padding: const EdgeInsets.symmetric(
                                horizontal: 10,
                                vertical: 4,
                              ),
                              decoration: BoxDecoration(
                                color: AppConstants.successFg,
                                borderRadius: BorderRadius.circular(999),
                              ),
                              child: const Text(
                                'Foto Live Siap',
                                style: TextStyle(
                                  color: Colors.white,
                                  fontSize: 11,
                                  fontWeight: FontWeight.w700,
                                ),
                              ),
                            ),
                          ),
                      ],
                    ),
                  ),
                ),
                if (_cameraError != null && hasPreview && !hasCaptured) ...[
                  const SizedBox(height: 8),
                  Text(
                    _cameraError!,
                    style: const TextStyle(color: AppConstants.dangerFg, fontSize: 12),
                  ),
                ],
                const SizedBox(height: 14),
                if (hasCaptured) ...[
                  Row(
                    children: [
                      Expanded(
                        child: OutlinedButton.icon(
                          onPressed: _retake,
                          icon: const Icon(Icons.refresh_rounded),
                          label: const Text('Ambil Ulang'),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: ElevatedButton.icon(
                          style: ElevatedButton.styleFrom(
                            backgroundColor: AppConstants.successFg,
                          ),
                          onPressed: () =>
                              Navigator.of(context).pop(_capturedDataUrl),
                          icon: const Icon(Icons.check_rounded),
                          label: Text(
                            widget.autoSubmitOnConfirm
                                ? 'Kirim ${widget.actionLabel}'
                                : 'Gunakan Foto',
                          ),
                        ),
                      ),
                    ],
                  ),
                ] else ...[
                  if (hasPreview)
                    ElevatedButton.icon(
                      style: ElevatedButton.styleFrom(
                        backgroundColor: AppConstants.goldBright,
                        foregroundColor: AppConstants.navyDeep,
                      ),
                      onPressed: _isTakingPhoto ? null : _captureFromLivePreview,
                      icon: const Icon(Icons.camera_rounded),
                      label: Text(
                        _isTakingPhoto
                            ? 'Mengambil Foto Live...'
                            : 'Ambil Foto Live Sekarang',
                      ),
                    )
                  else
                    OutlinedButton.icon(
                      onPressed: _isInitializing ? null : () => _initLiveCamera(),
                      icon: const Icon(Icons.refresh_rounded),
                      label: const Text('Coba Aktifkan Kamera Live'),
                    ),
                  const SizedBox(height: 6),
                  TextButton(
                    onPressed: () => Navigator.of(context).pop(null),
                    child: const Text('Batal'),
                  ),
                ],
              ],
            ),
          ),
        ),
      ),
    );
  }
}
