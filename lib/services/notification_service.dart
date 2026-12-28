import 'package:flutter_local_notifications/flutter_local_notifications.dart';

class LocalNotificationService {
  final FlutterLocalNotificationsPlugin _plugin = FlutterLocalNotificationsPlugin();
  bool _initialized = false;

  Future<void> init() async {
    if (_initialized) return;
    try {
      const androidSettings = AndroidInitializationSettings('@mipmap/ic_launcher');
      const settings = InitializationSettings(android: androidSettings);
      await _plugin.initialize(settings);
      _initialized = true;
    } catch (_) {
      // Silently ignore on unsupported platforms (e.g. unit tests / desktop)
    }
  }

  Future<void> showBookingConfirmation({
    required String referenceNumber,
    required String doctorName,
    required String date,
    required String time,
  }) async {
    if (!_initialized) await init();
    try {
      const androidDetails = AndroidNotificationDetails(
        'medibook_appointments',
        'Appointments',
        channelDescription: 'Appointment confirmations and reminders',
        importance: Importance.high,
        priority: Priority.high,
      );
      await _plugin.show(
        referenceNumber.hashCode,
        'Appointment Confirmed ($referenceNumber)',
        'Your visit with $doctorName is booked for $date at $time.',
        const NotificationDetails(android: androidDetails),
      );
    } catch (_) {
      // Graceful fallback when notification channel unavailable
    }
  }

  Future<void> showStatusAlert({required String title, required String body}) async {
    if (!_initialized) await init();
    try {
      const androidDetails = AndroidNotificationDetails(
        'medibook_updates',
        'Appointment Updates',
        channelDescription: 'Status changes and reminders',
        importance: Importance.defaultImportance,
        priority: Priority.defaultPriority,
      );
      await _plugin.show(
        DateTime.now().millisecondsSinceEpoch ~/ 1000,
        title,
        body,
        const NotificationDetails(android: androidDetails),
      );
    } catch (_) {}
  }
}
