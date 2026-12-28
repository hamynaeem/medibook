import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:medibook/core/localization/app_localizations.dart';
import 'package:medibook/core/theme/app_theme.dart';
import 'package:medibook/models/appointment_model.dart';
import 'package:medibook/models/doctor_model.dart';
import 'package:medibook/shared/widgets/appointment_widgets.dart';
import 'package:medibook/shared/widgets/common_widgets.dart';
import 'package:medibook/shared/widgets/doctor_widgets.dart';

void main() {
  testWidgets('DoctorCard renders verified doctor info and fee', (tester) async {
    final doc = DoctorModel(
      id: 1,
      userId: 2,
      name: 'Dr. Amina Farooq',
      specializationName: 'Cardiology',
      experienceYears: 14,
      consultationFee: 65,
      averageRating: 4.9,
      totalReviews: 24,
      verificationStatus: 'approved',
      clinics: [ClinicModel(id: 1, name: 'Crescent Heart Center', city: 'Lahore')],
    );

    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.lightTheme,
        home: Scaffold(
          body: DoctorCard(doctor: doc, onTap: () {}),
        ),
      ),
    );

    expect(find.text('Dr. Amina Farooq'), findsOneWidget);
    expect(find.text('Cardiology'), findsOneWidget);
    expect(find.text('\$65'), findsOneWidget);
    expect(find.text('4.9'), findsOneWidget);
    expect(find.byIcon(Icons.verified_rounded), findsOneWidget);
  });

  testWidgets('StatusBadge displays localized status label', (tester) async {
    await tester.pumpWidget(
      const MaterialApp(
        home: Scaffold(
          body: Column(
            children: [
              StatusBadge(status: 'pending'),
              StatusBadge(status: 'confirmed'),
              StatusBadge(status: 'completed'),
              StatusBadge(status: 'cancelled'),
            ],
          ),
        ),
      ),
    );

    expect(find.text('Pending'), findsOneWidget);
    expect(find.text('Confirmed'), findsOneWidget);
    expect(find.text('Completed'), findsOneWidget);
    expect(find.text('Cancelled'), findsOneWidget);
  });

  testWidgets('TimeSlotSelector prevents selecting unavailable slots', (tester) async {
    AvailabilitySlot? selected;
    final slots = [
      AvailabilitySlot(startTime: '09:00', endTime: '09:30', available: false),
      AvailabilitySlot(startTime: '09:30', endTime: '10:00', available: true),
    ];

    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.lightTheme,
        home: Scaffold(
          body: TimeSlotSelector(
            slots: slots,
            selectedSlot: null,
            onSelected: (s) => selected = s,
          ),
        ),
      ),
    );

    await tester.tap(find.text('09:00'));
    await tester.pump();
    expect(selected, isNull);

    await tester.tap(find.text('09:30'));
    await tester.pump();
    expect(selected?.startTime, '09:30');
  });

  test('AppLocalizations supports English and Urdu', () {
    expect(AppLocalizations(const Locale('en')).t('app_name'), 'MediBook');
    expect(AppLocalizations(const Locale('ur')).t('app_name'), 'میڈی بک');
    expect(AppLocalizations(const Locale('ur')).isUrdu, isTrue);
  });

  test('AppointmentModel status flags work accurately', () {
    final completed = AppointmentModel(
      id: 1,
      referenceNumber: 'MB-1234',
      doctorId: 1,
      doctorName: 'Dr. Test',
      doctorSpecialization: 'Cardiology',
      patientId: 2,
      patientName: 'Ali',
      clinicId: 1,
      clinicName: 'Clinic',
      appointmentDate: '2026-12-30',
      startTime: '10:00',
      endTime: '10:30',
      status: 'completed',
      hasReview: false,
    );
    expect(completed.canCancel, isFalse);
    expect(completed.canReview, isTrue);
  });
}
