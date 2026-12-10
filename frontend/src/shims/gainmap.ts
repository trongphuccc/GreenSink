/** Shim '@monogrid/gainmap-js' – xem three-stdlib.ts. */
class Unsupported {
  constructor() {
    throw new Error('GreenSink: gainmap bị tắt (chỉ dùng Lightformer).');
  }
}
export const HDRJPGLoader = Unsupported;
export const GainMapLoader = Unsupported;
