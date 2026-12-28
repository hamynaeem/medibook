import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import 'package:provider/provider.dart';
import '../../core/constants/app_colors.dart';
import '../../models/doctor_model.dart';
import '../../providers/doctor_provider.dart';
import '../../shared/widgets/common_widgets.dart';

class DoctorDetailScreen extends StatefulWidget {
  final int doctorId;
  const DoctorDetailScreen({super.key, required this.doctorId});

  @override
  State<DoctorDetailScreen> createState() => _DoctorDetailScreenState();
}

class _DoctorDetailScreenState extends State<DoctorDetailScreen> {
  DoctorModel? _doctor;
  bool _loading = true;
  String? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final doc = await context.read<DoctorProvider>().repository.getDoctorDetail(widget.doctorId);
      if (mounted) setState(() => _doctor = doc);
    } catch (e) {
      if (mounted) setState(() => _error = e.toString());
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_loading) return const Scaffold(body: LoadingWidget(message: 'Loading doctor profile...'));
    if (_error != null || _doctor == null) {
      return Scaffold(
        appBar: AppBar(),
        body: ErrorState(message: _error ?? 'Doctor not found', onRetry: _load),
      );
    }
    final doc = _doctor!;

    return Scaffold(
      appBar: AppBar(
        title: const Text('Doctor Profile'),
        actions: [
          IconButton(
            icon: Icon(
              doc.isFavorite ? Icons.favorite_rounded : Icons.favorite_border_rounded,
              color: doc.isFavorite ? AppColors.error : null,
            ),
            onPressed: () async {
              await context.read<DoctorProvider>().toggleFavorite(doc.id);
              setState(() => _doctor = doc.copyWith(isFavorite: !doc.isFavorite));
            },
          ),
        ],
      ),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Card(
            child: Padding(
              padding: const EdgeInsets.all(18),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Container(
                        width: 68,
                        height: 68,
                        decoration: BoxDecoration(
                          gradient: const LinearGradient(colors: [AppColors.primary, AppColors.accent]),
                          borderRadius: BorderRadius.circular(16),
                        ),
                        child: const Icon(Icons.person, color: Colors.white, size: 36),
                      ),
                      const SizedBox(width: 14),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              children: [
                                Flexible(
                                  child: Text(doc.name, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
                                ),
                                if (doc.isVerified)
                                  const Padding(
                                    padding: EdgeInsets.only(left: 4),
                                    child: Icon(Icons.verified_rounded, color: AppColors.primary, size: 18),
                                  ),
                              ],
                            ),
                            Text(doc.specializationName, style: const TextStyle(color: AppColors.accent, fontWeight: FontWeight.w600)),
                            if (doc.qualifications != null)
                              Text(doc.qualifications!, style: const TextStyle(fontSize: 12.5, color: AppColors.textSecondaryLight)),
                          ],
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 16),
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceAround,
                    children: [
                      _Metric(label: 'Experience', value: '${doc.experienceYears} yrs'),
                      _Metric(label: 'Rating', value: '${doc.averageRating.toStringAsFixed(1)} ★'),
                      _Metric(label: 'Reviews', value: '${doc.totalReviews}'),
                      _Metric(label: 'Fee', value: '\$${doc.consultationFee.toStringAsFixed(0)}'),
                    ],
                  ),
                ],
              ),
            ),
          ),
          const SizedBox(height: 16),
          const Text('About Doctor', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
          const SizedBox(height: 6),
          Text(doc.bio ?? 'Experienced medical specialist providing attentive patient care.', style: const TextStyle(height: 1.5)),
          const SizedBox(height: 18),
          const Text('Clinics & Hospitals', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
          const SizedBox(height: 8),
          ...doc.clinics.map((c) => Card(
                margin: const EdgeInsets.only(bottom: 8),
                child: ListTile(
                  leading: const Icon(Icons.local_hospital_rounded, color: AppColors.primary),
                  title: Text(c.name, style: const TextStyle(fontWeight: FontWeight.w700)),
                  subtitle: Text('${c.address ?? ''}, ${c.city ?? ''}'),
                ),
              )),
          const SizedBox(height: 14),
          const Text('Weekly Availability', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
          const SizedBox(height: 8),
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: doc.schedules
                .map((s) => Chip(label: Text('${s.dayName.substring(0, 3)}: ${s.startTime}–${s.endTime}')))
                .toList(),
          ),
          const SizedBox(height: 18),
          Text('Patient Reviews (${doc.reviews.length})', style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
          const SizedBox(height: 8),
          if (doc.reviews.isEmpty)
            const Text('No reviews yet.', style: TextStyle(color: AppColors.textSecondaryLight))
          else
            ...doc.reviews.map((r) => Card(
                  margin: const EdgeInsets.only(bottom: 8),
                  child: ListTile(
                    title: Row(
                      children: [
                        Text(r.patientName, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13.5)),
                        const Spacer(),
                        const Icon(Icons.star_rounded, color: AppColors.star, size: 16),
                        Text(' ${r.rating}', style: const TextStyle(fontWeight: FontWeight.w700)),
                      ],
                    ),
                    subtitle: Text(r.comment ?? ''),
                  ),
                )),
          const SizedBox(height: 80),
        ],
      ),
      bottomNavigationBar: SafeArea(
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: CustomButton(
            label: 'Book Appointment (\$${doc.consultationFee.toStringAsFixed(0)})',
            icon: Icons.calendar_month_rounded,
            onPressed: () => context.push('/book/${doc.id}', extra: doc),
          ),
        ),
      ),
    );
  }
}

class _Metric extends StatelessWidget {
  final String label;
  final String value;
  const _Metric({required this.label, required this.value});

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        Text(value, style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: AppColors.primary)),
        const SizedBox(height: 2),
        Text(label, style: const TextStyle(fontSize: 11.5, color: AppColors.textSecondaryLight)),
      ],
    );
  }
}
