import 'package:flutter/material.dart';

class AppLocalizations {
  final Locale locale;
  AppLocalizations(this.locale);

  static const supportedLocales = [Locale('en'), Locale('ur')];

  static AppLocalizations of(BuildContext context) {
    return Localizations.of<AppLocalizations>(context, AppLocalizations) ??
        AppLocalizations(const Locale('en'));
  }

  static const LocalizationsDelegate<AppLocalizations> delegate =
      _AppLocalizationsDelegate();

  bool get isUrdu => locale.languageCode == 'ur';

  static final Map<String, Map<String, String>> _strings = {
    'en': {
      'app_name': 'MediBook',
      'tagline': 'Trusted Healthcare, Booked Instantly',
      'login': 'Sign In',
      'register': 'Create Account',
      'logout': 'Sign Out',
      'email_or_phone': 'Email or Phone Number',
      'password': 'Password',
      'remember_me': 'Remember me',
      'forgot_password': 'Forgot password?',
      'home': 'Home',
      'doctors': 'Doctors',
      'appointments': 'Appointments',
      'favorites': 'Favorites',
      'profile': 'Profile',
      'dashboard': 'Dashboard',
      'schedule': 'Schedule',
      'patients': 'Patients',
      'search_doctors': 'Search doctors, specialties, clinics...',
      'specializations': 'Specializations',
      'popular_doctors': 'Popular Doctors',
      'top_rated': 'Top Rated',
      'featured_clinics': 'Featured Clinics & Hospitals',
      'upcoming_appointment': 'Upcoming Appointment',
      'health_articles': 'Health Articles',
      'book_appointment': 'Book Appointment',
      'confirm_booking': 'Confirm Appointment',
      'cancel': 'Cancel',
      'reschedule': 'Reschedule',
      'accept': 'Accept',
      'reject': 'Reject',
      'complete': 'Mark Completed',
      'no_show': 'No Show',
      'upcoming': 'Upcoming',
      'pending': 'Pending',
      'completed': 'Completed',
      'cancelled': 'Cancelled',
      'language': 'Language',
      'dark_mode': 'Dark Mode',
      'notifications': 'Notifications',
      'change_password': 'Change Password',
      'edit_profile': 'Edit Profile',
      'no_data': 'Nothing to show yet',
      'retry': 'Retry',
      'consultation_fee': 'Consultation Fee',
      'experience': 'Experience',
      'reviews': 'Reviews',
      'about': 'About Doctor',
      'select_clinic': 'Select Clinic',
      'select_date': 'Select Date',
      'select_slot': 'Select Time Slot',
      'reason_optional': 'Reason for visit (optional)',
      'booking_confirmed': 'Appointment Confirmed!',
      'booking_reference': 'Booking Reference',
    },
    'ur': {
      'app_name': 'میڈی بک',
      'tagline': 'قابل اعتماد صحت کی سہولت، فوری اپائنٹمنٹ',
      'login': 'سائن ان',
      'register': 'اکاؤنٹ بنائیں',
      'logout': 'سائن آؤٹ',
      'email_or_phone': 'ای میل یا فون نمبر',
      'password': 'پاس ورڈ',
      'remember_me': 'مجھے یاد رکھیں',
      'forgot_password': 'پاس ورڈ بھول گئے؟',
      'home': 'ہوم',
      'doctors': 'ڈاکٹرز',
      'appointments': 'اپائنٹمنٹس',
      'favorites': 'پسندیدہ',
      'profile': 'پروفائل',
      'dashboard': 'ڈیش بورڈ',
      'schedule': 'شیڈول',
      'patients': 'مریض',
      'search_doctors': 'ڈاکٹر، شعبہ یا کلینک تلاش کریں...',
      'specializations': 'شعبہ جات',
      'popular_doctors': 'مشہور ڈاکٹرز',
      'top_rated': 'بہترین ریٹنگ',
      'featured_clinics': 'نمایاں کلینکس اور ہسپتال',
      'upcoming_appointment': 'آنے والی اپائنٹمنٹ',
      'health_articles': 'صحت کے مضامین',
      'book_appointment': 'اپائنٹمنٹ بک کریں',
      'confirm_booking': 'بکنگ کی تصدیق کریں',
      'cancel': 'منسوخ کریں',
      'reschedule': 'دوبارہ شیڈول کریں',
      'accept': 'قبول کریں',
      'reject': 'مسترد کریں',
      'complete': 'مکمل نشان زد کریں',
      'no_show': 'حاضر نہیں ہوا',
      'upcoming': 'آنے والی',
      'pending': 'زیر التواء',
      'completed': 'مکمل',
      'cancelled': 'منسوخ',
      'language': 'زبان',
      'dark_mode': 'ڈارک موڈ',
      'notifications': 'اطلاعات',
      'change_password': 'پاس ورڈ تبدیل کریں',
      'edit_profile': 'پروفائل ترمیم کریں',
      'no_data': 'فی الحال کوئی ڈیٹا موجود نہیں',
      'retry': 'دوبارہ کوشش کریں',
      'consultation_fee': 'مشاورتی فیس',
      'experience': 'تجربہ',
      'reviews': 'تبصرے',
      'about': 'ڈاکٹر کے بارے میں',
      'select_clinic': 'کلینک منتخب کریں',
      'select_date': 'تاریخ منتخب کریں',
      'select_slot': 'وقت منتخب کریں',
      'reason_optional': 'ملاقات کی وجہ (اختیاری)',
      'booking_confirmed': 'اپائنٹمنٹ کنفرم ہوگئی!',
      'booking_reference': 'بکنگ ریفرنس',
    },
  };

  String t(String key) =>
      _strings[locale.languageCode]?[key] ?? _strings['en']?[key] ?? key;
}

class _AppLocalizationsDelegate extends LocalizationsDelegate<AppLocalizations> {
  const _AppLocalizationsDelegate();

  @override
  bool isSupported(Locale locale) => ['en', 'ur'].contains(locale.languageCode);

  @override
  Future<AppLocalizations> load(Locale locale) async => AppLocalizations(locale);

  @override
  bool shouldReload(covariant LocalizationsDelegate<AppLocalizations> old) => false;
}
