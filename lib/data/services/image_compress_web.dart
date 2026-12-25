import 'dart:js_interop';
import 'dart:math' as math;
import 'dart:typed_data';

@JS('Blob')
extension type _JsBlob._(JSObject _) implements JSObject {
  external factory _JsBlob(JSArray<JSUint8Array> parts, _BlobPropertyBag options);
}

extension type _BlobPropertyBag._(JSObject _) implements JSObject {
  external factory _BlobPropertyBag({String type});
}

@JS('createImageBitmap')
external JSPromise<_JsImageBitmap> _createImageBitmap(_JsBlob blob);

extension type _JsImageBitmap(JSObject _) implements JSObject {
  external int get width;
  external int get height;
  external void close();
}

@JS('document')
external _JsDocument get _document;

extension type _JsDocument(JSObject _) implements JSObject {
  external _JsCanvas createElement(String tagName);
}

extension type _JsCanvas(JSObject _) implements JSObject {
  external set width(int value);
  external set height(int value);
  external _JsCanvasContext2d? getContext(String contextId);
  external String toDataURL(String type, double quality);
}

extension type _JsCanvasContext2d(JSObject _) implements JSObject {
  external void drawImage(_JsImageBitmap image, num dx, num dy, num dw, num dh);
}

Future<String?> compressJpegToDataUrlPlatform(
  Uint8List bytes, {
  int maxDimension = 480,
  double quality = 0.68,
}) async {
  try {
    final blob = _JsBlob(
      <JSUint8Array>[bytes.toJS].toJS,
      _BlobPropertyBag(type: 'image/jpeg'),
    );
    final bitmap = await _createImageBitmap(blob).toDart;
    try {
      final srcW = bitmap.width;
      final srcH = bitmap.height;
      if (srcW <= 0 || srcH <= 0) return null;

      final largest = math.max(srcW, srcH);
      final scale = largest > maxDimension ? maxDimension / largest : 1.0;
      final targetW = math.max(1, (srcW * scale).round());
      final targetH = math.max(1, (srcH * scale).round());

      final canvas = _document.createElement('canvas');
      canvas.width = targetW;
      canvas.height = targetH;
      final ctx = canvas.getContext('2d');
      if (ctx == null) return null;

      ctx.drawImage(bitmap, 0, 0, targetW, targetH);
      final dataUrl = canvas.toDataURL('image/jpeg', quality);
      return dataUrl.startsWith('data:image/') ? dataUrl : null;
    } finally {
      bitmap.close();
    }
  } catch (_) {
    return null;
  }
}
