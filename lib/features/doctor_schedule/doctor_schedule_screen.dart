import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../core/constants/app_colors.dart';
import '../../providers/appointment_provider.dart';
import '../../providers/doctor_provider.dart';
import '../../shared/widgets/common_widgets.dart';

class DoctorScheduleScreen extends StatelessWidget {
  const DoctorScheduleScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final provider = context.watch<AppointmentProvider>();
    final schedules = provider.doctorSchedules;

    return Scaffold(
      appBar: AppBar(title: const Text('My Schedules')),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: () => _showAddScheduleDialog(context),
        icon: const Icon(Icons.add),
        label: const Text('Add Block'),
      ),
      body: RefreshIndicator(
        onRefresh: () => provider.loadDoctorSchedules(),
        child: schedules.isEmpty
            ? const EmptyState(
                icon: Icons.schedule_rounded,
                title: 'No schedules configured',
                subtitle: 'Tap "Add Block" to set your clinic working hours.',
              )
            : ListView.separated(
                padding: const EdgeInsets.fromLTRB(16, 16, 16, 88),
                itemCount: schedules.length,
                separatorBuilder: (_, __) => const SizedBox(height: 10),
                itemBuilder: (_, i) {
                  final s = schedules[i];
                  return Card(
                    child: ListTile(
                      leading: Container(
                        padding: const EdgeInsets.all(10),
                        decoration: BoxDecoration(
                          color: AppColors.primaryLight,
                          borderRadius: BorderRadius.circular(10),
                        ),
                        child: Text(
                          s.dayName.substring(0, 3).toUpperCase(),
                          style: const TextStyle(
                            color: AppColors.primary,
                            fontWeight: FontWeight.w800,
                            fontSize: 12,
                          ),
                        ),
                      ),
                      title: Text(
                        '${s.startTime} – ${s.endTime} (${s.slotDurationMinutes}m slots)',
                        style: const TextStyle(fontWeight: FontWeight.w700),
                      ),
                      subtitle: Text(s.clinicName),
                      trailing: IconButton(
                        icon: const Icon(
                          Icons.delete_outline,
                          color: AppColors.error,
                        ),
                        onPressed: () => provider.removeSchedule(s.id),
                      ),
                    ),
                  );
                },
              ),
      ),
    );
  }

  void _showAddScheduleDialog(BuildContext context) {
    final clinics = context.read<DoctorProvider>().clinics;
    int? clinicId = clinics.isNotEmpty ? clinics.first.id : null;
    int dayOfWeek = 1;
    final startCtrl = TextEditingController(text: '09:00');
    final endCtrl = TextEditingController(text: '17:00');
    final durationCtrl = TextEditingController(text: '30');

    showDialog(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setState) => AlertDialog(
          title: const Text('Add Schedule Block'),
          content: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                if (clinics.isNotEmpty)
                  DropdownButtonFormField<int>(
                    initialValue: clinicId,
                    decoration: const InputDecoration(labelText: 'Clinic'),
                    items: clinics
                        .map(
                          (c) => DropdownMenuItem(
                            value: c.id,
                            child: Text(c.name),
                          ),
                        )
                        .toList(),
                    onChanged: (v) => setState(() => clinicId = v),
                  ),
                const SizedBox(height: 10),
                DropdownButtonFormField<int>(
                  initialValue: dayOfWeek,
                  decoration: const InputDecoration(labelText: 'Day of Week'),
                  items: const [
                    DropdownMenuItem(value: 1, child: Text('Monday')),
                    DropdownMenuItem(value: 2, child: Text('Tuesday')),
                    DropdownMenuItem(value: 3, child: Text('Wednesday')),
                    DropdownMenuItem(value: 4, child: Text('Thursday')),
                    DropdownMenuItem(value: 5, child: Text('Friday')),
                    DropdownMenuItem(value: 6, child: Text('Saturday')),
                    DropdownMenuItem(value: 0, child: Text('Sunday')),
                  ],
                  onChanged: (v) => setState(() => dayOfWeek = v ?? 1),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: startCtrl,
                  decoration: const InputDecoration(
                    labelText: 'Start Time (HH:MM)',
                  ),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: endCtrl,
                  decoration: const InputDecoration(
                    labelText: 'End Time (HH:MM)',
                  ),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: durationCtrl,
                  keyboardType: TextInputType.number,
                  decoration: const InputDecoration(
                    labelText: 'Slot Duration (minutes)',
                  ),
                ),
              ],
            ),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(ctx),
              child: const Text('Cancel'),
            ),
            ElevatedButton(
              style: ElevatedButton.styleFrom(minimumSize: const Size(90, 40)),
              onPressed: () async {
                if (clinicId == null) return;
                final ok = await context
                    .read<AppointmentProvider>()
                    .addSchedule({
                      'clinic_id': clinicId,
                      'day_of_week': dayOfWeek,
                      'start_time': startCtrl.text.trim(),
                      'end_time': endCtrl.text.trim(),
                      'slot_duration_minutes':
                          int.tryParse(durationCtrl.text.trim()) ?? 30,
                    });
                if (ctx.mounted) {
                  Navigator.pop(ctx);
                  if (!ok) {
                    ScaffoldMessenger.of(context).showSnackBar(
                      SnackBar(
                        content: Text(
                          context.read<AppointmentProvider>().error ??
                              'Schedule conflict',
                        ),
                      ),
                    );
                  }
                }
              },
              child: const Text('Save'),
            ),
          ],
        ),
      ),
    );
  }
}
