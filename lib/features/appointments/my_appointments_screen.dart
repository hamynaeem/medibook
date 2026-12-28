import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:provider/provider.dart';
import '../../core/constants/app_colors.dart';
import '../../models/appointment_model.dart';
import '../../providers/appointment_provider.dart';
import '../../shared/widgets/appointment_widgets.dart';
import '../../shared/widgets/common_widgets.dart';

class MyAppointmentsScreen extends StatelessWidget {
  const MyAppointmentsScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final provider = context.watch<AppointmentProvider>();
    final all = provider.patientAppointments;

    final upcoming = all.where((a) => a.status == 'confirmed').toList();
    final pending = all.where((a) => a.status == 'pending').toList();
    final completed = all.where((a) => a.status == 'completed').toList();
    final cancelled = all.where((a) => a.status == 'cancelled' || a.status == 'rejected' || a.status == 'no_show').toList();

    return DefaultTabController(
      length: 4,
      child: Scaffold(
        appBar: AppBar(
          title: const Text('My Appointments'),
          bottom: const TabBar(
            isScrollable: true,
            tabs: [
              Tab(text: 'Upcoming'),
              Tab(text: 'Pending'),
              Tab(text: 'Completed'),
              Tab(text: 'Cancelled'),
            ],
          ),
        ),
        body: provider.isLoading && all.isEmpty
            ? const LoadingWidget()
            : TabBarView(
                children: [
                  _AppointmentList(items: upcoming),
                  _AppointmentList(items: pending),
                  _AppointmentList(items: completed),
                  _AppointmentList(items: cancelled),
                ],
              ),
      ),
    );
  }
}

class _AppointmentList extends StatelessWidget {
  final List<AppointmentModel> items;
  const _AppointmentList({required this.items});

  @override
  Widget build(BuildContext context) {
    final provider = context.read<AppointmentProvider>();
    if (items.isEmpty) {
      return const EmptyState(
        icon: Icons.event_available_outlined,
        title: 'No appointments here',
        subtitle: 'Bookings in this category will appear here.',
      );
    }

    return RefreshIndicator(
      onRefresh: () => provider.loadPatientAppointments(),
      child: ListView.separated(
        padding: const EdgeInsets.all(16),
        itemCount: items.length,
        separatorBuilder: (_, __) => const SizedBox(height: 10),
        itemBuilder: (_, i) {
          final a = items[i];
          return AppointmentCard(
            appointment: a,
            trailingActions: (a.canCancel || a.canReview)
                ? Row(
                    children: [
                      if (a.canReschedule)
                        Expanded(
                          child: OutlinedButton(
                            onPressed: () => _showRescheduleDialog(context, a),
                            child: const Text('Reschedule'),
                          ),
                        ),
                      if (a.canReschedule && a.canCancel) const SizedBox(width: 8),
                      if (a.canCancel)
                        Expanded(
                          child: OutlinedButton(
                            style: OutlinedButton.styleFrom(
                              foregroundColor: AppColors.error,
                              side: const BorderSide(color: AppColors.error),
                            ),
                            onPressed: () => _confirmCancel(context, a),
                            child: const Text('Cancel'),
                          ),
                        ),
                      if (a.canReview)
                        Expanded(
                          child: ElevatedButton.icon(
                            icon: const Icon(Icons.star_outline_rounded, size: 18),
                            label: const Text('Leave Review'),
                            onPressed: () => _showReviewDialog(context, a),
                          ),
                        ),
                    ],
                  )
                : null,
          );
        },
      ),
    );
  }

  void _confirmCancel(BuildContext context, AppointmentModel a) {
    final reasonCtrl = TextEditingController();
    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Cancel Appointment'),
        content: TextField(
          controller: reasonCtrl,
          decoration: const InputDecoration(labelText: 'Reason (optional)'),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('Keep')),
          ElevatedButton(
            style: ElevatedButton.styleFrom(backgroundColor: AppColors.error, minimumSize: const Size(100, 40)),
            onPressed: () async {
              Navigator.pop(ctx);
              final ok = await context.read<AppointmentProvider>().cancel(a.id, reason: reasonCtrl.text);
              if (context.mounted) {
                ScaffoldMessenger.of(context).showSnackBar(
                  SnackBar(content: Text(ok ? 'Appointment cancelled.' : 'Could not cancel appointment.')),
                );
              }
            },
            child: const Text('Cancel'),
          ),
        ],
      ),
    );
  }

  void _showRescheduleDialog(BuildContext context, AppointmentModel a) {
    final dateCtrl = TextEditingController(text: DateFormat('yyyy-MM-dd').format(DateTime.now().add(const Duration(days: 2))));
    final timeCtrl = TextEditingController(text: '10:00');
    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Reschedule Appointment'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            TextField(controller: dateCtrl, decoration: const InputDecoration(labelText: 'New Date (YYYY-MM-DD)')),
            const SizedBox(height: 10),
            TextField(controller: timeCtrl, decoration: const InputDecoration(labelText: 'New Time (HH:MM)')),
          ],
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('Close')),
          ElevatedButton(
            style: ElevatedButton.styleFrom(minimumSize: const Size(110, 40)),
            onPressed: () async {
              Navigator.pop(ctx);
              final ok = await context.read<AppointmentProvider>().reschedule(
                    a.id,
                    date: dateCtrl.text.trim(),
                    startTime: timeCtrl.text.trim(),
                  );
              if (context.mounted) {
                ScaffoldMessenger.of(context).showSnackBar(
                  SnackBar(content: Text(ok ? 'Appointment rescheduled.' : (context.read<AppointmentProvider>().error ?? 'Failed'))),
                );
              }
            },
            child: const Text('Save'),
          ),
        ],
      ),
    );
  }

  void _showReviewDialog(BuildContext context, AppointmentModel a) {
    int rating = 5;
    final commentCtrl = TextEditingController();
    showDialog(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setState) => AlertDialog(
          title: Text('Review ${a.doctorName}'),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: List.generate(5, (i) {
                  return IconButton(
                    icon: Icon(i < rating ? Icons.star_rounded : Icons.star_border_rounded, color: AppColors.star),
                    onPressed: () => setState(() => rating = i + 1),
                  );
                }),
              ),
              TextField(
                controller: commentCtrl,
                maxLines: 3,
                decoration: const InputDecoration(labelText: 'Share your experience'),
              ),
            ],
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('Cancel')),
            ElevatedButton(
              style: ElevatedButton.styleFrom(minimumSize: const Size(100, 40)),
              onPressed: () async {
                Navigator.pop(ctx);
                final ok = await context.read<AppointmentProvider>().submitReview(a.id, rating, commentCtrl.text);
                if (context.mounted) {
                  ScaffoldMessenger.of(context).showSnackBar(
                    SnackBar(content: Text(ok ? 'Review submitted!' : 'Failed to submit review.')),
                  );
                }
              },
              child: const Text('Submit'),
            ),
          ],
        ),
      ),
    );
  }
}
