import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../core/constants/app_colors.dart';
import '../../core/localization/app_localizations.dart';
import '../../models/appointment_model.dart';
import '../../providers/appointment_provider.dart';
import '../../providers/auth_provider.dart';
import '../../providers/doctor_provider.dart';
import '../../shared/widgets/appointment_widgets.dart';
import '../../shared/widgets/common_widgets.dart';
import '../doctor_schedule/doctor_schedule_screen.dart';
import '../profile/profile_screen.dart';

class DoctorShell extends StatefulWidget {
  const DoctorShell({super.key});

  @override
  State<DoctorShell> createState() => _DoctorShellState();
}

class _DoctorShellState extends State<DoctorShell> {
  int _index = 0;

  @override
  void initState() {
    super.initState();
    Future.microtask(() {
      if (!mounted) return;
      context.read<AppointmentProvider>().loadDoctorDashboard();
      context.read<AppointmentProvider>().loadDoctorAppointments();
      context.read<AppointmentProvider>().loadDoctorSchedules();
      context.read<AppointmentProvider>().loadDoctorPatients();
      context.read<DoctorProvider>().loadHomeData();
    });
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final pages = [
      const _DoctorOverviewScreen(),
      const _DoctorAppointmentsScreen(),
      const DoctorScheduleScreen(),
      const _DoctorPatientsScreen(),
      const ProfileScreen(),
    ];

    return Scaffold(
      body: IndexedStack(index: _index, children: pages),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _index,
        onDestinationSelected: (i) {
          setState(() => _index = i);
          final ap = context.read<AppointmentProvider>();
          if (i == 0) ap.loadDoctorDashboard();
          if (i == 1) ap.loadDoctorAppointments();
          if (i == 2) ap.loadDoctorSchedules();
          if (i == 3) ap.loadDoctorPatients();
        },
        destinations: [
          NavigationDestination(icon: const Icon(Icons.dashboard_outlined), selectedIcon: const Icon(Icons.dashboard_rounded), label: l10n.t('dashboard')),
          NavigationDestination(icon: const Icon(Icons.event_note_outlined), selectedIcon: const Icon(Icons.event_note_rounded), label: l10n.t('appointments')),
          NavigationDestination(icon: const Icon(Icons.schedule_outlined), selectedIcon: const Icon(Icons.schedule_rounded), label: l10n.t('schedule')),
          NavigationDestination(icon: const Icon(Icons.people_outline), selectedIcon: const Icon(Icons.people_rounded), label: l10n.t('patients')),
          NavigationDestination(icon: const Icon(Icons.person_outline), selectedIcon: const Icon(Icons.person_rounded), label: l10n.t('profile')),
        ],
      ),
    );
  }
}

class _DoctorOverviewScreen extends StatelessWidget {
  const _DoctorOverviewScreen();

  @override
  Widget build(BuildContext context) {
    final user = context.watch<AuthProvider>().user;
    final provider = context.watch<AppointmentProvider>();
    final stats = provider.doctorStats;

    return Scaffold(
      appBar: AppBar(title: Text('Welcome, ${user?.name ?? 'Doctor'}')),
      body: RefreshIndicator(
        onRefresh: () => provider.loadDoctorDashboard(),
        child: provider.isLoading && stats == null
            ? const LoadingWidget()
            : stats == null
                ? ErrorState(message: provider.error ?? 'Failed to load dashboard', onRetry: provider.loadDoctorDashboard)
                : ListView(
                    padding: const EdgeInsets.all(16),
                    children: [
                      if (user?.doctorProfile?.verificationStatus == 'pending')
                        Container(
                          margin: const EdgeInsets.only(bottom: 14),
                          padding: const EdgeInsets.all(12),
                          decoration: BoxDecoration(
                            color: AppColors.pendingBg,
                            borderRadius: BorderRadius.circular(12),
                          ),
                          child: const Row(
                            children: [
                              Icon(Icons.hourglass_top_rounded, color: AppColors.pending),
                              SizedBox(width: 8),
                              Expanded(
                                child: Text(
                                  'Your account is pending admin approval. Bookings will unlock once verified.',
                                  style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w600),
                                ),
                              ),
                            ],
                          ),
                        ),
                      GridView.count(
                        shrinkWrap: true,
                        physics: const NeverScrollableScrollPhysics(),
                        crossAxisCount: 2,
                        crossAxisSpacing: 10,
                        mainAxisSpacing: 10,
                        childAspectRatio: 1.55,
                        children: [
                          _StatTile('Today', '${stats.todayCount}', Icons.today_rounded, AppColors.primary),
                          _StatTile('Pending', '${stats.pendingCount}', Icons.pending_actions_rounded, AppColors.pending),
                          _StatTile('Upcoming', '${stats.upcomingCount}', Icons.calendar_month_rounded, AppColors.accent),
                          _StatTile('Completed', '${stats.completedCount}', Icons.check_circle_outline_rounded, AppColors.completed),
                          _StatTile('Total Patients', '${stats.totalPatients}', Icons.people_alt_outlined, AppColors.primary),
                          _StatTile('This Month', '${stats.monthlyCount}', Icons.bar_chart_rounded, AppColors.accent),
                        ],
                      ),
                      const SizedBox(height: 20),
                      const Text("Today's Appointments", style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                      const SizedBox(height: 10),
                      if (stats.todayAppointments.isEmpty)
                        const EmptyState(icon: Icons.event_busy_outlined, title: 'No appointments today')
                      else
                        ...stats.todayAppointments.map((a) => Padding(
                              padding: const EdgeInsets.only(bottom: 10),
                              child: AppointmentCard(appointment: a, showPatientInsteadOfDoctor: true),
                            )),
                    ],
                  ),
      ),
    );
  }
}

class _StatTile extends StatelessWidget {
  final String label;
  final String value;
  final IconData icon;
  final Color color;
  const _StatTile(this.label, this.value, this.icon, this.color);

  @override
  Widget build(BuildContext context) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Row(
              children: [
                Icon(icon, color: color, size: 20),
                const Spacer(),
                Text(value, style: TextStyle(fontSize: 22, fontWeight: FontWeight.w800, color: color)),
              ],
            ),
            const SizedBox(height: 6),
            Text(label, style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w600, color: AppColors.textSecondaryLight)),
          ],
        ),
      ),
    );
  }
}

class _DoctorAppointmentsScreen extends StatelessWidget {
  const _DoctorAppointmentsScreen();

  @override
  Widget build(BuildContext context) {
    final provider = context.watch<AppointmentProvider>();
    final items = provider.doctorAppointments;

    return Scaffold(
      appBar: AppBar(title: const Text('Appointment Requests')),
      body: RefreshIndicator(
        onRefresh: () => provider.loadDoctorAppointments(),
        child: provider.isLoading && items.isEmpty
            ? const LoadingWidget()
            : items.isEmpty
                ? const EmptyState(icon: Icons.event_note_outlined, title: 'No appointments yet')
                : ListView.separated(
                    padding: const EdgeInsets.all(16),
                    itemCount: items.length,
                    separatorBuilder: (_, __) => const SizedBox(height: 10),
                    itemBuilder: (_, i) {
                      final a = items[i];
                      return AppointmentCard(
                        appointment: a,
                        showPatientInsteadOfDoctor: true,
                        trailingActions: _actionsFor(context, a),
                      );
                    },
                  ),
      ),
    );
  }

  Widget? _actionsFor(BuildContext context, AppointmentModel a) {
    final provider = context.read<AppointmentProvider>();
    if (a.status == 'pending') {
      return Row(
        children: [
          Expanded(
            child: ElevatedButton(
              style: ElevatedButton.styleFrom(backgroundColor: AppColors.success, minimumSize: const Size(0, 42)),
              onPressed: () => provider.acceptAppointment(a.id),
              child: const Text('Accept'),
            ),
          ),
          const SizedBox(width: 8),
          Expanded(
            child: OutlinedButton(
              style: OutlinedButton.styleFrom(
                foregroundColor: AppColors.error,
                side: const BorderSide(color: AppColors.error),
                minimumSize: const Size(0, 42),
              ),
              onPressed: () => _rejectDialog(context, a),
              child: const Text('Reject'),
            ),
          ),
        ],
      );
    }
    if (a.status == 'confirmed') {
      return Row(
        children: [
          Expanded(
            child: ElevatedButton(
              style: ElevatedButton.styleFrom(backgroundColor: AppColors.primary, minimumSize: const Size(0, 42)),
              onPressed: () => provider.completeAppointment(a.id),
              child: const Text('Complete'),
            ),
          ),
          const SizedBox(width: 8),
          Expanded(
            child: OutlinedButton(
              style: OutlinedButton.styleFrom(minimumSize: const Size(0, 42)),
              onPressed: () => provider.markNoShow(a.id),
              child: const Text('No Show'),
            ),
          ),
        ],
      );
    }
    return null;
  }

  void _rejectDialog(BuildContext context, AppointmentModel a) {
    final reasonCtrl = TextEditingController();
    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Reject Appointment'),
        content: TextField(controller: reasonCtrl, decoration: const InputDecoration(labelText: 'Reason (required)')),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('Cancel')),
          ElevatedButton(
            style: ElevatedButton.styleFrom(backgroundColor: AppColors.error, minimumSize: const Size(90, 40)),
            onPressed: () async {
              final reason = reasonCtrl.text.trim();
              if (reason.isEmpty) return;
              Navigator.pop(ctx);
              await context.read<AppointmentProvider>().rejectAppointment(a.id, reason);
            },
            child: const Text('Reject'),
          ),
        ],
      ),
    );
  }
}

class _DoctorPatientsScreen extends StatelessWidget {
  const _DoctorPatientsScreen();

  @override
  Widget build(BuildContext context) {
    final patients = context.watch<AppointmentProvider>().doctorPatients;
    return Scaffold(
      appBar: AppBar(title: const Text('My Patients')),
      body: patients.isEmpty
          ? const EmptyState(icon: Icons.people_outline, title: 'No patients yet')
          : ListView.separated(
              padding: const EdgeInsets.all(16),
              itemCount: patients.length,
              separatorBuilder: (_, __) => const SizedBox(height: 8),
              itemBuilder: (_, i) {
                final p = patients[i];
                return Card(
                  child: ListTile(
                    leading: CircleAvatar(
                      backgroundColor: AppColors.primaryLight,
                      child: Text(
                        (p['name']?.toString() ?? 'P')[0].toUpperCase(),
                        style: const TextStyle(color: AppColors.primary, fontWeight: FontWeight.w800),
                      ),
                    ),
                    title: Text(p['name']?.toString() ?? '', style: const TextStyle(fontWeight: FontWeight.w700)),
                    subtitle: Text('${p['phone'] ?? ''} • Visits: ${p['visits_count'] ?? 0}'),
                    trailing: Text(p['last_visit']?.toString() ?? '', style: const TextStyle(fontSize: 11.5)),
                  ),
                );
              },
            ),
    );
  }
}
