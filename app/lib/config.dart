/// Base URL of the Laravel API.
///
/// The Android emulator reaches the host machine at 10.0.2.2. For a real phone or web,
/// pass the address at build time:
///   flutter run --dart-define=API_URL=http://192.168.1.20:8000/api
const String apiBaseUrl = String.fromEnvironment(
  'API_URL',
  defaultValue: 'http://10.0.2.2:8000/api',
);
