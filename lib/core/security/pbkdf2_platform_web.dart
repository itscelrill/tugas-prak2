import 'dart:convert';
import 'dart:js_interop';
import 'dart:typed_data';

@JS('crypto.subtle')
external _SubtleCrypto? get _subtleCrypto;

extension type _SubtleCrypto(JSObject _) implements JSObject {
  external JSPromise<JSObject> importKey(
    String format,
    JSUint8Array keyData,
    String algorithm,
    bool extractable,
    JSArray<JSString> keyUsages,
  );

  external JSPromise<JSArrayBuffer> deriveBits(
    _Pbkdf2Params algorithm,
    JSObject baseKey,
    int length,
  );
}

extension type _Pbkdf2Params._(JSObject _) implements JSObject {
  external factory _Pbkdf2Params({
    String name,
    String hash,
    JSUint8Array salt,
    int iterations,
  });
}

Future<Uint8List?> derivePbkdf2Platform(
  String password,
  Uint8List saltBytes,
  int iterations,
) async {
  final subtle = _subtleCrypto;
  if (subtle == null) return null;
  try {
    final passJs = Uint8List.fromList(utf8.encode(password)).toJS;
    final saltJs = saltBytes.toJS;
    final key = await subtle
        .importKey(
          'raw',
          passJs,
          'PBKDF2',
          false,
          <JSString>['deriveBits'.toJS].toJS,
        )
        .toDart;
    final params = _Pbkdf2Params(
      name: 'PBKDF2',
      hash: 'SHA-256',
      salt: saltJs,
      iterations: iterations,
    );
    final buffer = await subtle.deriveBits(params, key, 256).toDart;
    return buffer.toDart.asUint8List();
  } catch (_) {
    return null;
  }
}
