import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart';
import 'package:provider/provider.dart';
import '../../core/constants/app_colors.dart';
import '../../models/appointment_model.dart';
import '../../models/doctor_model.dart';
import '../../providers/appointment_provider.dart';
import '../../providers/doctor_provider.dart';
import '../../shared/widgets/appointment_widgets.dart';
import '../../shared/widgets/common_widgets.dart';

class BookAppointmentScreen extends StatefulWidget {
  final int doctorId;
  final DoctorModel? initialDoctor;

  const BookAppointmentScreen({
    super.key,
    required this.doctorId,
    this.initialDoctor,
  });

  @override
  State<BookAppointmentScreen> createState() => _BookAppointmentScreenState();
}

class _BookAppointmentScreenState extends State<BookAppointmentScreen> {
  DoctorModel? _doctor;
  int? _selectedClinicId;
  DateTime _selectedDate = DateTime.now().add(const Duration(days: 1));
  List<AvailabilitySlot> _slots = [];
  AvailabilitySlot? _selectedSlot;
  final _reasonCtrl = TextEditingController();
  bool _loadingDoctor = true;
  bool _loadingSlots = false;
  bool _booking = false;

  @override
  void initState() {
    super.initState();
    _initData();
  }

  @override
  void dispose() {
    _reasonCtrl.dispose();
    super.dispose();
  }

  Future<void> _initData() async {
    try {
      final doc =
          widget.initialDoctor ??
          await context.read<DoctorProvider>().repository.getDoctorDetail(
            widget.doctorId,
          );
      if (!mounted) return;
      setState(() {
        _doctor = doc;
        _selectedClinicId = doc.clinics.isNotEmpty
            ? doc.clinics.first.id
            : null;
        _loadingDoctor = false;
      });
      if (_selectedClinicId != null) {
        await _fetchSlots();
      }
    } catch (e) {
      if (mounted) {
        setState(() => _loadingDoctor = false);
        ScaffoldMessenger.of(
          context,
        ).showSnackBar(SnackBar(content: Text(e.toString())));
      }
    }
  }

  Future<void> _fetchSlots() async {
    if (_selectedClinicId == null) return;
    setState(() {
      _loadingSlots = true;
      _selectedSlot = null;
    });
    try {
      final dateStr = DateFormat('yyyy-MM-dd').format(_selectedDate);
      final slots = await context
          .read<DoctorProvider>()
          .repository
          .getAvailability(
            doctorId: widget.doctorId,
            clinicId: _selectedClinicId!,
            date: dateStr,
          );
      if (mounted) setState(() => _slots = slots);
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(
          context,
        ).showSnackBar(SnackBar(content: Text(e.toString())));
      }
    } finally {
      if (mounted) setState(() => _loadingSlots = false);
    }
  }

  Future<void> _confirmBooking() async {
    if (_doctor == null || _selectedClinicId == null || _selectedSlot == null) {
      return;
    }
    setState(() => _booking = true);
    final dateStr = DateFormat('yyyy-MM-dd').format(_selectedDate);
    final apptProvider = context.read<AppointmentProvider>();
    final result = await apptProvider.book(
      doctorId: _doctor!.id,
      clinicId: _selectedClinicId!,
      appointmentDate: dateStr,
      startTime: _selectedSlot!.startTime,
      reason: _reasonCtrl.text.trim(),
    );
    if (!mounted) return;
    setState(() => _booking = false);

    if (result != null) {
      await showDialog(
        context: context,
        barrierDismissible: false,
        builder: (ctx) => AlertDialog(
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(18),
          ),
          title: const Row(
            children: [
              Icon(
                Icons.check_circle_rounded,
                color: AppColors.success,
                size: 28,
              ),
              SizedBox(width: 8),
              Text('Booking Confirmed'),
            ],
          ),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                'Reference: ${result.referenceNumber}',
                style: const TextStyle(
                  fontWeight: FontWeight.w800,
                  color: AppColors.primary,
                ),
              ),
              const SizedBox(height: 8),
              Text('Doctor: ${result.doctorName}'),
              Text('Clinic: ${result.clinicName}'),
              Text('Date: ${result.appointmentDate} at ${result.startTime}'),
              Text('Fee: \$${result.consultationFee.toStringAsFixed(0)}'),
              const SizedBox(height: 8),
              const Text(
                'Status: Pending doctor confirmation',
                style: TextStyle(
                  fontSize: 12.5,
                  color: AppColors.textSecondaryLight,
                ),
              ),
            ],
          ),
          actions: [
            ElevatedButton(
              style: ElevatedButton.styleFrom(minimumSize: const Size(120, 42)),
              onPressed: () {
                Navigator.pop(ctx);
                context.go('/home');
              },
              child: const Text('Done'),
            ),
          ],
        ),
      );
    } else if (apptProvider.error != null) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(apptProvider.error!),
          backgroundColor: AppColors.error,
        ),
      );
      await _fetchSlots();
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_loadingDoctor) return const Scaffold(body: LoadingWidget());
    final doc = _doctor;
    if (doc == null) {
      return Scaffold(
        appBar: AppBar(),
        body: const Center(child: Text('Doctor unavailable')),
      );
    }

    return Scaffold(
      appBar: AppBar(title: const Text('Book Appointment')),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Card(
            child: ListTile(
              title: Text(
                doc.name,
                style: const TextStyle(fontWeight: FontWeight.w800),
              ),
              subtitle: Text(
                '${doc.specializationName} • \$${doc.consultationFee.toStringAsFixed(0)}',
              ),
            ),
          ),
          const SizedBox(height: 18),
          const Text(
            '1. Select Clinic',
            style: TextStyle(fontWeight: FontWeight.w800, fontSize: 15),
          ),
          const SizedBox(height: 8),
          DropdownButtonFormField<int>(
            initialValue: _selectedClinicId,
            decoration: const InputDecoration(),
            items: doc.clinics
                .map(
                  (c) => DropdownMenuItem(
                    value: c.id,
                    child: Text('${c.name} (${c.city ?? ''})'),
                  ),
                )
                .toList(),
            onChanged: (v) {
              setState(() => _selectedClinicId = v);
              _fetchSlots();
            },
          ),
          const SizedBox(height: 18),
          const Text(
            '2. Select Date',
            style: TextStyle(fontWeight: FontWeight.w800, fontSize: 15),
          ),
          const SizedBox(height: 8),
          DateSelector(
            selectedDate: _selectedDate,
            onSelected: (d) {
              setState(() => _selectedDate = d);
              _fetchSlots();
            },
          ),
          const SizedBox(height: 18),
          const Text(
            '3. Select Available Slot',
            style: TextStyle(fontWeight: FontWeight.w800, fontSize: 15),
          ),
          const SizedBox(height: 8),
          if (_loadingSlots)
            const Padding(
              padding: EdgeInsets.all(20),
              child: LoadingWidget(message: 'Checking live availability...'),
            )
          else
            TimeSlotSelector(
              slots: _slots,
              selectedSlot: _selectedSlot,
              onSelected: (slot) => setState(() => _selectedSlot = slot),
            ),
          const SizedBox(height: 18),
          const Text(
            '4. Reason for Visit (optional)',
            style: TextStyle(fontWeight: FontWeight.w800, fontSize: 15),
          ),
          const SizedBox(height: 8),
          TextField(
            controller: _reasonCtrl,
            maxLines: 3,
            decoration: const InputDecoration(
              hintText: 'Briefly describe your symptoms or reason...',
            ),
          ),
          const SizedBox(height: 24),
          CustomButton(
            label: _selectedSlot == null
                ? 'Select a time slot'
                : 'Confirm Booking (${_selectedSlot!.startTime})',
            isLoading: _booking,
            onPressed: _selectedSlot == null ? null : _confirmBooking,
          ),
        ],
      ),
    );
  }
}
